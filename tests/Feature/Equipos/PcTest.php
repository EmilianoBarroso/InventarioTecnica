<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;

/** PC: alta con componentes, campos obligatorios, envío a reparación y edición de componentes (`PcService`). */
class PcTest extends EquipoTestCase
{
    public function test_da_de_alta_una_pc_con_sus_componentes(): void
    {
        $this->equipo();

        $this->post('/equipos', $this->datosPc())->assertRedirect();

        $pc = Equipo::where('numero_inventario', 'INF-0002')->firstOrFail(); // el N.º se guarda en mayúsculas
        $this->assertSame('alta', $pc->estado);
        $this->assertSame('Guardia', $pc->area->nombre);
        $this->assertSame(1, Area::count(), 'el área existente se reutiliza');
        $this->assertSame('Intel', $pc->componentes->first()->marca);
    }

    public function test_valida_los_campos_obligatorios_con_los_mensajes_del_front(): void
    {
        $this->post('/equipos', ['tipo' => 'pc', 'componentes' => [['tipo' => 'Procesador', 'marca' => '']]])
            ->assertSessionHasErrors([
                'nombre' => 'Indicá el nombre de red de la PC.',
                'numero_inventario' => 'Indicá el número de inventario.',
                'ip' => 'Indicá la IP del equipo.',
                'sistema_operativo' => 'Elegí el sistema operativo.',
                'area' => 'Elegí el área donde está el equipo.',
                'sector' => 'Elegí el sector donde está el equipo.',
                'componentes.0.marca' => 'Indicá la marca.',
                'componentes.0.modelo' => 'Indicá el modelo o la descripción.',
                'componentes' => 'Falta la memoria RAM.',
            ]);
    }

    public function test_la_memoria_ram_es_obligatoria_con_tipo_y_capacidad(): void
    {
        $proc = ['tipo' => 'Procesador', 'marca' => 'Intel', 'modelo' => 'Core i5-12500'];
        $disco = ['tipo' => 'Disco', 'nombre' => 'SSD', 'marca' => '', 'modelo' => '480 GB'];

        $this->post('/equipos', $this->datosPc(['componentes' => [$proc, $disco]]))
            ->assertSessionHasErrors(['componentes' => 'Falta la memoria RAM.']);

        // Una segunda RAM pide lo mismo que la primera; la marca sigue siendo opcional.
        $this->post('/equipos', $this->datosPc(['componentes' => [
            $proc,
            $disco,
            ['tipo' => 'memoria ram', 'nombre' => '', 'marca' => 'Kingston', 'modelo' => '8 GB'],
            ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => '', 'modelo' => ''],
        ]]))->assertSessionHasErrors([
            'componentes.2.nombre' => 'Indicá el tipo de memoria.',
            'componentes.3.modelo' => 'Indicá la capacidad.',
        ])->assertSessionDoesntHaveErrors(['componentes.2.marca', 'componentes.3.marca']);
        $this->assertSame(0, Equipo::count());

        // El tipo se escribe: se acepta uno que no está entre las sugerencias.
        $this->post('/equipos', $this->datosPc(['componentes' => [
            $proc,
            $disco,
            ['tipo' => 'Memoria RAM', 'nombre' => 'LPDDR5', 'marca' => '', 'modelo' => '16 GB'],
            ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => 'Kingston', 'modelo' => '8 GB'],
        ]]))->assertSessionHasNoErrors();
        $this->assertSame(['LPDDR5', 'DDR4'], Equipo::firstOrFail()->componentes->where('tipo', 'Memoria RAM')->pluck('nombre')->values()->all());
    }

    public function test_el_disco_es_obligatorio_con_tipo_y_capacidad(): void
    {
        $proc = ['tipo' => 'Procesador', 'marca' => 'Intel', 'modelo' => 'Core i5-12500'];
        $ram = ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => '', 'modelo' => '8 GB'];

        $this->post('/equipos', $this->datosPc(['componentes' => [$proc, $ram]]))
            ->assertSessionHasErrors(['componentes' => 'Falta el disco.']);

        // Un segundo disco pide lo mismo que el primero; la marca sigue siendo opcional.
        $this->post('/equipos', $this->datosPc(['componentes' => [
            $proc,
            $ram,
            ['tipo' => 'disco', 'nombre' => '', 'marca' => 'Kingston', 'modelo' => '480 GB'],
            ['tipo' => 'Disco', 'nombre' => 'HDD', 'marca' => '', 'modelo' => ''],
        ]]))->assertSessionHasErrors([
            'componentes.2.nombre' => 'Indicá el tipo de disco.',
            'componentes.3.modelo' => 'Indicá la capacidad.',
        ])->assertSessionDoesntHaveErrors(['componentes.2.marca', 'componentes.3.marca']);
        $this->assertSame(0, Equipo::count());

        // El tipo se escribe: se acepta uno que no está entre las sugerencias.
        $this->post('/equipos', $this->datosPc(['componentes' => [
            $proc,
            $ram,
            ['tipo' => 'Disco', 'nombre' => 'SSD M.2 SATA', 'marca' => '', 'modelo' => '1 TB'],
            ['tipo' => 'Disco', 'nombre' => 'HDD', 'marca' => 'WD', 'modelo' => '2 TB'],
        ]]))->assertSessionHasNoErrors();
        $this->assertSame(['SSD M.2 SATA', 'HDD'], Equipo::firstOrFail()->componentes->where('tipo', 'Disco')->pluck('nombre')->values()->all());
    }

    public function test_el_procesador_es_obligatorio_con_marca_y_modelo_o_descripcion(): void
    {
        $sinProcesador = $this->datosPc(['componentes' => [['tipo' => 'Placa de video', 'marca' => 'NVIDIA', 'modelo' => 'GT 1030']]]);
        $this->post('/equipos', $sinProcesador)->assertSessionHasErrors(['componentes' => 'Falta el procesador.']);

        // Sin importar mayúsculas: «procesador» también es el procesador.
        $sinModelo = $this->datosPc(['componentes' => [['tipo' => 'procesador', 'marca' => 'Intel', 'modelo' => '  ']]]);
        $this->post('/equipos', $sinModelo)->assertSessionHasErrors(['componentes.0.modelo' => 'Indicá el modelo o la descripción.']);
        $this->assertSame(0, Equipo::count());
    }

    public function test_los_otros_componentes_siguen_siendo_opcionales(): void
    {
        $datos = $this->datosPc(['componentes' => [
            ['tipo' => 'Procesador', 'marca' => 'AMD', 'modelo' => 'Ryzen 5 5600G'],
            ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => '', 'modelo' => '16 GB'],
            ['tipo' => 'Disco', 'nombre' => 'SSD', 'marca' => '', 'modelo' => '480 GB'],
            ['tipo' => 'Placa de video', 'nombre' => '', 'marca' => 'NVIDIA', 'modelo' => ''],
        ]]);

        $this->post('/equipos', $datos)->assertSessionHasNoErrors();

        $pc = Equipo::with('componentes')->firstOrFail();
        $this->assertCount(4, $pc->componentes);
        $this->assertSame('Ryzen 5 5600G', $pc->componentes->first()->modelo);
    }

    public function test_el_sistema_operativo_se_elige_de_la_lista(): void
    {
        $this->post('/equipos', $this->datosPc(['sistema_operativo' => 'Windows 8']))
            ->assertSessionHasErrors(['sistema_operativo' => 'Elegí el sistema operativo.']);
        $this->post('/equipos', $this->datosPc(['sistema_operativo' => 'Windows 11 Pro']))
            ->assertSessionHasErrors(['sistema_operativo' => 'Elegí el sistema operativo.']);
        $this->assertSame(0, Equipo::count());

        $this->post('/equipos', $this->datosPc(['sistema_operativo' => 'Linux']))->assertSessionHasNoErrors();
        $this->assertSame('Linux', Equipo::firstOrFail()->sistema_operativo);
    }

    public function test_reparacion_solo_para_pc_de_alta_y_vuelve_con_marcar_reparada(): void
    {
        $pc = $this->equipo();
        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => ''])
            ->assertSessionHasErrors(['motivo' => 'Contá qué le pasa.']);

        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'No enciende'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($pc->fresh()->estaEnReparacion());
        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'X'])
            ->assertSessionHasErrors(['fecha' => 'Esa PC ya está en reparación.']);

        $this->delete("/equipos/{$pc->id}/reparacion")->assertSessionHasNoErrors();
        $this->assertSame('alta', $pc->fresh()->estado);
        $this->assertNull($pc->fresh()->motivo_reparacion);

        $impresora = $this->equipo(['tipo' => Equipo::IMPRESORA, 'numero_inventario' => 'IMP-1', 'ip' => null, 'marca' => 'HP', 'modelo' => 'X']);
        $this->post("/equipos/{$impresora->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'X'])
            ->assertSessionHasErrors(['fecha' => 'Solo las PC pueden estar en reparación.']);
    }

    public function test_editar_conserva_el_estado_y_reemplaza_los_componentes(): void
    {
        $pc = $this->equipo();
        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'Muy lenta']);

        $this->put("/equipos/{$pc->id}", $this->datosPc(['nombre' => 'Renombrada', 'numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1']))
            ->assertSessionHasNoErrors();

        $pc->refresh();
        $this->assertSame('Renombrada', $pc->nombre);
        $this->assertSame('reparacion', $pc->estado);
        $this->assertCount(3, $pc->componentes);
    }

    public function test_la_reparacion_rechaza_fechas_invalidas(): void
    {
        $pc = $this->equipo();
        $casos = [
            '' => 'Indicá desde cuándo está en reparación.',
            'ayer' => 'Indicá una fecha válida.',
            '2026-02-30' => 'Indicá una fecha válida.',
            now()->addDay()->toDateString() => 'La fecha no puede ser posterior a hoy.',
            now()->subDay()->toDateString() => 'La fecha no puede ser anterior al alta de la PC.',
        ];

        foreach ($casos as $fecha => $mensaje) {
            $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => $fecha, 'motivo' => 'No enciende'])
                ->assertSessionHasErrors(['fecha' => $mensaje]);
        }

        $this->assertFalse($pc->fresh()->estaEnReparacion());
    }
}
