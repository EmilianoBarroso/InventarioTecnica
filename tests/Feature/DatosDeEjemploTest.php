<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\Mantenimiento;
use App\Models\MantenimientoCambioFecha;
use App\Models\MantenimientoComponente;
use App\Models\Toner;
use App\Models\TonerUtilizacion;
use App\Models\User;
use App\Support\ComponentesPrincipales;
use App\Support\SistemasOperativos;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DatosDeEjemploSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatosDeEjemploTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_datos_de_ejemplo_se_cargan_y_se_pueden_repetir(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('equipos', 59);
        $this->assertDatabaseCount('toner', 6);
        $this->assertDatabaseCount('mantenimientos', 15);
        $this->assertDatabaseCount('areas', 14);
        $this->assertDatabaseCount('users', 4);
        $this->assertSame(4, Equipo::deBaja()->count());
        $this->assertSame(3, Equipo::where('estado', Equipo::REPARACION)->count());
        $this->assertSame(3, Equipo::where('tipo', Equipo::PC)->where('clasificacion', Equipo::CLASE_SERVIDOR)->count());
        $this->assertSame(24, Equipo::where('clasificacion', Equipo::CLASE_PC)->count());
        $this->assertSame(0, Equipo::whereNotIn('tipo', [Equipo::PC, Equipo::RED])->whereNotNull('clasificacion')->count());
        $this->assertEquals(
            ['access_point' => 4, 'router' => 5, 'switch' => 3],
            Equipo::deTipo(Equipo::RED)->groupBy('clasificacion')->selectRaw('clasificacion, count(*) as total')->pluck('total', 'clasificacion')->all(),
        );
    }

    public function test_cada_equipo_de_ejemplo_del_deposito_tiene_su_ubicacion_y_su_baja_registrada(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        // Las cuatro bajas, el cambio de ubicación de una de ellas, la ida y la vuelta de una PC, el registro inicial de
        // los 12 equipos de red y los 12 teléfonos, los 6 movimientos del router de administración, dos intervenciones,
        // una modificación y un cambio de asignación de teléfonos.
        $this->assertDatabaseCount('equipo_movimientos', 41);
        $this->assertSame(24, EquipoMovimiento::where('tipo', EquipoMovimiento::INGRESO)->count());
        $this->assertSame(2, EquipoMovimiento::where('tipo', EquipoMovimiento::INTERVENCION)->count());
        $this->assertSame(7, Equipo::where('numero_inventario', 'RTR-0005')->firstOrFail()->movimientos()->count());
        $this->assertSame(1, EquipoMovimiento::where('tipo', EquipoMovimiento::UBICACION)->count());
        $volvio = EquipoMovimiento::where('tipo', EquipoMovimiento::ALTA)
            ->whereRelation('equipo', 'tipo', Equipo::PC)->with('equipo.area', 'equipo.sector')->sole();
        $this->assertFalse($volvio->equipo->estaDeBaja());
        $this->assertSame([$volvio->equipo->area->nombre, $volvio->equipo->sector->nombre], [$volvio->area, $volvio->sector]);
        $this->assertSame(
            [EquipoMovimiento::ALTA, EquipoMovimiento::BAJA],
            $volvio->equipo->movimientos()->pluck('tipo')->all(),
        );
        foreach (Equipo::deBaja()->with(['ultimaBaja', 'movimientos'])->get() as $equipo) {
            $this->assertNotNull($equipo->ubicacion_deposito);
            $this->assertSame($equipo->ubicacion_deposito, $equipo->movimientos->first()->ubicacion);
            $this->assertSame($equipo->fecha_baja->toDateString(), $equipo->ultimaBaja->fecha->toDateString());
            $this->assertNotNull($equipo->ultimaBaja->user_id);
        }
    }

    public function test_los_usuarios_de_ejemplo_son_un_administrador_dos_usuarios_y_una_visor(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(
            ['Mariana Torres' => 'administrador', 'Jorge Pereyra' => 'usuario', 'Ignacio Bustos' => 'usuario', 'Lucía Gómez' => 'visor'],
            User::orderBy('id')->pluck('rol', 'name')->all(),
        );
        // La visor solo consulta: no figura como técnico en los mantenimientos de ejemplo.
        $this->assertSame(0, Mantenimiento::where('tecnico', 'Lucía Gómez')->count());
        $this->assertSame(0, Mantenimiento::whereNull('tecnico_id')->count(), 'todos los mantenimientos tienen su técnico vinculado');
        foreach (Mantenimiento::with('responsable')->get() as $m) {
            $this->assertSame($m->tecnico, $m->responsable->name);
        }
    }

    public function test_los_mantenimientos_de_ejemplo_se_registraron_en_su_fecha_y_uno_tiene_un_cambio_de_fecha(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Mantenimiento::with('cambiosFecha')->get() as $m) {
            if ($m->cambiosFecha->isEmpty()) {
                $this->assertSame($m->fecha->toDateString(), $m->created_at->toDateString());
            }
            $this->assertGreaterThanOrEqual(8, $m->created_at->hour);
            $this->assertLessThan(17, $m->created_at->hour);
        }
        $this->assertDatabaseCount('mantenimiento_cambios_fecha', 1);
        $cambio = MantenimientoCambioFecha::with('mantenimiento')->first();
        $this->assertSame('Mariana Torres', $cambio->usuario);
        $this->assertTrue($cambio->fecha_nueva->lt($cambio->fecha_anterior));
        $this->assertSame($cambio->fecha_nueva->toDateString(), $cambio->mantenimiento->fecha->toDateString());
        $this->assertSame($cambio->fecha_anterior->toDateString(), $cambio->mantenimiento->created_at->toDateString());
    }

    public function test_restablecer_vuelve_a_cargar_los_usuarios_que_faltan(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::where('name', 'Jorge Pereyra')->delete();

        $this->seed(DatosDeEjemploSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertSame(0, Mantenimiento::whereNull('tecnico_id')->count());
    }

    public function test_cada_equipo_de_ejemplo_tiene_un_sector_de_su_misma_area(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Equipo::whereNull('sector_id')->count());
        foreach (Equipo::with('sector')->get() as $equipo) {
            $this->assertSame($equipo->area_id, $equipo->sector->area_id, "«{$equipo->nombre}» tiene un sector de otra área");
        }
        $this->assertSame('Triage', Equipo::where('nombre', 'PC de triage')->first()->sector->nombre);
    }

    public function test_cada_pc_de_ejemplo_tiene_un_sistema_operativo_de_la_lista(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sistemas = Equipo::where('tipo', Equipo::PC)->pluck('sistema_operativo');
        $this->assertSame([], $sistemas->diff(SistemasOperativos::OPCIONES)->values()->all());
        $this->assertContains('Linux', $sistemas);
        $this->assertSame(0, Equipo::where('tipo', '!=', Equipo::PC)->whereNotNull('sistema_operativo')->count());
    }

    public function test_cada_pc_de_ejemplo_tiene_sus_componentes_principales_completos(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Equipo::where('tipo', Equipo::PC)->with('componentes')->get() as $pc) {
            foreach (ComponentesPrincipales::PRINCIPALES as $tipo => $config) {
                $componente = $pc->componentes->firstWhere('tipo', $tipo);
                $this->assertNotNull($componente, "«{$pc->nombre}» no tiene {$tipo}");
                foreach (array_keys($config['campos']) as $campo) {
                    $this->assertNotEmpty($componente->$campo, "«{$pc->nombre}»: {$tipo} sin {$campo}");
                }
            }
        }
        $primera = Equipo::where('numero_inventario', 'INF-0001')->first()->componentes;
        $this->assertSame('Core i5-12500', $primera->first()->modelo);
        $this->assertSame(['DDR4', '16 GB'], [$primera->get(1)->nombre, $primera->get(1)->modelo]);
        $this->assertSame(['SSD', '480 GB'], [$primera->get(2)->nombre, $primera->get(2)->modelo]);
        $core2 = Equipo::where('numero_inventario', 'INF-0010')->first()->componentes;
        $this->assertSame(['DDR3', '4 GB'], [$core2->firstWhere('tipo', 'Memoria RAM')->nombre, $core2->firstWhere('tipo', 'Memoria RAM')->modelo]);
        // El disco de esa PC se reemplazó en un mantenimiento de ejemplo (era un HDD de 500 GB): la ficha quedó con el nuevo.
        $this->assertSame(['SSD', '480 GB', 'Kingston'], [$core2->firstWhere('tipo', 'Disco')->nombre, $core2->firstWhere('tipo', 'Disco')->modelo, $core2->firstWhere('tipo', 'Disco')->marca]);
    }

    public function test_los_mantenimientos_de_ejemplo_que_reemplazan_la_ram_o_el_disco_tienen_sus_campos_y_la_ficha_al_dia(): void
    {
        $this->seed(DatabaseSeeder::class);

        $disco = MantenimientoComponente::where('componente', 'Disco')->firstOrFail();
        $this->assertSame(['SSD', '480 GB', 'Kingston', 'SSD 480 GB Kingston', 'HDD 500 GB'], [$disco->nombre, $disco->modelo, $disco->marca, $disco->detalle, $disco->anterior]);

        $ram = MantenimientoComponente::where('componente', 'Memoria RAM')->firstOrFail();
        $this->assertSame(['DDR4', '8 GB', 'Kingston', 'DDR4 8 GB Kingston', 'DDR4 8 GB'], [$ram->nombre, $ram->modelo, $ram->marca, $ram->detalle, $ram->anterior]);
        $this->assertSame('Kingston', Equipo::where('numero_inventario', 'INF-0003')->first()->componentes->firstWhere('tipo', 'Memoria RAM')->marca);

        $fuente = MantenimientoComponente::where('componente', 'Fuente')->firstOrFail();
        $this->assertSame(['Fuente 500 W', '', ''], [$fuente->detalle, $fuente->nombre, $fuente->modelo], 'los otros componentes siguen con texto libre');
    }

    public function test_el_toner_de_ejemplo_tiene_compras_e_instalaciones_que_dan_el_stock(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame([4, 3, 1, 0, 6, 2], Toner::orderBy('id')->pluck('cantidad')->all());
        foreach (Toner::all() as $toner) {
            $compradas = (int) $toner->compras()->sum('cantidad');
            $this->assertSame($toner->stock_inicial + $compradas - $toner->utilizaciones()->count(), $toner->cantidad, "stock de {$toner->modelo}");
            $this->assertGreaterThan(0, $toner->compras()->min('precio_unitario'), 'toda compra tiene precio');
        }
        $this->assertSame(0, TonerUtilizacion::whereNull('equipo_id')->count());
        $this->assertSame(7, TonerUtilizacion::whereNull('fecha_reemplazo')->count());
        $this->assertSame(7, TonerUtilizacion::whereNull('fecha_reemplazo')->distinct('equipo_id')->count('equipo_id'), 'un registro abierto por impresora');
        foreach (TonerUtilizacion::whereNull('fecha_reemplazo')->get() as $abierta) {
            $this->assertSame($abierta->toner_id, $abierta->equipo->toner_id, 'la impresora usa el tóner de su registro abierto');
        }
        $enReparacion = Equipo::where('estado', Equipo::REPARACION)->where('tipo', Equipo::IMPRESORA)->first();
        $this->assertSame(0, TonerUtilizacion::where('equipo_id', $enReparacion->id)->where('fecha_instalacion', '>=', $enReparacion->fecha_reparacion)->count());
    }

    public function test_todas_las_pantallas_responden_con_los_datos_de_ejemplo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());

        foreach ([
            '/', '/pc', '/pc/1', '/pc/1/editar', '/pc/nuevo', '/pc/mantenimientos', '/impresoras', '/impresoras/25', '/telefonos',
            '/telefonos/33', '/telefonos/historial', '/equipos-de-red', '/equipos-de-red/historial', '/equipos-de-red/43', '/toner', '/toner/1', '/toner/historial', '/toner/estadisticas',
        ] as $ruta) {
            $this->get($ruta)->assertOk();
        }
        $this->get('/telefonos/mantenimientos')->assertNotFound();
    }

    public function test_restablecer_solo_funciona_en_un_entorno_local(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());

        $this->post('/restablecer')->assertForbidden();
    }

    public function test_restablecer_vuelve_a_los_datos_de_ejemplo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
        $this->app['env'] = 'local';
        $this->withoutMiddleware(ValidateCsrfToken::class); // en «local» sí se verifica el token; acá no es lo que se prueba
        Equipo::query()->update(['nombre' => 'Cambiado']);

        $this->post('/restablecer')->assertRedirect('/');

        $this->assertSame('PC de admisión de guardia', Equipo::find(1)->nombre);
    }

    public function test_el_boton_de_restablecer_solo_se_muestra_en_desarrollo(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/')->assertInertia(fn ($pagina) => $pagina->where('datosDeEjemplo', false));

        $this->app['env'] = 'local';
        $this->get('/')->assertInertia(fn ($pagina) => $pagina->where('datosDeEjemplo', true));
    }
}
