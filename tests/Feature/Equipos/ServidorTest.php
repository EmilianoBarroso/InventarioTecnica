<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use App\Models\User;

/** Servidores: son PC con `clasificacion` servidor; se registran, editan y mantienen igual (`PcService`). */
class ServidorTest extends EquipoTestCase
{
    private function datosServidor(array $cambios = []): array
    {
        return $this->datosPc($cambios + [
            'clasificacion' => 'servidor', 'nombre' => 'HU-SRV-ARCHIVOS', 'numero_inventario' => 'srv-0001',
            'ip' => '10.0.9.2', 'sistema_operativo' => 'Linux',
            'ubicacion_fisica' => 'Sala de servidores, rack 2',
        ]);
    }

    private function servidor(array $datos = []): Equipo
    {
        return $this->equipo($datos + [
            'clasificacion' => Equipo::CLASE_SERVIDOR, 'nombre' => 'HU-SRV-ARCHIVOS', 'numero_inventario' => 'SRV-0001',
            'ip' => '10.0.9.2', 'ubicacion_fisica' => 'Sala de servidores, rack 2',
        ]);
    }

    public function test_da_de_alta_un_servidor_con_sus_componentes(): void
    {
        $this->post('/equipos', $this->datosServidor())->assertSessionHasNoErrors()->assertRedirect();

        $servidor = Equipo::where('numero_inventario', 'SRV-0001')->firstOrFail();
        $this->assertSame(Equipo::PC, $servidor->tipo);
        $this->assertTrue($servidor->esServidor());
        $this->assertSame(['Procesador', 'Memoria RAM', 'Disco'], $servidor->componentes->pluck('tipo')->all());
    }

    public function test_un_servidor_pide_los_mismos_datos_que_una_pc_con_sus_palabras(): void
    {
        $this->post('/equipos', ['tipo' => 'pc', 'clasificacion' => 'servidor'])->assertSessionHasErrors([
            'nombre' => 'Indicá el nombre de red del servidor.',
            'numero_inventario' => 'Indicá el número de inventario.',
            'ip' => 'Indicá la IP del equipo.',
            'sistema_operativo' => 'Elegí el sistema operativo.',
            'componentes' => 'Falta el procesador.',
            'ubicacion_fisica' => 'Indicá dónde está instalado el servidor.',
        ]);
    }

    public function test_la_clasificacion_es_obligatoria_y_de_la_lista(): void
    {
        foreach (['', 'notebook'] as $clasificacion) {
            $this->post('/equipos', $this->datosPc(['clasificacion' => $clasificacion]))
                ->assertSessionHasErrors(['clasificacion' => 'Elegí si es una PC o un servidor.']);
        }
        $this->assertSame(0, Equipo::count());
    }

    public function test_los_otros_equipos_no_tienen_clasificacion(): void
    {
        $this->post('/equipos', $this->conUbicacion([
            'tipo' => 'impresora', 'clasificacion' => 'servidor', 'nombre' => 'Impresora', 'numero_inventario' => 'IMP-0001',
            'marca' => 'HP', 'modelo' => 'M404dn', 'ip' => '10.0.0.9', 'area' => 'Guardia', 'sector' => 'Triage',
        ]))->assertSessionHasNoErrors();

        $this->assertNull(Equipo::firstOrFail()->clasificacion);
    }

    public function test_la_clasificacion_no_se_cambia_al_editar(): void
    {
        $servidor = $this->servidor();
        $pc = $this->equipo();

        $this->put("/equipos/{$servidor->id}", $this->datosServidor(['clasificacion' => 'pc', 'nombre' => 'HU-SRV-NUEVO']))
            ->assertSessionHasNoErrors();
        $this->put("/equipos/{$pc->id}", $this->datosPc(['clasificacion' => 'servidor']))->assertSessionHasNoErrors();

        $this->assertSame('HU-SRV-NUEVO', $servidor->fresh()->nombre);
        $this->assertTrue($servidor->fresh()->esServidor());
        $this->assertSame(Equipo::CLASE_PC, $pc->fresh()->clasificacion);
    }

    public function test_la_ubicacion_fisica_es_obligatoria_y_corta_en_un_servidor(): void
    {
        $this->post('/equipos', $this->datosServidor(['ubicacion_fisica' => '  ']))
            ->assertSessionHasErrors(['ubicacion_fisica' => 'Indicá dónde está instalado el servidor.']);
        $this->post('/equipos', $this->datosServidor(['ubicacion_fisica' => str_repeat('a', 121)]))
            ->assertSessionHasErrors(['ubicacion_fisica' => 'Es demasiado largo (máximo 120 caracteres).']);
        $this->assertSame(0, Equipo::count());

        $this->post('/equipos', $this->datosServidor())->assertSessionHasNoErrors();
        $servidor = Equipo::firstOrFail();
        $this->assertSame('Sala de servidores, rack 2', $servidor->ubicacion_fisica);

        $this->put("/equipos/{$servidor->id}", $this->datosServidor(['ubicacion_fisica' => '']))
            ->assertSessionHasErrors('ubicacion_fisica');
        $this->put("/equipos/{$servidor->id}", $this->datosServidor(['ubicacion_fisica' => 'Rack 3']))
            ->assertSessionHasNoErrors();
        $this->get("/pc/{$servidor->id}")->assertInertia(fn ($pagina) => $pagina->where('equipo.ubicacion_fisica', 'Rack 3'));
    }

    public function test_una_pc_no_guarda_ubicacion_fisica(): void
    {
        $this->post('/equipos', $this->datosPc(['ubicacion_fisica' => 'Rack 1']))->assertSessionHasNoErrors();

        $this->assertNull(Equipo::firstOrFail()->ubicacion_fisica);
    }

    public function test_la_ficha_y_la_lista_reciben_la_clasificacion(): void
    {
        $servidor = $this->servidor();

        $this->get('/pc')->assertInertia(fn ($pagina) => $pagina->where('equipos.0.clasificacion', 'servidor'));
        $this->get("/pc/{$servidor->id}")->assertInertia(fn ($pagina) => $pagina->where('equipo.clasificacion', 'servidor'));
    }

    public function test_un_servidor_va_al_deposito_y_vuelve_siendo_servidor(): void
    {
        $servidor = $this->servidor();

        $this->post("/equipos/{$servidor->id}/baja", ['ubicacion' => 'Estante 1'])->assertSessionHasNoErrors();
        $this->get('/deposito')->assertInertia(fn ($pagina) => $pagina->where('equipos.0.clasificacion', 'servidor'));
        $destino = $this->conUbicacion(['area' => 'Informática', 'sector' => 'Servidores']);
        $this->post("/equipos/{$servidor->id}/alta", $destino)
            ->assertSessionHasErrors(['ubicacion_fisica' => 'Indicá dónde está instalado el servidor.']);
        $this->assertTrue($servidor->fresh()->estaDeBaja());
        $this->post("/equipos/{$servidor->id}/alta", $destino + ['ubicacion_fisica' => 'Rack 5'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Rack 5', $servidor->fresh()->ubicacion_fisica);
        $this->assertTrue($servidor->fresh()->esServidor());
        $this->assertFalse($servidor->fresh()->estaDeBaja());
    }

    public function test_la_reparacion_de_un_servidor_habla_del_servidor(): void
    {
        $servidor = $this->servidor();
        $datos = ['fecha' => now()->toDateString(), 'motivo' => 'No enciende'];

        $this->post("/equipos/{$servidor->id}/reparacion", $datos)->assertSessionHasNoErrors();
        $this->post("/equipos/{$servidor->id}/reparacion", $datos)
            ->assertSessionHasErrors(['fecha' => 'Ese servidor ya está en reparación.']);
    }

    public function test_un_mantenimiento_de_un_servidor_cambia_sus_componentes_como_en_una_pc(): void
    {
        $this->post('/equipos', $this->datosServidor())->assertSessionHasNoErrors();
        $servidor = Equipo::firstOrFail();

        $this->post('/mantenimientos', [
            'equipo_id' => $servidor->id, 'tipo' => 'correctivo', 'descripcion' => 'Se cambió el disco.',
            'tecnico_id' => User::first()->id,
            'componentes' => [['componente' => 'Disco', 'accion' => 'reemplazado', 'nombre' => 'SSD NVMe', 'modelo' => '1 TB', 'marca' => '']],
        ])->assertSessionHasNoErrors();

        $this->assertSame('1 TB', $servidor->componentes()->where('tipo', 'Disco')->firstOrFail()->modelo);
        $this->get('/pc/mantenimientos')->assertInertia(fn ($pagina) => $pagina->where('mantenimientos.0.equipo.clasificacion', 'servidor'));
    }
}
