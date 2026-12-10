<?php

namespace App\Services\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Sector;
use App\Models\User;
use App\Services\Concerns\ValidaDatos;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Áreas y sectores donde están los equipos. Si el nombre ya existe (sin importar mayúsculas ni tildes) se usa
 * el existente, con su grafía original; si no, se crea. Los sectores se buscan solo dentro de su área.
 * Crearlos es solo del administrador («Área nueva» en «Técnicos», o al guardar un equipo): el resto elige de la
 * lista (ver `erroresSiNoExiste`). Para eliminar un área o un sector con equipos, sus equipos pasan antes a otra
 * área y sector.
 */
class UbicacionService
{
    use ValidaDatos;

    /** El área con ese nombre (sin importar mayúsculas ni tildes), sin crearla. */
    public function buscarArea(string $nombre): ?Area
    {
        return Area::all()->first(fn ($a) => Texto::normalizar($a->nombre) === Texto::normalizar($nombre));
    }

    /** El sector con ese nombre dentro del área, sin crearlo. */
    public function buscarSector(Area $area, string $nombre): ?Sector
    {
        return $area->sectores()->get()->first(fn ($s) => Texto::normalizar($s->nombre) === Texto::normalizar($nombre));
    }

    public function area(string $nombre): Area
    {
        return $this->buscarArea($nombre) ?? Area::create(['nombre' => $nombre]);
    }

    public function sector(Area $area, string $nombre): Sector
    {
        return $this->buscarSector($area, $nombre) ?? $area->sectores()->create(['nombre' => $nombre]);
    }

    /**
     * «Área nueva» (desde «Técnicos», solo el administrador): crea el área, o usa la que ya existe, y le agrega el
     * sector. Si el sector ya está en esa área, no se agrega nada.
     */
    public function crear(array $datos): Sector
    {
        $area = Texto::limpio($datos['area'] ?? null);
        $sector = Texto::limpio($datos['sector'] ?? null);
        $errores = [];
        if ($area === '') {
            $errores['area'] = 'Indicá el área.';
        } elseif (mb_strlen($area) > 120) {
            $errores['area'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        if ($sector === '') {
            $errores['sector'] = 'Indicá el sector.';
        } elseif (mb_strlen($sector) > 120) {
            $errores['sector'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        $this->lanzar($errores);

        $existente = $this->buscarArea($area);
        $repetido = $existente ? $this->buscarSector($existente, $sector) : null;
        if ($repetido) {
            $this->lanzar(['sector' => "El sector «{$repetido->nombre}» ya existe en «{$existente->nombre}»."]);
        }

        return DB::transaction(fn () => $this->sector($existente ?? $this->area($area), $sector));
    }

    /**
     * Al guardar un equipo, solo el administrador crea áreas y sectores al vuelo: al resto se le pide que elija uno
     * de la lista. Fuera de una sesión (seeders, consola) no se controla.
     */
    public function erroresSiNoExiste(string $area, string $sector): array
    {
        if (! auth()->check() || Gate::allows('administrar')) {
            return [];
        }

        $existente = $this->buscarArea($area);
        if (! $existente) {
            return ['area' => "El área «{$area}» no existe. Pedile al administrador que la agregue."];
        }
        if (! $this->buscarSector($existente, $sector)) {
            return ['sector' => "El sector «{$sector}» no existe en «{$existente->nombre}». Pedile al administrador que lo agregue."];
        }

        return [];
    }

    /**
     * Las áreas con sus sectores, ordenadas por nombre, y cuántos equipos tiene cada una (de cualquier estado):
     * [{ id, nombre, equipos, sectores: [{ id, nombre, equipos }] }]. Con eso el formulario sabe si se pueden eliminar.
     */
    public function ubicaciones(): array
    {
        return Area::withCount('equipos')
            ->with(['sectores' => fn ($q) => $q->withCount('equipos')])
            ->orderBy('nombre')->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'nombre' => $a->nombre,
                'equipos' => $a->equipos_count,
                'sectores' => $a->sectores->map(fn ($s) => [
                    'id' => $s->id, 'nombre' => $s->nombre, 'equipos' => $s->equipos_count,
                ])->values()->all(),
            ])->all();
    }

    /**
     * Elimina un área junto con sus sectores. Los equipos de baja también cuentan: conservan su
     * historial y siguen estando en un área.
     * Si tiene equipos, primero pasan todos al destino (`destino_area` y `destino_sector`, que se crean si no
     * existen). Es todo o nada: si algo falla, no se mueve ni se elimina nada.
     */
    public function eliminarArea(Area $area, array $datos = [], ?User $usuario = null): void
    {
        $equipos = $area->equipos()->count();
        $destino = $equipos > 0 ? $this->destino($datos) : null;
        if ($destino && Texto::normalizar($destino['area']) === Texto::normalizar($area->nombre)) {
            $this->lanzar(['destino_area' => "Elegí otra área: «{$area->nombre}» se va a eliminar."]);
        }

        DB::transaction(function () use ($area, $destino, $usuario) {
            if ($destino) {
                $this->moverEquipos($area->equipos(), $destino, $usuario);
            }
            $area->sectores()->delete();
            $area->delete();
        });
    }

    /** Elimina un sector. Si tiene equipos (de cualquier estado), primero pasan al destino. */
    public function eliminarSector(Sector $sector, array $datos = [], ?User $usuario = null): void
    {
        $equipos = $sector->equipos()->count();
        $destino = $equipos > 0 ? $this->destino($datos) : null;
        if ($destino
            && Texto::normalizar($destino['area']) === Texto::normalizar($sector->area->nombre)
            && Texto::normalizar($destino['sector']) === Texto::normalizar($sector->nombre)) {
            $this->lanzar(['destino_sector' => "Elegí otro sector: «{$sector->nombre}» se va a eliminar."]);
        }

        DB::transaction(function () use ($sector, $destino, $usuario) {
            if ($destino) {
                $this->moverEquipos($sector->equipos(), $destino, $usuario);
            }
            $sector->delete();
        });
    }

    /** El área y el sector a donde pasan los equipos de lo que se elimina (los dos obligatorios). */
    private function destino(array $datos): array
    {
        $area = Texto::limpio($datos['destino_area'] ?? null);
        $sector = Texto::limpio($datos['destino_sector'] ?? null);
        $errores = [];
        if ($area === '') {
            $errores['destino_area'] = 'Elegí a qué área pasan sus equipos.';
        } elseif (mb_strlen($area) > 120) {
            $errores['destino_area'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        if ($sector === '') {
            $errores['destino_sector'] = 'Elegí a qué sector pasan sus equipos.';
        } elseif (mb_strlen($sector) > 120) {
            $errores['destino_sector'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        $this->lanzar($errores);

        return ['area' => $area, 'sector' => $sector];
    }

    /**
     * Pasa todos los equipos de la consulta al destino (lo crea si no existe).
     * En los equipos con historial (red y teléfonos) el cambio queda además registrado.
     *
     *
     * @param  HasMany<Equipo, Area>|HasMany<Equipo, Sector>  $equipos
     */
    private function moverEquipos(HasMany $equipos, array $destino, ?User $usuario): void
    {
        $area = $this->area($destino['area']);
        $sector = $this->sector($area, $destino['sector']);
        $conHistorial = (clone $equipos)->with(['area', 'sector'])->get()
            ->filter(fn ($equipo) => EquipoBase::para($equipo->tipo)->llevaHistorial());
        $equipos->update(['area_id' => $area->id, 'sector_id' => $sector->id]);

        foreach ($conHistorial as $equipo) {
            EquipoBase::para($equipo->tipo)->registrarTraslado($equipo, [
                'area_anterior' => $equipo->area->nombre, 'sector_anterior' => $equipo->sector?->nombre,
                'ubicacion_fisica_anterior' => $equipo->ubicacion_fisica,
                'area' => $area->nombre, 'sector' => $sector->nombre,
            ], $usuario);
        }
    }
}
