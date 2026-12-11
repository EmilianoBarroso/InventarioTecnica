<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Support\ComponentesPrincipales;

/** Mantenimiento de PC: componentes cambiados y PC en reparación (`PcMantenimientoService`). */
class PcTest extends MantenimientoTestCase
{
    public function test_una_pc_en_reparacion_si_admite_mantenimientos(): void
    {
        $this->pc->update(['estado' => Equipo::REPARACION]);

        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();
    }

    public function test_componentes_que_no_es_lista_no_rompe_el_servidor(): void
    {
        $this->post('/mantenimientos', $this->datos(['componentes' => 'texto suelto']))->assertStatus(302);
    }

    public function test_un_mantenimiento_de_pc_no_la_manda_a_reparacion(): void
    {
        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();

        $this->assertSame(Equipo::ALTA, $this->pc->fresh()->estado);
    }

    /** Registra un mantenimiento con esas filas de «Componentes cambiados». */
    private function registrar(array $componentes)
    {
        return $this->post('/mantenimientos', $this->datos(['componentes' => $componentes]));
    }

    private function fichaDe(string $tipo): array
    {
        return $this->pc->componentes()->where('tipo', $tipo)->first()->only(['nombre', 'marca', 'modelo']);
    }

    public function test_reemplazar_el_procesador_carga_marca_y_modelo_y_deja_la_ficha_completa(): void
    {
        $this->registrar([['componente' => 'Procesador', 'accion' => 'reemplazado', 'marca' => 'AMD', 'modelo' => 'Ryzen 7 5700X']])
            ->assertSessionHasNoErrors();

        $fila = Mantenimiento::with('componentes')->first()->componentes[0];
        $this->assertSame('AMD Ryzen 7 5700X', $fila->detalle, 'por cuál se reemplazó, armado con los campos');
        $this->assertSame('Intel Core i5-7400', $fila->anterior);
        $this->assertSame(['nombre' => '', 'marca' => 'AMD', 'modelo' => 'Ryzen 7 5700X'], $this->fichaDe('Procesador'));
    }

    public function test_reemplazar_el_disco_carga_tipo_capacidad_y_marca_y_deja_la_ficha_completa(): void
    {
        $this->registrar([['componente' => 'disco', 'accion' => 'reemplazado', 'nombre' => 'SSD NVMe', 'modelo' => '1 TB', 'marca' => 'Kingston']])
            ->assertSessionHasNoErrors();

        $fila = Mantenimiento::with('componentes')->first()->componentes[0];
        $this->assertSame('Disco', $fila->componente, 'se guarda con el nombre del componente');
        $this->assertSame('SSD NVMe 1 TB Kingston', $fila->detalle, 'tipo, capacidad y marca');
        $this->assertSame('HDD 500 GB WD', $fila->anterior);
        $this->assertSame(['nombre' => 'SSD NVMe', 'marca' => 'Kingston', 'modelo' => '1 TB'], $this->fichaDe('Disco'));
        $this->assertCount(3, $this->pc->componentes()->get(), 'se reemplaza el que había, no se agrega otro');
    }

    public function test_la_marca_de_la_ram_y_del_disco_es_opcional(): void
    {
        $this->registrar([
            ['componente' => 'Memoria RAM', 'accion' => 'reemplazado', 'nombre' => 'DDR5', 'modelo' => '16 GB'],
            ['componente' => 'Disco', 'accion' => 'reemplazado', 'nombre' => 'SSD', 'modelo' => '480 GB'],
        ])->assertSessionHasNoErrors();

        $this->assertSame('DDR5 16 GB', Mantenimiento::first()->componentes[0]->detalle);
        $this->assertSame(['nombre' => 'DDR5', 'marca' => '', 'modelo' => '16 GB'], $this->fichaDe('Memoria RAM'));
        $this->assertSame(['nombre' => 'SSD', 'marca' => '', 'modelo' => '480 GB'], $this->fichaDe('Disco'));
    }

    public function test_los_principales_piden_sus_campos_con_los_mensajes_del_alta(): void
    {
        $this->registrar([
            ['componente' => 'Procesador', 'accion' => 'reemplazado'],
            ['componente' => 'Memoria RAM', 'accion' => 'reemplazado'],
            ['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => 'SSD 480 GB'],
        ])->assertSessionHasErrors([
            'componentes.0.marca' => 'Indicá la marca.',
            'componentes.0.modelo' => 'Indicá el modelo o la descripción.',
            'componentes.1.nombre' => 'Indicá el tipo de memoria.',
            'componentes.1.modelo' => 'Indicá la capacidad.',
            'componentes.2.nombre' => 'Indicá el tipo de disco.',
            'componentes.2.modelo' => 'Indicá la capacidad.',
        ]);
        $this->assertDatabaseCount('mantenimientos', 0);
        $this->assertSame('Intel', $this->fichaDe('Procesador')['marca'], 'si hay errores la ficha no cambia');
    }

    public function test_un_principal_reparado_no_pide_nada_y_no_cambia_la_ficha(): void
    {
        $this->registrar([['componente' => 'Disco', 'accion' => 'reparado']])->assertSessionHasNoErrors();

        $fila = Mantenimiento::first()->componentes[0];
        $this->assertSame(['', '', '', ''], [$fila->detalle, $fila->nombre, $fila->marca, $fila->modelo]);
        $this->assertSame(['nombre' => 'HDD', 'marca' => 'WD', 'modelo' => '500 GB'], $this->fichaDe('Disco'));
    }

    public function test_los_otros_componentes_siguen_con_texto_libre(): void
    {
        $this->registrar([
            ['componente' => 'Fuente', 'accion' => 'reemplazado', 'detalle' => 'Fuente 500 W'],
            ['componente' => 'Placa de video', 'accion' => 'reparado'],
        ])->assertSessionHasNoErrors();

        $fuente = Mantenimiento::first()->componentes[0];
        $this->assertSame(['Fuente 500 W', '', '', ''], [$fuente->detalle, $fuente->nombre, $fuente->marca, $fuente->modelo]);
        $this->assertTrue($this->pc->componentes()->where('tipo', 'Fuente')->where('nombre', 'Fuente 500 W')->exists(), 'la PC no la tenía: se agrega');
        $this->assertCount(4, $this->pc->componentes()->get(), 'un componente reparado no se agrega a la PC');
    }

    public function test_un_otro_componente_escrito_a_mano_se_guarda_con_su_nombre(): void
    {
        $this->registrar([['componente' => 'Placa serial', 'accion' => 'reemplazado', 'detalle' => 'StarTech PEX2S953']])->assertSessionHasNoErrors();

        $this->assertSame('Placa serial', Mantenimiento::first()->componentes[0]->componente);
        $this->assertTrue($this->pc->componentes()->where('tipo', 'Placa serial')->exists());
    }

    public function test_pide_el_componente_y_por_cual_se_reemplazo(): void
    {
        $this->registrar([
            ['componente' => '', 'accion' => 'reemplazado', 'detalle' => 'Algo'],
            ['componente' => 'Fuente', 'accion' => 'reemplazado', 'detalle' => ''],
        ])->assertSessionHasErrors([
            'componentes.0.componente' => 'Elegí el componente.',
            'componentes.1.detalle' => 'Indicá por cuál se reemplazó.',
        ]);
    }

    public function test_los_campos_del_componente_tienen_un_largo_maximo(): void
    {
        $this->registrar([['componente' => 'Procesador', 'accion' => 'reemplazado', 'marca' => str_repeat('a', 61), 'modelo' => 'Ryzen']])
            ->assertSessionHasErrors(['componentes.0.marca' => 'Es demasiado largo (máximo 60 caracteres).']);
    }

    public function test_editar_no_toca_la_pc_y_conserva_lo_que_habia_antes(): void
    {
        $this->registrar([['componente' => 'Disco', 'accion' => 'reemplazado', 'nombre' => 'SSD', 'modelo' => '480 GB']]);
        $m = Mantenimiento::first();

        $this->put("/mantenimientos/{$m->id}", $this->datos(['descripcion' => 'Corregido', 'componentes' => [
            ['componente' => 'Disco', 'accion' => 'reemplazado', 'nombre' => 'SSD NVMe', 'modelo' => '1 TB', 'marca' => 'Crucial'],
        ]]))->assertSessionHasNoErrors();

        $fila = $m->refresh()->load('componentes')->componentes[0];
        $this->assertSame('Corregido', $m->descripcion);
        $this->assertSame('HDD 500 GB WD', $fila->anterior, 'lo que había antes no cambia al editar');
        $this->assertSame(['SSD NVMe 1 TB Crucial', 'SSD NVMe', '1 TB', 'Crucial'], [$fila->detalle, $fila->nombre, $fila->modelo, $fila->marca]);
        $this->assertSame(['nombre' => 'SSD', 'marca' => '', 'modelo' => '480 GB'], $this->fichaDe('Disco'), 'la PC no cambia al editar');
    }

    public function test_al_editar_vuelven_los_campos_guardados(): void
    {
        $this->registrar([['componente' => 'Disco', 'accion' => 'reemplazado', 'nombre' => 'SSD', 'modelo' => '480 GB', 'marca' => 'Kingston']]);

        $this->get('/pc/mantenimientos')->assertInertia(fn ($p) => $p
            ->where('mantenimientos.0.componentes.0.componente', 'Disco')
            ->where('mantenimientos.0.componentes.0.nombre', 'SSD')
            ->where('mantenimientos.0.componentes.0.modelo', '480 GB')
            ->where('mantenimientos.0.componentes.0.marca', 'Kingston')
            ->where('mantenimientos.0.componentes.0.detalle', 'SSD 480 GB Kingston')
            ->etc());
    }

    public function test_un_mantenimiento_viejo_con_texto_libre_se_puede_editar_sin_cargar_los_campos(): void
    {
        $m = Mantenimiento::create([
            'equipo_id' => $this->pc->id, 'fecha' => now()->toDateString(), 'tipo' => 'correctivo', 'descripcion' => 'Viejo',
            'tecnico' => 'Jorge Pereyra', 'tecnico_id' => $this->tecnico->id,
        ]);
        $m->componentes()->create(['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => 'Kingston A400 480 GB', 'anterior' => 'WD Blue 500 GB', 'orden' => 0]);

        $this->put("/mantenimientos/{$m->id}", $this->datos(['descripcion' => 'Viejo, corregido', 'componentes' => [
            ['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => 'Kingston A400 480 GB'],
        ]]))->assertSessionHasNoErrors();

        $fila = $m->refresh()->load('componentes')->componentes[0];
        $this->assertSame(['Kingston A400 480 GB', 'WD Blue 500 GB', ''], [$fila->detalle, $fila->anterior, $fila->nombre]);
    }

    public function test_un_mantenimiento_nuevo_no_puede_reemplazar_un_principal_con_texto_libre(): void
    {
        $this->registrar([['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => 'Kingston A400 480 GB']])
            ->assertSessionHasErrors(['componentes.0.nombre' => 'Indicá el tipo de disco.', 'componentes.0.modelo' => 'Indicá la capacidad.']);
        $this->assertSame('HDD', $this->fichaDe('Disco')['nombre']);
    }

    public function test_el_texto_de_cada_componente_sigue_el_orden_de_su_formulario(): void
    {
        $this->assertSame('Intel Core i5-7400', ComponentesPrincipales::texto('procesador', ['nombre' => '', 'marca' => 'Intel', 'modelo' => 'Core i5-7400']));
        $this->assertSame('SSD NVMe 1 TB Kingston', ComponentesPrincipales::texto('Disco', ['nombre' => 'SSD NVMe', 'marca' => 'Kingston', 'modelo' => '1 TB']));
        $this->assertSame('GeForce NVIDIA GT 1030', ComponentesPrincipales::texto('Placa de video', ['nombre' => 'GeForce', 'marca' => 'NVIDIA', 'modelo' => 'GT 1030']));
    }

    public function test_con_un_reemplazo_valido_y_otro_invalido_no_se_guarda_nada(): void
    {
        $this->registrar([
            ['componente' => 'Procesador', 'accion' => 'reemplazado', 'marca' => 'AMD', 'modelo' => 'Ryzen 7 5700X'],
            ['componente' => 'Disco', 'accion' => 'reemplazado'],
        ])->assertSessionHasErrors('componentes.1.nombre');

        $this->assertDatabaseCount('mantenimientos', 0);
        $this->assertSame('Intel', $this->fichaDe('Procesador')['marca']);
    }

    public function test_dos_filas_del_mismo_componente_no_lo_duplican_en_la_ficha(): void
    {
        $this->registrar([
            ['componente' => 'Fuente', 'accion' => 'reemplazado', 'detalle' => 'Fuente 500 W'],
            ['componente' => 'Fuente', 'accion' => 'reemplazado', 'detalle' => 'Fuente 600 W'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Fuente 600 W'], $this->pc->componentes()->where('tipo', 'Fuente')->pluck('nombre')->all());
    }
}
