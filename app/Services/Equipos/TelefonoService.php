<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use App\Support\Texto;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Los teléfonos fijos: marca, modelo, IP y el N.º de interno, que no se repite. Todos los datos son obligatorios.
 * No tienen mantenimiento: llevan un historial con sus intervenciones y todo lo que les cambia. Por eso el área, el
 * sector y el interno no se cambian desde la edición: el interno es del lugar y lo que se cambia es el aparato
 * (`cambiarTelefono`). `cambiarAsignacion` queda para que el administrador corrija una carga mal hecha.
 * Un sector no se queda sin teléfono: si el último se va o se da de baja, se indica el que lo reemplaza.
 */
class TelefonoService extends EquipoBase
{
    /** Los datos del aparato: si se editan, quedan en el historial como «Modificación de datos». */
    private const DATOS_DEL_APARATO = ['marca' => 'Marca', 'modelo' => 'Modelo', 'numero_inventario' => 'N.º de inventario', 'ip' => 'IP'];

    public function tipo(): string
    {
        return Equipo::TELEFONO;
    }

    public function campos(): array
    {
        return [
            'interno' => ['requerido' => true, 'error' => 'Indicá el número de interno.', 'max' => 20],
            'numero_inventario' => $this->campoInventario(),
            'marca' => $this->campoMarca(true),
            'modelo' => $this->campoModelo(true),
            'ip' => $this->campoIp(['requerido' => true]),
        ];
    }

    /** El interno no se cambia al editar: vale el guardado, también para armar el nombre. */
    public function limpiar(array $datos, ?Equipo $actual = null): array
    {
        if ($actual) {
            $datos['interno'] = $actual->interno;
        }

        return parent::limpiar($datos, $actual);
    }

    /** El teléfono no tiene nombre propio: se lo reconoce por su interno. */
    protected function limpiarPropio(array $limpio, array $datos, ?Equipo $actual): array
    {
        $limpio['nombre'] = 'Interno '.$limpio['interno'];

        return $limpio;
    }

    public function llevaHistorial(): bool
    {
        return true;
    }

    public function camposFijos(): array
    {
        return ['interno', 'area', 'sector'];
    }

    /** Al editar no se revisa lo que no cambia. */
    public function errores(array $d, ?int $ignorarId = null): array
    {
        $errores = parent::errores($d, $ignorarId);

        return $ignorarId ? Arr::except($errores, $this->camposFijos()) : $errores;
    }

    /** Cada movimiento guarda el área, el sector y el interno de ese momento; en el Depósito, además, dónde estaba. */
    public function instantanea(Equipo $equipo): array
    {
        return [
            'area' => $equipo->area()->value('nombre'),
            'sector' => $equipo->sector()->value('nombre'),
            'interno' => $equipo->interno,
        ] + ($equipo->estaDeBaja() ? ['ubicacion' => $equipo->ubicacion_deposito] : []);
    }

    /** Si se editan los datos del aparato, queda en el historial qué había antes y qué hay ahora. */
    public function actualizar(Equipo $equipo, array $d, ?User $usuario = null): Equipo
    {
        return DB::transaction(function () use ($equipo, $d, $usuario) {
            $antes = $equipo->only(array_keys(self::DATOS_DEL_APARATO));
            parent::actualizar($equipo, $d, $usuario);

            $cambios = [];
            foreach (self::DATOS_DEL_APARATO as $campo => $etiqueta) {
                if ((string) $antes[$campo] !== (string) $equipo->$campo) {
                    $cambios[] = "$etiqueta: ".($antes[$campo] ?: 'Sin indicar').' → '.($equipo->$campo ?: 'Sin indicar');
                }
            }
            if ($cambios) {
                $this->registrarMovimiento($equipo, EquipoMovimiento::MODIFICACION, ['cambios' => implode(' · ', $cambios)], $usuario);
            }

            return $equipo;
        });
    }

    /** Si no hay otro teléfono de alta en su sector. */
    public function quedaSinTelefono(Equipo $equipo): bool
    {
        return $equipo->sector_id !== null && ! Equipo::deTipo(Equipo::TELEFONO)->sinBaja()
            ->whereKeyNot($equipo->id)->where('sector_id', $equipo->sector_id)->exists();
    }

    /**
     * «Cambiar asignación»: pasa un teléfono de alta a otra área y sector, o le cambia el interno. Si su sector se queda
     * sin teléfono, pide el reemplazo, que puede quedarse con el interno que tenía. Todo o nada, a nombre de `$usuario`.
     */
    public function cambiarAsignacion(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        if ($equipo->estaDeBaja()) {
            $this->lanzar(['general' => 'Ese teléfono está en el Depósito: su asignación se indica al volver a darlo de alta.']);
        }

        $area = Texto::limpio($datos['area'] ?? null);
        $sector = Texto::limpio($datos['sector'] ?? null);
        $interno = Texto::limpio($datos['interno'] ?? null);
        $descripcion = Texto::limpio($datos['descripcion'] ?? null);
        $antes = [
            'area_anterior' => $equipo->area->nombre, 'sector_anterior' => $equipo->sector?->nombre,
            'interno_anterior' => $equipo->interno,
        ];

        $errores = $this->erroresUbicacion(['area' => $area, 'sector' => $sector]);
        $igual = fn (string $a, ?string $b) => Texto::normalizar($a) === Texto::normalizar($b ?? '');
        $seMuda = ! $errores && ! ($igual($area, $antes['area_anterior']) && $igual($sector, $antes['sector_anterior']));
        if (! $errores && ! $seMuda && $interno === $equipo->interno) {
            $this->lanzar(['general' => 'Es la misma asignación que tiene ahora.']);
        }

        $reemplazo = null;
        if ($seMuda && $this->quedaSinTelefono($equipo)) {
            [$reemplazo, $erroresReemplazo] = $this->datosDelReemplazo($equipo, $datos, libera: false);
            $errores += $erroresReemplazo;
        }

        if ($reemplazo && $interno !== '' && Texto::simplificar($interno) === Texto::simplificar($reemplazo['interno'])) {
            $errores['interno'] = "El interno $interno pasa al reemplazo: indicá otro para este teléfono.";
        } elseif ($error = $this->errorInterno($interno, [$equipo->id])) {
            $errores['interno'] = $error;
        }
        if (mb_strlen($descripcion) > 300) {
            $errores['descripcion'] = 'Es demasiado largo (máximo 300 caracteres).';
        }
        $this->lanzar($errores);

        return DB::transaction(function () use ($equipo, $area, $sector, $interno, $descripcion, $antes, $reemplazo, $usuario) {
            $ubicaciones = app(UbicacionService::class);
            $nuevaArea = $ubicaciones->area($area);
            [$areaAnterior, $sectorAnterior] = [$equipo->area_id, $equipo->sector_id];

            $equipo->update([
                'area_id' => $nuevaArea->id, 'sector_id' => $ubicaciones->sector($nuevaArea, $sector)->id,
                'interno' => $interno, 'nombre' => "Interno $interno",
            ]);
            $otro = $reemplazo ? $this->ponerReemplazo($equipo, $reemplazo, $areaAnterior, $sectorAnterior, $usuario) : null;
            $this->registrarTraslado($equipo, $antes + ['observaciones' => $descripcion ?: null] + ($otro ? $this->enlace($otro) : []), $usuario);

            return $equipo;
        });
    }

    /**
     * «Cambiar teléfono»: el interno es del lugar, así que lo que se cambia es el aparato. El que sale va al Depósito
     * y el que entra (del Depósito o uno nuevo) toma su interno, su área y su sector. Todo o nada.
     */
    public function cambiarTelefono(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        return $this->darDeBaja($equipo, ['cambio' => true] + $datos, $usuario);
    }

    /**
     * «Cambiar teléfono» y la baja del último teléfono de un sector piden el aparato que entra, que se queda con el
     * mismo interno.
     */
    protected function alDarDeBaja(Equipo $equipo, array $datos): array
    {
        if (empty($datos['cambio']) && ! $this->quedaSinTelefono($equipo)) {
            return parent::alDarDeBaja($equipo, $datos);
        }
        [$reemplazo, $errores] = $this->datosDelReemplazo($equipo, $datos, libera: true);

        return [$errores, fn (?User $usuario) => $this->enlace(
            $this->ponerReemplazo($equipo, $reemplazo, $equipo->area_id, $equipo->sector_id, $usuario),
        )];
    }

    /** Al volver del Depósito se indica el interno: viene con el que tenía, que quizá ya lo tenga otro. */
    protected function alVolver(Equipo $equipo, array $datos): array
    {
        $interno = Texto::limpio(array_key_exists('interno', $datos) ? $datos['interno'] : $equipo->interno);
        $error = $this->errorInterno($interno, [$equipo->id], ': indicá otro.');

        return [['interno' => $interno, 'nombre' => "Interno $interno"], $error ? ['interno' => $error] : []];
    }

    /**
     * El reemplazo que se pide cuando un sector se queda sin teléfono: [reemplazo, errores]. El reemplazo es
     * ['equipo' => uno del Depósito, 'nuevo' => o los datos de uno nuevo, 'interno' => con cuál queda].
     * `$libera`: el que se va deja libre su IP (en la baja).
     */
    private function datosDelReemplazo(Equipo $equipo, array $datos, bool $libera): array
    {
        $pedido = (array) ($datos['reemplazo'] ?? []);
        if ($libera) {
            // El interno no se mueve: lo toma el que entra, llegue lo que llegue.
            $pedido['interno'] = $equipo->interno;
        }
        $reemplazo = ['equipo' => null, 'nuevo' => null, 'interno' => Texto::limpio($pedido['interno'] ?? null)];
        $errores = [];
        $origen = $pedido['origen'] ?? null;

        if ($origen === 'deposito') {
            $elegido = Equipo::deTipo(Equipo::TELEFONO)->deBaja()->find((int) ($pedido['equipo_id'] ?? 0));
            $reemplazo['equipo'] = $elegido;
            $ip = $elegido ? $this->erroresUnicos(['ip' => $elegido->ip], $elegido->id)['ip'] ?? null : null;
            if (! $elegido) {
                $errores['reemplazo.equipo_id'] = 'Elegí el teléfono del Depósito.';
            } elseif ($ip && ! ($libera && $elegido->ip === $equipo->ip)) {
                $errores['reemplazo.equipo_id'] = "$ip Editá su IP antes de usarlo.";
            }
        } elseif ($origen === 'nuevo') {
            // Con las mismas reglas del alta; el interno se revisa aparte.
            $nuevo = $this->limpiar(['interno' => $reemplazo['interno']] + $pedido);
            $propios = Arr::only($this->errores($nuevo), array_keys(self::DATOS_DEL_APARATO));
            if ($libera && $nuevo['ip'] === $equipo->ip) {
                unset($propios['ip']);
            }
            foreach ($propios as $campo => $mensaje) {
                $errores["reemplazo.$campo"] = $mensaje;
            }
            $reemplazo['nuevo'] = $nuevo;
        } else {
            $lugar = "{$equipo->area->nombre} › {$equipo->sector?->nombre}";

            $falta = empty($datos['cambio']) ? "$lugar se queda sin teléfono: elegí el que lo reemplaza." : 'Elegí el teléfono que entra.';

            return [$reemplazo, ['reemplazo' => $falta]];
        }

        if ($error = $this->errorInterno($reemplazo['interno'], [$equipo->id])) {
            $errores['reemplazo.interno'] = $error;
        }

        return [$reemplazo, $errores];
    }

    /**
     * Pone el reemplazo en el lugar que dejó `$saliente`: vuelve del Depósito o se carga uno nuevo, y su movimiento
     * apunta al que se fue.
     */
    private function ponerReemplazo(Equipo $saliente, array $reemplazo, int $areaId, ?int $sectorId, ?User $usuario): Equipo
    {
        $lugar = [
            'area_id' => $areaId, 'sector_id' => $sectorId, 'estado' => Equipo::ALTA,
            'interno' => $reemplazo['interno'], 'nombre' => "Interno {$reemplazo['interno']}",
        ];

        if ($otro = $reemplazo['equipo']) {
            $otro->update($lugar + [
                'fecha_baja' => null, 'motivo_baja' => null, 'observacion_baja' => null, 'ubicacion_deposito' => null,
            ]);
            $this->registrarMovimiento($otro, EquipoMovimiento::ALTA, $this->enlace($saliente), $usuario);
        } else {
            $otro = Equipo::create($lugar + $this->columnas(Arr::except($reemplazo['nuevo'], ['area', 'sector'])) + ['tipo' => $this->tipo()]);
            $this->registrarMovimiento($otro, EquipoMovimiento::INGRESO, ['ip' => $otro->ip] + $this->enlace($saliente), $usuario);
        }

        return $otro;
    }

    /** Lo que un movimiento guarda del otro teléfono del reemplazo. */
    private function enlace(Equipo $otro): array
    {
        return ['relacionado_id' => $otro->id, 'relacionado' => "{$otro->nombre} · {$otro->numero_inventario}"];
    }

    /** Lo que se le hizo al teléfono, a nombre de `$usuario`. Vale también con el teléfono en el Depósito. */
    public function registrarIntervencion(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $descripcion = Texto::limpio($datos['descripcion'] ?? null);
        $error = match (true) {
            $descripcion === '' => 'Contá qué se hizo.',
            mb_strlen($descripcion) > 300 => 'Es demasiado largo (máximo 300 caracteres).',
            default => null,
        };
        $this->lanzar($error ? ['descripcion' => $error] : []);

        $this->registrarMovimiento($equipo, EquipoMovimiento::INTERVENCION, ['observaciones' => $descripcion], $usuario);

        return $equipo;
    }

    /** Además del N.º de inventario y la IP, el interno no se repite entre los teléfonos de alta. */
    public function erroresUnicos(array $d, ?int $ignorarId = null): array
    {
        $errores = [];
        $interno = Texto::limpio($d['interno'] ?? null);
        if ($interno !== '' && ($error = $this->errorInterno($interno, [$ignorarId]))) {
            $errores['interno'] = $error;
        }

        return $errores + parent::erroresUnicos($d, $ignorarId);
    }

    /** Qué tiene de malo un interno, sin contar los teléfonos `$sinContar`. */
    private function errorInterno(string $interno, array $sinContar, string $remate = '.'): ?string
    {
        if ($interno === '') {
            return $this->campos()['interno']['error'];
        }
        if (mb_strlen($interno) > 20) {
            return 'Es demasiado largo (máximo 20 caracteres).';
        }
        $mismo = $this->otrosEquipos(null)->reject->estaDeBaja()->whereNotIn('id', $sinContar)
            ->first(fn ($e) => $e->tipo === Equipo::TELEFONO && Texto::simplificar($e->interno) === Texto::simplificar($interno));

        return $mismo ? "Ese interno ya lo tiene el teléfono N.º {$mismo->numero_inventario}$remate" : null;
    }
}
