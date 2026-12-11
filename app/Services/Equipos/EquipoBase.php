<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use App\Services\Concerns\ValidaDatos;
use App\Support\Texto;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Lo que es igual para los cuatro equipos (PC, impresoras, teléfonos y equipos de red): limpiar y validar los campos,
 * N.º de inventario e IP sin repetir, área y sector (ver `UbicacionService`), alta, edición, baja, cambio de
 * ubicación en el Depósito, vuelta al inventario y eliminación definitiva.
 * Lo propio de cada uno está en su service (`PcService`, `ImpresoraService`, `TelefonoService`, `RedService`).
 */
abstract class EquipoBase
{
    use ValidaDatos;

    private const OCTETO = '(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)';

    /** El tipo de equipo de este service (`Equipo::PC`, `Equipo::IMPRESORA`…). */
    abstract public function tipo(): string;

    /**
     * Campos del equipo: [campo => [requerido, error, max, visible?]].
     * `visible` es una función que recibe los datos (por ejemplo, la IP solo se pide en teléfonos IP).
     * Es el equivalente de `resources/js/lib/tipos/<tipo>.js`: si cambia uno, cambia el otro.
     */
    abstract public function campos(): array;

    // Campos que se repiten entre equipos, para armar `campos()`.
    protected function campoNombre(string $que): array
    {
        return ['requerido' => true, 'error' => "Indicá un nombre para reconocer $que.", 'max' => 120];
    }

    protected function campoInventario(): array
    {
        return ['requerido' => true, 'error' => 'Indicá el número de inventario.', 'max' => 40];
    }

    protected function campoIp(array $extra = []): array
    {
        return $extra + ['requerido' => false, 'error' => 'Indicá la IP del equipo.', 'max' => 15];
    }

    protected function campoMarca(bool $requerido): array
    {
        return ['requerido' => $requerido, 'error' => 'Indicá la marca.', 'max' => 80];
    }

    protected function campoModelo(bool $requerido): array
    {
        return ['requerido' => $requerido, 'error' => 'Indicá el modelo.', 'max' => 80];
    }

    /** El service del tipo pedido. */
    public static function para(string $tipo): self
    {
        return app(match ($tipo) {
            Equipo::PC => PcService::class,
            Equipo::IMPRESORA => ImpresoraService::class,
            Equipo::TELEFONO => TelefonoService::class,
            Equipo::RED => RedService::class,
            default => throw new \InvalidArgumentException("Tipo de equipo desconocido: {$tipo}"),
        });
    }

    public function esIpValida(string $ip): bool
    {
        return (bool) preg_match('/^'.self::OCTETO.'(\.'.self::OCTETO.'){3}$/', trim($ip));
    }

    /** Los datos del formulario, recortados y con la forma que se guarda. `$actual`: el equipo que se está editando. */
    public function limpiar(array $datos, ?Equipo $actual = null): array
    {
        $limpio = ['tipo' => $this->tipo()];

        foreach ($this->campos() as $campo => $config) {
            if (isset($config['visible']) && ! $config['visible']($datos)) {
                $limpio[$campo] = null;

                continue;
            }
            $valor = Texto::limpio($datos[$campo] ?? null);
            $limpio[$campo] = $campo === 'numero_inventario' ? mb_strtoupper($valor) : $valor;
        }
        $limpio['area'] = Texto::limpio($datos['area'] ?? null);
        $limpio['sector'] = Texto::limpio($datos['sector'] ?? null);

        return $this->limpiarPropio($limpio, $datos, $actual);
    }

    /** Lo que cada equipo agrega o cambia al limpiar (componentes, tóner, nombre del teléfono…). */
    protected function limpiarPropio(array $limpio, array $datos, ?Equipo $actual): array
    {
        return $limpio;
    }

    /** Errores de los datos: { campo: mensaje }, con las claves en el formato de Laravel («componentes.0.tipo»). */
    public function errores(array $d, ?int $ignorarId = null): array
    {
        $errores = [];

        foreach ($this->campos() as $campo => $config) {
            if (isset($config['visible']) && ! $config['visible']($d)) {
                continue;
            }
            $valor = (string) ($d[$campo] ?? '');
            if (($config['requerido'] ?? false) && $valor === '') {
                $errores[$campo] = $config['error'];
            } elseif ($campo === 'ip' && $valor !== '' && ! $this->esIpValida($valor)) {
                $errores['ip'] = 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.';
            } elseif (isset($config['opciones']) && ! in_array($valor, $config['opciones'], true)) {
                $errores[$campo] = $config['error'];
            } elseif (isset($config['max']) && mb_strlen($valor) > $config['max']) {
                $errores[$campo] = "Es demasiado largo (máximo {$config['max']} caracteres).";
            }
        }

        $errores += $this->erroresUbicacion($d);
        if ($this->pideUbicacionFisica($d)) {
            $errores += $this->erroresUbicacionFisica((string) ($d['ubicacion_fisica'] ?? ''), Equipo::queEs($d['clasificacion']));
        }

        return $errores + $this->erroresPropios($d) + $this->erroresUnicos($d, $ignorarId);
    }

    /** El área y el sector donde está el equipo, los dos obligatorios (y existentes, salvo para el administrador). */
    protected function erroresUbicacion(array $d): array
    {
        $errores = [];

        if (($d['area'] ?? '') === '') {
            $errores['area'] = 'Elegí el área donde está el equipo.';
        } elseif (mb_strlen($d['area']) > 120) {
            $errores['area'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        if (($d['sector'] ?? '') === '') {
            $errores['sector'] = 'Elegí el sector donde está el equipo.';
        } elseif (mb_strlen($d['sector']) > 120) {
            $errores['sector'] = 'Es demasiado largo (máximo 120 caracteres).';
        }

        // Un área o sector que no existe lo crea solo el administrador.
        return $errores ?: app(UbicacionService::class)->erroresSiNoExiste($d['area'], $d['sector']);
    }

    /** Los servidores, routers y access points dicen además dónde están instalados. */
    protected function pideUbicacionFisica(array $d): bool
    {
        return in_array($d['clasificacion'] ?? '', [Equipo::CLASE_SERVIDOR, Equipo::CLASE_ROUTER, Equipo::CLASE_ACCESS_POINT], true);
    }

    /** La ubicación física: obligatoria en el alta, la edición y la vuelta del Depósito. */
    protected function erroresUbicacionFisica(string $valor, string $que): array
    {
        if ($valor === '') {
            return ['ubicacion_fisica' => "Indicá dónde está instalado $que."];
        }

        return mb_strlen($valor) > 120 ? ['ubicacion_fisica' => 'Es demasiado largo (máximo 120 caracteres).'] : [];
    }

    /** Lo que cada equipo valida además de sus campos (componentes, tóner…). */
    protected function erroresPropios(array $d): array
    {
        return [];
    }

    /**
     * El N.º de inventario y la IP no se repiten entre ningún equipo, sea del tipo que sea.
     * El nombre sí puede repetirse (es solo descriptivo).
     * La IP queda libre cuando un equipo se da de baja; el N.º de inventario no (es la etiqueta física).
     */
    public function erroresUnicos(array $d, ?int $ignorarId = null): array
    {
        $otros = $this->otrosEquipos($ignorarId);
        $enUso = $otros->reject->estaDeBaja();
        $errores = [];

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

    /** Todos los equipos menos el que se está editando. */
    protected function otrosEquipos(?int $ignorarId)
    {
        return Equipo::query()
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->get(['id', 'tipo', 'nombre', 'numero_inventario', 'ip', 'interno', 'estado']);
    }

    /** Si lleva historial: el alta y los cambios quedan como movimientos (equipos de red y teléfonos). */
    public function llevaHistorial(): bool
    {
        return false;
    }

    /** Lo que se carga en el alta y la edición ya no toca (en los equipos de red, lo que se cambia con su ventana). */
    public function camposFijos(): array
    {
        return [];
    }

    public function crear(array $d, ?User $usuario = null): Equipo
    {
        return DB::transaction(function () use ($d, $usuario) {
            $equipo = Equipo::create($this->columnas($d) + ['tipo' => $this->tipo(), 'estado' => Equipo::ALTA]);
            $this->despuesDeGuardar($equipo, $d, true);
            if ($this->llevaHistorial()) {
                $this->registrarMovimiento($equipo, EquipoMovimiento::INGRESO, [
                    'area' => $equipo->area->nombre, 'sector' => $equipo->sector->nombre,
                    'ubicacion_fisica' => $equipo->ubicacion_fisica, 'ip' => $equipo->ip,
                ], $usuario);
            }

            return $equipo;
        });
    }

    public function actualizar(Equipo $equipo, array $d, ?User $usuario = null): Equipo
    {
        if ($equipo->estaDeBaja()) {
            $this->lanzar(['general' => 'Ese equipo está en el Depósito: volvelo a dar de alta para editarlo.']);
        }

        return DB::transaction(function () use ($equipo, $d) {
            $equipo->update($this->columnas(Arr::except($d, $this->camposFijos())));
            $this->despuesDeGuardar($equipo, $d, false);

            return $equipo;
        });
    }

    /** Lo que cada equipo guarda aparte de sus columnas (por ejemplo, los componentes de la PC). */
    protected function despuesDeGuardar(Equipo $equipo, array $d, bool $nuevo): void {}

    /**
     * Da de baja un equipo sin borrar nada: pasa al Depósito con sus datos y su historial, y libera su IP y su interno.
     * La fecha es la de hoy, llegue lo que llegue, y la baja queda como un movimiento a nombre de `$usuario`.
     */
    public function darDeBaja(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        if ($equipo->estaDeBaja()) {
            $this->lanzar(['general' => 'Ese equipo ya está en el Depósito.']);
        }

        [$ubicacion, $observaciones, $errores] = $this->datosDelDeposito($datos);
        [$propios, $despues] = $this->alDarDeBaja($equipo, $datos);
        $this->lanzar($errores + $propios);

        return DB::transaction(function () use ($equipo, $ubicacion, $observaciones, $usuario, $despues) {
            $equipo->update([
                'estado' => Equipo::BAJA,
                'fecha_baja' => $this->hoy(),
                'motivo_baja' => null,
                'observacion_baja' => $observaciones ?: null,
                'ubicacion_deposito' => $ubicacion,
                'fecha_reparacion' => null,
                'motivo_reparacion' => null,
            ]);
            $this->registrarMovimiento($equipo, EquipoMovimiento::BAJA, [
                'ubicacion' => $ubicacion, 'observaciones' => $observaciones ?: null,
            ] + $despues($usuario), $usuario);

            return $equipo;
        });
    }

    /**
     * Lo que algún equipo pide además al darlo de baja (ver `TelefonoService`): [errores, qué hacer ya dado de baja].
     * Lo que devuelva ese cierre va en el movimiento de la baja.
     */
    protected function alDarDeBaja(Equipo $equipo, array $datos): array
    {
        return [[], fn (?User $usuario) => []];
    }

    /** Lo que algún equipo pide además al volver del Depósito: [columnas que cambian, errores]. */
    protected function alVolver(Equipo $equipo, array $datos): array
    {
        return [[], []];
    }

    /**
     * Cambia dónde está guardado un equipo del Depósito. Cada cambio es un movimiento nuevo, con la fecha de hoy y a
     * nombre de `$usuario`: los anteriores no se pisan, y los datos de la baja no cambian.
     */
    public function cambiarUbicacionDeposito(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        if (! $equipo->estaDeBaja()) {
            $this->lanzar(['general' => 'Ese equipo no está en el Depósito.']);
        }

        [$ubicacion, $observaciones, $errores] = $this->datosDelDeposito($datos);
        if (! isset($errores['ubicacion']) && Texto::normalizar($ubicacion) === Texto::normalizar($equipo->ubicacion_deposito)) {
            $errores['ubicacion'] = 'Es la misma ubicación que tiene ahora.';
        }
        $this->lanzar($errores);

        return DB::transaction(function () use ($equipo, $ubicacion, $observaciones, $usuario) {
            $equipo->update(['ubicacion_deposito' => $ubicacion]);
            $this->registrarMovimiento($equipo, EquipoMovimiento::UBICACION, [
                'ubicacion' => $ubicacion, 'observaciones' => $observaciones ?: null,
            ], $usuario);

            return $equipo;
        });
    }

    /** La ubicación (obligatoria) y las observaciones que se cargan en el Depósito: [ubicación, observaciones, errores]. */
    private function datosDelDeposito(array $datos): array
    {
        $ubicacion = Texto::limpio($datos['ubicacion'] ?? null);
        $observaciones = Texto::limpio($datos['observaciones'] ?? null);
        $errores = [];

        if ($ubicacion === '') {
            $errores['ubicacion'] = 'Indicá la ubicación física dentro del Depósito.';
        } elseif (mb_strlen($ubicacion) > 120) {
            $errores['ubicacion'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        if (mb_strlen($observaciones) > 300) {
            $errores['observaciones'] = 'Es demasiado largo (máximo 300 caracteres).';
        }

        return [$ubicacion, $observaciones, $errores];
    }

    /** `$datos`: lo propio del movimiento (la ubicación en el Depósito, las observaciones, el área, la IP…). */
    protected function registrarMovimiento(Equipo $equipo, string $tipo, array $datos, ?User $usuario): void
    {
        $equipo->movimientos()->create($datos + [
            'tipo' => $tipo,
            'fecha' => $this->hoy(),
            'user_id' => $usuario?->id,
            'usuario' => $usuario->name ?? EquipoMovimiento::SIN_REGISTRAR,
        ] + $this->instantanea($equipo));
    }

    /** Cómo estaba el equipo en el momento del movimiento; se suma a cada uno (ver `TelefonoService`). */
    public function instantanea(Equipo $equipo): array
    {
        return [];
    }

    /** El movimiento de un cambio de ubicación. También cuando el equipo se mueve porque se elimina su área o sector. */
    public function registrarTraslado(Equipo $equipo, array $datos, ?User $usuario): void
    {
        $this->registrarMovimiento($equipo, EquipoMovimiento::TRASLADO, $datos + [
            'ubicacion_fisica' => $equipo->ubicacion_fisica,
        ], $usuario);
    }

    /** Solo los teléfonos tienen «Cambiar asignación» (ver `TelefonoService`). */
    public function cambiarAsignacion(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $this->lanzar(['general' => 'La asignación se cambia solo en los teléfonos.']);

        return $equipo;
    }

    /** Solo los teléfonos tienen «Cambiar teléfono» (ver `TelefonoService`). */
    public function cambiarTelefono(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $this->lanzar(['general' => 'El cambio de aparato es solo de teléfonos.']);

        return $equipo;
    }

    /** Solo los teléfonos registran intervenciones (ver `TelefonoService`). */
    public function registrarIntervencion(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $this->lanzar(['general' => 'Las intervenciones se registran solo en los teléfonos.']);

        return $equipo;
    }

    /**
     * Saca un equipo del Depósito: vuelve al inventario en el área y el sector que se indiquen (se crean si no
     * existen) y la vuelta queda como un movimiento a nombre de `$usuario`. Algunos piden además su ubicación física.
     * Si su IP ya la usa otro equipo, hay que cambiarla antes.
     */
    public function darDeAlta(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        if (! $equipo->estaDeBaja()) {
            $this->lanzar(['general' => 'Ese equipo no está en el Depósito.']);
        }

        $destino = ['area' => Texto::limpio($datos['area'] ?? null), 'sector' => Texto::limpio($datos['sector'] ?? null)];
        $errores = $this->erroresUbicacion($destino);
        $propias = [];
        if ($this->pideUbicacionFisica($equipo->only('clasificacion'))) {
            $propias['ubicacion_fisica'] = Texto::limpio($datos['ubicacion_fisica'] ?? null);
            $errores += $this->erroresUbicacionFisica($propias['ubicacion_fisica'], Equipo::queEs($equipo->clasificacion));
        }

        [$nuevas, $erroresNuevas] = $this->alVolver($equipo, $datos);
        $errores += $erroresNuevas;

        // Un equipo del Depósito no se edita: si su IP ya la usa otro, la nueva se carga acá. La de los equipos de
        // red es un campo fijo y se cambia con «Cambiar IP».
        $campoIp = $this->campos()['ip'] ?? null;
        if ($campoIp && array_key_exists('ip', $datos) && ! in_array('ip', $this->camposFijos(), true)) {
            $ip = Texto::limpio($datos['ip']);
            if ($ip === '' && ($campoIp['requerido'] ?? false)) {
                $errores['ip'] = $campoIp['error'];
            } elseif ($ip !== '' && ! $this->esIpValida($ip)) {
                $errores['ip'] = 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.';
            }
            $propias['ip'] = $ip;
        }

        $conflictos = $this->erroresUnicos(['ip' => $propias['ip'] ?? $equipo->ip] + $equipo->only(['tipo', 'numero_inventario']), $equipo->id);
        if (isset($conflictos['ip'])) {
            // Lo que la edición no toca (la IP de un equipo de red) se cambia desde la ficha.
            if (in_array('ip', $this->camposFijos(), true)) {
                $errores['general'] = "{$conflictos['ip']} Cambiá la IP antes de volver a dar de alta.";
            } else {
                $errores['ip'] = "{$conflictos['ip']} Poné otra.";
            }
        }
        $this->lanzar($errores);

        return DB::transaction(function () use ($equipo, $destino, $propias, $nuevas, $usuario) {
            $ubicaciones = app(UbicacionService::class);
            $area = $ubicaciones->area($destino['area']);
            $sector = $ubicaciones->sector($area, $destino['sector']);

            $equipo->update($propias + $nuevas + [
                'estado' => Equipo::ALTA,
                'area_id' => $area->id, 'sector_id' => $sector->id,
                'fecha_baja' => null, 'motivo_baja' => null, 'observacion_baja' => null, 'ubicacion_deposito' => null,
                'fecha_reparacion' => null, 'motivo_reparacion' => null,
            ]);
            $this->registrarMovimiento($equipo, EquipoMovimiento::ALTA, [
                'area' => $area->nombre, 'sector' => $sector->nombre,
            ] + ($this->llevaHistorial() ? $propias : []), $usuario);

            return $equipo;
        });
    }

    /** Solo en los equipos de red la ubicación y la IP se cambian con su propia ventana (ver `RedService`). */
    public function cambiarUbicacion(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $this->lanzar(['general' => 'La ubicación de este equipo se cambia desde «Editar».']);

        return $equipo;
    }

    public function cambiarIp(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $this->lanzar(['general' => 'La IP de este equipo se cambia desde «Editar».']);

        return $equipo;
    }

    /** Solo las PC se mandan a reparación desde acá (ver `PcService`). */
    public function enviarAReparacion(Equipo $equipo, array $datos): Equipo
    {
        $this->lanzar(['fecha' => 'Solo las PC pueden estar en reparación.']);

        return $equipo;
    }

    /** El equipo vuelve de la reparación: queda de alta y se vacían los datos de la reparación. */
    public function marcarReparada(Equipo $equipo, array $datos = []): Equipo
    {
        $this->exigirEnReparacion($equipo);
        $this->volverAAlta($equipo);

        return $equipo;
    }

    protected function exigirEnReparacion(Equipo $equipo): void
    {
        if (! $equipo->estaEnReparacion()) {
            $this->lanzar(['general' => 'Ese equipo no está en reparación.']);
        }
    }

    protected function volverAAlta(Equipo $equipo): void
    {
        $equipo->update(['estado' => Equipo::ALTA, 'fecha_reparacion' => null, 'motivo_reparacion' => null]);
    }

    /**
     * Elimina definitivamente un equipo del Depósito, sin dejar ningún registro: con él se borran sus componentes,
     * mantenimientos y movimientos (borrado en cascada); los registros de tóner de una impresora no se borran: quedan con su
     * nombre y N.º guardados, para no cambiar el stock ni las estadísticas. Uno que está en uso primero se da de baja.
     */
    public function eliminar(Equipo $equipo): void
    {
        if (! $equipo->estaDeBaja()) {
            $this->lanzar(['general' => 'Primero hay que darlo de baja: solo se eliminan definitivamente los equipos del Depósito.']);
        }

        $equipo->delete();
    }

    /** Las columnas de `equipos` a partir de los datos limpios (vacío = sin dato). */
    protected function columnas(array $d): array
    {
        $columnas = ['clasificacion', 'nombre', 'numero_inventario', 'ip', 'marca', 'modelo', 'puertos', 'wifi', 'sistema_operativo', 'interno', 'toner_id', 'ubicacion_fisica'];
        $datos = [];
        foreach ($columnas as $columna) {
            if (array_key_exists($columna, $d)) {
                $datos[$columna] = ($d[$columna] === '' || $d[$columna] === null) ? null : $d[$columna];
            }
        }
        // En el formulario el Wi-Fi es «si» o «no».
        if (isset($datos['wifi'])) {
            $datos['wifi'] = $datos['wifi'] === 'si';
        }
        // El área y el sector se crean si no existían (el sector, dentro de esa área): solo puede el administrador.
        // No vienen al editar un equipo de red (`camposFijos`).
        if (isset($d['area'])) {
            $ubicacion = app(UbicacionService::class);
            $area = $ubicacion->area($d['area']);
            $datos['area_id'] = $area->id;
            $datos['sector_id'] = $ubicacion->sector($area, $d['sector'])->id;
        }

        return $datos;
    }
}
