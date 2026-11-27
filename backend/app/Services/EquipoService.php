<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\Toner;
use App\Support\Texto;
use App\Support\TiposEquipo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Las reglas de negocio de los equipos (PC, impresoras, teléfonos y routers).
 * Los controladores solo reciben el pedido y llaman acá; los mensajes son los mismos que ya mostraba el front.
 */
class EquipoService
{
    private const OCTETO = '(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)';

    /** Componentes de PC cuya marca puede quedar vacía (ya normalizados con Texto::normalizar). */
    private const SIN_MARCA_OBLIGATORIA = ['memoria ram', 'disco'];

    public function esIpValida(string $ip): bool
    {
        return (bool) preg_match('/^'.self::OCTETO.'(\.'.self::OCTETO.'){3}$/', trim($ip));
    }

    /** Los datos del formulario, recortados y con la forma que se guarda. */
    public function limpiar(string $tipo, array $datos): array
    {
        $limpio = ['tipo' => $tipo];

        foreach (TiposEquipo::campos($tipo) as $campo => $config) {
            if (isset($config['visible']) && ! $config['visible']($datos)) {
                $limpio[$campo] = null;

                continue;
            }
            $valor = Texto::limpio($datos[$campo] ?? null);
            if ($campo === 'numero_inventario') {
                $valor = mb_strtoupper($valor);
            }
            $limpio[$campo] = $campo === 'toner_id' ? ((int) $valor ?: null) : $valor;
        }

        if ($tipo === Equipo::TELEFONO) {
            $limpio['nombre'] = 'Interno '.$limpio['interno'];
        }
        $limpio['area'] = Texto::limpio($datos['area'] ?? null);

        if (TiposEquipo::conComponentes($tipo)) {
            $limpio['componentes'] = collect($datos['componentes'] ?? [])
                ->filter(fn ($c) => is_array($c))
                ->map(fn ($c) => [
                    'tipo' => Texto::limpio($c['tipo'] ?? null),
                    'nombre' => Texto::limpio($c['nombre'] ?? null),
                    'marca' => Texto::limpio($c['marca'] ?? null),
                    'modelo' => Texto::limpio($c['modelo'] ?? null),
                ])
                ->values()
                ->all();
        }

        return $limpio;
    }

    /** Errores de los datos: { campo: mensaje }, con las claves en el formato de Laravel («componentes.0.tipo»). */
    public function errores(string $tipo, array $d, ?int $ignorarId = null): array
    {
        $errores = [];

        foreach (TiposEquipo::campos($tipo) as $campo => $config) {
            if (isset($config['visible']) && ! $config['visible']($d)) {
                continue;
            }
            $valor = (string) ($d[$campo] ?? '');
            if (($config['requerido'] ?? false) && $valor === '') {
                $errores[$campo] = $config['error'];
            } elseif ($campo === 'ip' && $valor !== '' && ! $this->esIpValida($valor)) {
                $errores['ip'] = 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.';
            } elseif ($campo === 'tipo_telefono' && ! in_array($valor, ['analogico', 'ip'], true)) {
                $errores[$campo] = $config['error'];
            } elseif (isset($config['max']) && mb_strlen($valor) > $config['max']) {
                $errores[$campo] = "Es demasiado largo (máximo {$config['max']} caracteres).";
            }
        }

        if (($d['area'] ?? '') === '') {
            $errores['area'] = 'Elegí el área donde está el equipo.';
        } elseif (mb_strlen($d['area']) > 120) {
            $errores['area'] = 'Es demasiado largo (máximo 120 caracteres).';
        }

        foreach ($d['componentes'] ?? [] as $i => $c) {
            if ($c['tipo'] === '') {
                $errores["componentes.$i.tipo"] = 'Indicá qué componente es.';
            } elseif (mb_strlen($c['tipo']) > 80) {
                $errores["componentes.$i.tipo"] = 'Es demasiado largo (máximo 80 caracteres).';
            }
            if ($c['marca'] === '' && ! in_array(Texto::normalizar($c['tipo']), self::SIN_MARCA_OBLIGATORIA, true)) {
                $errores["componentes.$i.marca"] = 'Indicá la marca.';
            }
            foreach (['nombre' => 120, 'marca' => 80, 'modelo' => 80] as $campo => $max) {
                if (mb_strlen($c[$campo]) > $max && ! isset($errores["componentes.$i.$campo"])) {
                    $errores["componentes.$i.$campo"] = "Es demasiado largo (máximo $max caracteres).";
                }
            }
        }

        if (! empty($d['toner_id']) && ! Toner::whereKey($d['toner_id'])->exists()) {
            $errores['toner_id'] = 'Elegí un tóner de la lista.';
        }

        return $errores + $this->erroresUnicos($d, $ignorarId);
    }

    /**
     * El N.º de inventario y la IP no se repiten entre ningún equipo, sea del tipo que sea.
     * En los teléfonos tampoco el N.º de interno. El nombre sí puede repetirse (es solo descriptivo).
     * La IP y el interno quedan libres cuando un equipo se da de baja; el N.º de inventario no (es la etiqueta física).
     */
    public function erroresUnicos(array $d, ?int $ignorarId = null): array
    {
        $otros = Equipo::query()
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->get(['id', 'tipo', 'nombre', 'numero_inventario', 'ip', 'interno', 'estado']);
        $enUso = $otros->reject->estaDeBaja();
        $errores = [];

        $interno = Texto::limpio($d['interno'] ?? null);
        if (($d['tipo'] ?? null) === Equipo::TELEFONO && $interno !== '') {
            $mismo = $enUso->first(fn ($e) => $e->tipo === Equipo::TELEFONO && Texto::simplificar($e->interno) === Texto::simplificar($interno));
            if ($mismo) {
                $errores['interno'] = "Ese interno ya lo tiene el teléfono N.º {$mismo->numero_inventario}.";
            }
        }

        $numero = Texto::limpio($d['numero_inventario'] ?? null);
        if ($numero !== '') {
            $mismo = $otros->first(fn ($e) => Texto::normalizar($e->numero_inventario) === Texto::normalizar($numero));
            if ($mismo) {
                $errores['numero_inventario'] = "Ese número ya lo tiene «{$mismo->nombre}».";
            }
        }

        $ip = Texto::limpio($d['ip'] ?? null);
        if ($ip !== '') {
            $mismo = $enUso->first(fn ($e) => $e->ip === $ip);
            if ($mismo) {
                $errores['ip'] = "Esa IP ya la usa «{$mismo->nombre}» ({$mismo->numero_inventario}).";
            }
        }

        return $errores;
    }

    /** Si el área ya existe (sin importar mayúsculas ni tildes), se usa su grafía original. */
    public function area(string $nombre): Area
    {
        $existente = Area::all()->first(fn ($a) => Texto::normalizar($a->nombre) === Texto::normalizar($nombre));

        return $existente ?? Area::create(['nombre' => $nombre]);
    }

    public function crear(string $tipo, array $d): Equipo
    {
        return DB::transaction(function () use ($tipo, $d) {
            $equipo = Equipo::create($this->columnas($d) + ['tipo' => $tipo, 'estado' => Equipo::ALTA]);
            $this->guardarComponentes($equipo, $d['componentes'] ?? []);

            return $equipo;
        });
    }

    public function actualizar(Equipo $equipo, array $d): Equipo
    {
        return DB::transaction(function () use ($equipo, $d) {
            $equipo->update($this->columnas($d));
            if (TiposEquipo::conComponentes($equipo->tipo)) {
                $equipo->componentes()->delete();
                $this->guardarComponentes($equipo, $d['componentes'] ?? []);
            }

            return $equipo;
        });
    }

    /** Da de baja un equipo sin borrar nada: conserva sus datos y su historial. Libera su IP y su interno. */
    public function darDeBaja(Equipo $equipo, array $datos): Equipo
    {
        $fecha = Texto::limpio($datos['fecha'] ?? null);
        $motivo = Texto::limpio($datos['motivo'] ?? null);
        $errores = [];

        if ($equipo->estaDeBaja()) {
            $errores['fecha'] = 'Ese equipo ya está de baja.';
        } elseif ($fecha === '') {
            $errores['fecha'] = 'Indicá la fecha de la baja.';
        } elseif ($fecha > $this->hoy()) {
            $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
        } elseif ($fecha < $equipo->created_at->toDateString()) {
            $errores['fecha'] = 'La fecha no puede ser anterior al alta del equipo.';
        }
        if ($motivo === '') {
            $errores['motivo'] = 'Indicá el motivo de la baja.';
        }
        $this->lanzar($errores);

        $equipo->update([
            'estado' => Equipo::BAJA,
            'fecha_baja' => $fecha,
            'motivo_baja' => $motivo,
            'observacion_baja' => Texto::limpio($datos['observacion'] ?? null) ?: null,
            'fecha_reparacion' => null,
            'motivo_reparacion' => null,
        ]);

        return $equipo;
    }

    /** Vuelve a dar de alta un equipo. Si su IP o su interno ya los usa otro equipo, hay que editarlos antes. */
    public function darDeAlta(Equipo $equipo): Equipo
    {
        $conflictos = $this->erroresUnicos($equipo->only(['tipo', 'ip', 'interno', 'numero_inventario']), $equipo->id);
        if (isset($conflictos['ip']) || isset($conflictos['interno'])) {
            [$que, $aviso] = isset($conflictos['ip']) ? ['la IP', $conflictos['ip']] : ['el interno', $conflictos['interno']];
            $this->lanzar(['general' => "$aviso Editá $que antes de volver a dar de alta."]);
        }

        $equipo->update([
            'estado' => Equipo::ALTA,
            'fecha_baja' => null, 'motivo_baja' => null, 'observacion_baja' => null,
            'fecha_reparacion' => null, 'motivo_reparacion' => null,
        ]);

        return $equipo;
    }

    /** Manda una PC a reparación: sigue en el inventario, de alta, pero fuera de servicio por ahora. Solo PC. */
    public function enviarAReparacion(Equipo $equipo, array $datos): Equipo
    {
        $fecha = Texto::limpio($datos['fecha'] ?? null);
        $motivo = Texto::limpio($datos['motivo'] ?? null);
        $errores = [];

        if ($equipo->tipo !== Equipo::PC) {
            $errores['fecha'] = 'Solo las PC pueden estar en reparación.';
        } elseif ($equipo->estaDeBaja()) {
            $errores['fecha'] = 'Esa PC está de baja: volvela a dar de alta antes.';
        } elseif ($equipo->estaEnReparacion()) {
            $errores['fecha'] = 'Esa PC ya está en reparación.';
        } elseif ($fecha === '') {
            $errores['fecha'] = 'Indicá desde cuándo está en reparación.';
        } elseif ($fecha > $this->hoy()) {
            $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
        } elseif ($fecha < $equipo->created_at->toDateString()) {
            $errores['fecha'] = 'La fecha no puede ser anterior al alta de la PC.';
        }
        if ($motivo === '') {
            $errores['motivo'] = 'Contá qué le pasa.';
        }
        $this->lanzar($errores);

        $equipo->update(['estado' => Equipo::REPARACION, 'fecha_reparacion' => $fecha, 'motivo_reparacion' => $motivo]);

        return $equipo;
    }

    /**
     * El equipo vuelve de la reparación: queda de alta y se vacían los datos de la reparación.
     * En las impresoras (que vuelven del proveedor) se guarda en el último envío cuándo volvió y qué le hicieron.
     */
    public function marcarReparada(Equipo $equipo, array $datos = []): Equipo
    {
        if (! $equipo->estaEnReparacion()) {
            $this->lanzar(['general' => 'Ese equipo no está en reparación.']);
        }

        $envio = $equipo->tipo === Equipo::IMPRESORA
            ? Mantenimiento::where('equipo_id', $equipo->id)->whereNull('fecha_regreso')->orderByDesc('fecha')->orderByDesc('id')->first()
            : null;
        $fecha = Texto::limpio($datos['fecha'] ?? null) ?: $this->hoy();
        $resultado = Texto::limpio($datos['resultado'] ?? null);

        if ($envio) {
            $errores = [];
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                $errores['fecha'] = 'Indicá la fecha en que volvió.';
            } elseif ($fecha > $this->hoy()) {
                $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
            } elseif ($fecha < $envio->fecha->toDateString()) {
                $errores['fecha'] = 'La fecha no puede ser anterior al envío.';
            }
            if (mb_strlen($resultado) > 300) {
                $errores['resultado'] = 'Es demasiado largo (máximo 300 caracteres).';
            }
            $this->lanzar($errores);
        }

        DB::transaction(function () use ($equipo, $envio, $fecha, $resultado) {
            $envio?->update(['fecha_regreso' => $fecha, 'resultado' => $resultado ?: null]);
            $equipo->update(['estado' => Equipo::ALTA, 'fecha_reparacion' => null, 'motivo_reparacion' => null]);
        });

        return $equipo;
    }

    /** Al eliminar un equipo también se eliminan sus componentes y mantenimientos (borrado en cascada). */
    public function eliminar(Equipo $equipo): void
    {
        $equipo->delete();
    }

    public function hoy(): string
    {
        return Carbon::today()->toDateString();
    }

    /** Lanza el error de validación (422 con { campo: mensaje }) si hay alguno. */
    public function lanzar(array $errores): void
    {
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
    }

    /** Las columnas de `equipos` a partir de los datos limpios (vacío = sin dato). */
    private function columnas(array $d): array
    {
        $columnas = ['nombre', 'numero_inventario', 'ip', 'marca', 'modelo', 'version_windows', 'tipo_telefono', 'interno', 'toner_id'];
        $datos = [];
        foreach ($columnas as $columna) {
            if (array_key_exists($columna, $d)) {
                $datos[$columna] = ($d[$columna] === '' || $d[$columna] === null) ? null : $d[$columna];
            }
        }
        $datos['area_id'] = $this->area($d['area'])->id;

        return $datos;
    }

    private function guardarComponentes(Equipo $equipo, array $componentes): void
    {
        foreach (array_values($componentes) as $orden => $c) {
            $equipo->componentes()->create($c + ['orden' => $orden]);
        }
    }
}
