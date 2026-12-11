<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\Mantenimiento;
use App\Models\MantenimientoComponente;
use App\Models\Toner;
use App\Models\User;
use App\Services\Equipos\TonerService;
use App\Support\ComponentesPrincipales;
use App\Support\SectoresDeEjemplo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Datos de ejemplo (ficticios, no son el inventario real del hospital).
 * Las fechas se calculan a partir de hoy para que el tablero siempre tenga datos del último año.
 * Es el mismo contenido que tenía el front en `data/seed.js`.
 */
class DatosDeEjemploSeeder extends Seeder
{
    /** El procesador tiene marca y «modelo o descripción» («Core i5-12500»); el nombre queda vacío. */
    private function proc(string $marca, string $modelo): array
    {
        return ['tipo' => 'Procesador', 'nombre' => '', 'marca' => $marca, 'modelo' => $modelo];
    }

    /** La memoria RAM que lleva cada PC de ejemplo según su procesador: tipo en `nombre` y capacidad en `modelo`. */
    private function ramPara(string $procesador): array
    {
        [$tipo, $capacidad] = match (true) {
            str_contains($procesador, 'Core 2 Duo') => ['DDR3', '4 GB'],
            str_contains($procesador, 'i5-12500'), str_contains($procesador, 'Ryzen 5 5600G') => ['DDR4', '16 GB'],
            default => ['DDR4', '8 GB'],
        };

        return ['tipo' => 'Memoria RAM', 'nombre' => $tipo, 'marca' => '', 'modelo' => $capacidad];
    }

    /** El disco que lleva cada PC de ejemplo según su procesador: tipo en `nombre` y capacidad en `modelo`. */
    private function discoPara(string $procesador): array
    {
        [$tipo, $capacidad] = match (true) {
            str_contains($procesador, 'Core 2 Duo') => ['HDD', '500 GB'],
            str_contains($procesador, 'i5-7400') => ['HDD', '1 TB'],
            str_contains($procesador, 'i3-10100') => ['SSD', '240 GB'],
            default => ['SSD', '480 GB'],
        };

        return ['tipo' => 'Disco', 'nombre' => $tipo, 'marca' => '', 'modelo' => $capacidad];
    }

    private function otro(string $tipo, string $marca, string $modelo): array
    {
        return ['tipo' => $tipo, 'nombre' => '', 'marca' => $marca, 'modelo' => $modelo];
    }

    private function dia(int $dias): Carbon
    {
        return Carbon::today()->subDays($dias);
    }

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Los datos de ejemplo no se cargan en producción: borrarían el inventario real.');
        }

        // Los ids de los equipos se asignan en orden (PC 1–24, impresoras 25–32, teléfonos 33–42, routers 43–47,
        // servidores 48–50, switches 51–53, access points 54–57, teléfonos de reemplazo 58–59), porque las bajas, las reparaciones y los mantenimientos de abajo los usan.
        $this->vaciar();

        // Los técnicos de los mantenimientos son usuarios del sistema: se cargan acá para que «Restablecer» siempre los tenga.
        $this->call(UsuarioSeeder::class);

        $toner = collect([
            ['HP', 'CF258A', 4, 2],
            ['HP', 'CF283A', 3, 2],
            ['Brother', 'TN-3479', 1, 2],
            ['Brother', 'TN-2370', 0, 1],
            ['Epson', '544 Negro (tinta)', 6, 3],
            ['HP', 'CF244A', 2, 1],
        ])->map(fn ($t) => Toner::create(['marca' => $t[0], 'modelo' => $t[1], 'stock_inicial' => 0, 'cantidad' => $t[2], 'minimo' => $t[3]]));

        // Cada área se crea la primera vez que la usa un equipo, con todos sus sectores de ejemplo.
        $areas = [];
        $area = function (string $nombre) use (&$areas): array {
            if (! isset($areas[$nombre])) {
                $nueva = Area::create(['nombre' => $nombre]);
                $areas[$nombre] = ['id' => $nueva->id, 'sectores' => []];
                foreach (SectoresDeEjemplo::de($nombre) as $sector) {
                    $areas[$nombre]['sectores'][$sector] = $nueva->sectores()->create(['nombre' => $sector])->id;
                }
            }

            return $areas[$nombre];
        };

        $equipos = [];
        $agregar = function (array $datos, int $dias, array $componentes = []) use (&$equipos, $area) {
            $fecha = $this->dia($dias);
            $nombreArea = $datos['area'];
            unset($datos['area']);
            $ubicacion = $area($nombreArea);
            $sector = SectoresDeEjemplo::elegir($nombreArea, $datos['nombre'], count($equipos));
            $equipo = new Equipo($datos + [
                'area_id' => $ubicacion['id'], 'sector_id' => $ubicacion['sectores'][$sector], 'estado' => Equipo::ALTA,
            ]);
            $equipo->created_at = $fecha;
            $equipo->updated_at = $fecha;
            $equipo->save();
            foreach ($componentes as $orden => $c) {
                $equipo->componentes()->create($c + ['orden' => $orden]);
            }
            $equipos[] = $equipo;
        };

        // [nombre, N.º de inventario, IP, sistema operativo, área, componentes, días desde el alta]
        $pcs = [
            ['PC de admisión de guardia', 'INF-0001', '10.10.1.21', 'Windows 11', 'Guardia', [$this->proc('Intel', 'Core i5-12500')], 340],
            ['PC de triage', 'INF-0002', '10.10.1.22', 'Windows 11', 'Guardia', [$this->proc('Intel', 'Core i5-12500')], 338],
            ['PC del office de enfermería 2.º piso', 'INF-0003', '10.10.3.15', 'Windows 10', 'Internación 2.º piso', [$this->proc('Intel', 'Core i5-7400')], 320],
            ['PC del office de enfermería 3.er piso', 'INF-0004', '10.10.3.45', 'Windows 10', 'Internación 3.er piso', [$this->proc('Intel', 'Core i5-7400')], 318],
            ['PC de quirófano 1', 'INF-0005', '10.10.2.11', 'Windows 11', 'Quirófano', [$this->proc('AMD', 'Ryzen 5 5600G'), $this->otro('Placa de video', 'NVIDIA', 'GT 1030')], 290],
            ['PC de quirófano 2', 'INF-0006', '10.10.2.12', 'Windows 11', 'Quirófano', [$this->proc('AMD', 'Ryzen 5 5600G'), $this->otro('Placa de video', 'NVIDIA', 'GT 1030')], 290],
            ['PC del consultorio 3', 'INF-0007', '10.10.4.33', 'Windows 10', 'Consultorios externos', [$this->proc('Intel', 'Core i3-10100')], 260],
            ['PC del consultorio 5', 'INF-0008', '10.10.4.35', 'Windows 11', 'Consultorios externos', [$this->proc('Intel', 'Core i3-10100')], 255],
            ['PC de recepción de muestras', 'INF-0009', '10.10.5.10', 'Windows 10', 'Laboratorio', [$this->proc('Intel', 'Core i5-7400')], 230],
            ['PC del analizador de química', 'INF-0010', '10.10.5.12', 'Windows 7', 'Laboratorio', [$this->proc('Intel', 'Core 2 Duo E8400'), $this->otro('Placa serial', 'StarTech', 'PEX2S953')], 225],
            ['PC de farmacia', 'INF-0011', '10.10.6.20', 'Windows 11', 'Farmacia', [$this->proc('Intel', 'Core i5-12500')], 200],
            ['PC de dispensa', 'INF-0012', '10.10.6.21', 'Windows 11', 'Farmacia', [$this->proc('Intel', 'Core i5-12500')], 196],
            ['PC de facturación', 'INF-0013', '10.10.7.40', 'Windows 11', 'Administración', [$this->proc('AMD', 'Ryzen 5 5600G')], 170],
            ['PC de compras', 'INF-0014', '10.10.7.41', 'Windows 10', 'Administración', [$this->proc('Intel', 'Core i3-10100')], 165],
            ['PC de recursos humanos', 'INF-0015', '10.10.7.42', 'Windows 11', 'Administración', [$this->proc('AMD', 'Ryzen 5 5600G')], 160],
            ['PC de archivo de historias clínicas', 'INF-0016', '10.10.7.50', 'Windows 10', 'Archivo', [$this->proc('Intel', 'Core i5-7400'), $this->otro('Placa de red', 'TP-Link', 'TG-3468')], 130],
            ['PC de admisión central 1', 'INF-0017', '10.10.0.15', 'Windows 11', 'Admisión', [$this->proc('Intel', 'Core i5-12500')], 110],
            ['PC de admisión central 2', 'INF-0018', '10.10.0.16', 'Windows 11', 'Admisión', [$this->proc('Intel', 'Core i5-12500')], 108],
            ['PC de imágenes (informes)', 'INF-0019', '10.10.8.30', 'Windows 11', 'Diagnóstico por imágenes', [$this->proc('AMD', 'Ryzen 5 5600G'), $this->otro('Placa de video', 'NVIDIA', 'GT 1030')], 80],
            ['PC de hemoterapia', 'INF-0020', '10.10.5.30', 'Windows 10', 'Hemoterapia', [$this->proc('Intel', 'Core i3-10100')], 62],
            ['PC de la jefatura de enfermería', 'INF-0021', '10.10.3.10', 'Windows 11', 'Internación 2.º piso', [$this->proc('Intel', 'Core i5-12500')], 40],
            ['PC de docencia', 'INF-0022', '10.10.9.10', 'Windows 11', 'Aula de docencia', [$this->proc('AMD', 'Ryzen 5 5600G')], 21],
            ['PC del consultorio 7', 'INF-0023', '10.10.4.37', 'Windows 11', 'Consultorios externos', [$this->proc('Intel', 'Core i3-10100')], 9],
            ['PC de soporte técnico', 'INF-0024', '10.10.9.50', 'Linux', 'Informática', [$this->proc('AMD', 'Ryzen 5 5600G')], 2],
        ];
        foreach ($pcs as [$nombre, $inv, $ip, $sistema, $areaNombre, $componentes, $dias]) {
            // Los principales primero (procesador, RAM y disco), después los otros.
            $procesador = $componentes[0]['modelo'];
            array_splice($componentes, 1, 0, [$this->ramPara($procesador), $this->discoPara($procesador)]);
            $agregar([
                'tipo' => Equipo::PC, 'nombre' => $nombre, 'numero_inventario' => $inv, 'ip' => $ip,
                'sistema_operativo' => $sistema, 'area' => $areaNombre,
            ], $dias, $componentes);
        }

        // [nombre, N.º de inventario, marca, modelo, IP, área, tóner (posición; 1 = el primero), días]
        $impresoras = [
            ['Impresora de administración', 'IMP-0001', 'HP', 'LaserJet Pro M404dn', '10.10.7.100', 'Administración', 1, 300],
            ['Multifunción de guardia', 'IMP-0002', 'Brother', 'DCP-L5650DN', '10.10.1.100', 'Guardia', 3, 296],
            ['Impresora de admisión central', 'IMP-0003', 'HP', 'LaserJet Pro M404dn', '10.10.0.100', 'Admisión', 1, 250],
            ['Impresora de etiquetas', 'IMP-0004', 'Zebra', 'ZD421', '10.10.5.100', 'Laboratorio', null, 190],
            ['Impresora de recetas', 'IMP-0005', 'Epson', 'EcoTank L3250', null, 'Farmacia', 5, 150],
            ['Multifunción de internación', 'IMP-0006', 'HP', 'LaserJet MFP M428fdw', '10.10.3.100', 'Internación 2.º piso', 2, 120],
            ['Impresora de consultorios', 'IMP-0007', 'Brother', 'HL-L2370DW', '10.10.4.100', 'Consultorios externos', 4, 75],
            ['Impresora de docencia', 'IMP-0008', 'HP', 'LaserJet Pro M15w', null, 'Aula de docencia', 6, 30],
        ];
        foreach ($impresoras as [$nombre, $inv, $marca, $modelo, $ip, $areaNombre, $tonerPos, $dias]) {
            $agregar([
                'tipo' => Equipo::IMPRESORA, 'nombre' => $nombre, 'numero_inventario' => $inv, 'marca' => $marca,
                'modelo' => $modelo, 'ip' => $ip, 'area' => $areaNombre,
                'toner_id' => $tonerPos ? $toner[$tonerPos - 1]->id : null,
            ], $dias);
        }

        $this->movimientosDeToner($toner, $equipos);

        // [N.º de interno, N.º de inventario, marca, modelo, IP, área, días]
        $telefonos = [
            ['2201', 'TEL-0001', 'Panasonic', 'KX-T7730', '10.20.1.1', 'Guardia', 310],
            ['2202', 'TEL-0002', 'Grandstream', 'GXP1625', '10.20.1.2', 'Guardia', 305],
            ['2301', 'TEL-0003', 'Grandstream', 'GXP1625', '10.20.2.1', 'Quirófano', 280],
            ['2410', 'TEL-0004', 'Panasonic', 'KX-T7730', '10.20.8.1', 'Internación 2.º piso', 240],
            ['2510', 'TEL-0005', 'Panasonic', 'KX-T7730', '10.20.3.1', 'Internación 3.er piso', 235],
            ['2601', 'TEL-0006', 'Yealink', 'T31P', '10.20.4.1', 'Consultorios externos', 180],
            ['2701', 'TEL-0007', 'Panasonic', 'KX-TS500', '10.20.5.1', 'Laboratorio', 140],
            ['2801', 'TEL-0008', 'Panasonic', 'KX-TS500', '10.20.6.1', 'Farmacia', 135],
            ['2901', 'TEL-0009', 'Yealink', 'T31P', '10.20.7.1', 'Administración', 60],
            ['2101', 'TEL-0010', 'Yealink', 'T31P', '10.20.0.1', 'Admisión', 20],
        ];
        foreach ($telefonos as [$interno, $inv, $marca, $modelo, $ip, $areaNombre, $dias]) {
            $agregar([
                'tipo' => Equipo::TELEFONO, 'nombre' => "Interno $interno", 'interno' => $interno,
                'numero_inventario' => $inv, 'marca' => $marca, 'modelo' => $modelo,
                'ip' => $ip, 'area' => $areaNombre,
            ], $dias);
        }

        // [nombre, N.º de inventario, marca, modelo, IP, área, días, bocas, Wi-Fi, ubicación física]
        $routers = [
            ['Router de borde', 'RTR-0001', 'MikroTik', 'RB4011iGS+', '10.10.254.1', 'Informática', 330, 10, false, 'Sala de servidores'],
            ['Router de guardia', 'RTR-0002', 'TP-Link', 'ER605', '10.10.254.2', 'Guardia', 300, 5, false, 'Cuarto de monitoreo, planta baja'],
            ['Router de quirófano', 'RTR-0003', 'TP-Link', 'ER605', '10.10.254.3', 'Quirófano', 290, 5, false, 'Sala de equipos del quirófano'],
            ['Router de internación', 'RTR-0004', 'Ubiquiti', 'EdgeRouter X', '10.10.254.4', 'Internación 2.º piso', 200, 5, true, 'Rack de piso, 2.º piso'],
            ['Router de administración', 'RTR-0005', 'Ubiquiti', 'EdgeRouter X', '10.10.254.5', 'Administración', 90, 8, true, 'Rack principal, planta baja'],
        ];
        foreach ($routers as [$nombre, $inv, $marca, $modelo, $ip, $areaNombre, $dias, $puertos, $wifi, $ubicacionFisica]) {
            $agregar([
                'tipo' => Equipo::RED, 'clasificacion' => Equipo::CLASE_ROUTER, 'nombre' => $nombre,
                'numero_inventario' => $inv, 'marca' => $marca, 'modelo' => $modelo, 'ip' => $ip, 'area' => $areaNombre,
                'puertos' => $puertos, 'wifi' => $wifi, 'ubicacion_fisica' => $ubicacionFisica,
            ], $dias);
        }

        // Servidores: son PC clasificadas como tales. Van después de los equipos de red para no correr los ids de arriba.
        // [nombre, N.º de inventario, IP, sistema operativo, área, procesador, RAM, disco, días desde el alta, ubicación física]
        $servidores = [
            ['HU-SRV-ARCHIVOS', 'SRV-0001', '10.10.9.2', 'Linux', 'Informática', 'Xeon Silver 4310', '64 GB', '2 TB', 270, 'Sala de servidores, rack 1'],
            ['HU-SRV-HISTORIAS', 'SRV-0002', '10.10.9.3', 'Linux', 'Informática', 'Xeon E-2336', '32 GB', '1 TB', 210, 'Sala de servidores, rack 2'],
            ['HU-SRV-IMAGENES', 'SRV-0003', '10.10.8.5', 'Windows 10', 'Diagnóstico por imágenes', 'Xeon Silver 4314', '64 GB', '2 TB', 90, 'Subsuelo, sala técnica de imágenes'],
        ];
        foreach ($servidores as [$nombre, $inv, $ip, $sistema, $areaNombre, $procesador, $ram, $disco, $dias, $ubicacionFisica]) {
            $agregar([
                'tipo' => Equipo::PC, 'clasificacion' => Equipo::CLASE_SERVIDOR, 'nombre' => $nombre,
                'numero_inventario' => $inv, 'ip' => $ip, 'sistema_operativo' => $sistema, 'area' => $areaNombre, 'ubicacion_fisica' => $ubicacionFisica,
            ], $dias, [
                $this->proc('Intel', $procesador),
                ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => 'Kingston', 'modelo' => $ram],
                ['tipo' => 'Disco', 'nombre' => 'SSD', 'marca' => 'Samsung', 'modelo' => $disco],
            ]);
        }

        // Switches (51–53) y access points (54–57), también después para no correr los ids.
        // [nombre, N.º de inventario, marca, modelo, IP, área, días, bocas]
        $switches = [
            ['Switch de informática', 'SW-0001', 'Cisco', 'CBS350-24T', '10.10.253.1', 'Informática', 250, 24],
            ['Switch de laboratorio', 'SW-0002', 'TP-Link', 'TL-SG1024D', '10.10.253.2', 'Laboratorio', 150, 24],
            ['Switch de guardia', 'SW-0003', 'D-Link', 'DGS-1016D', '10.10.253.3', 'Guardia', 10, 16],
        ];
        foreach ($switches as [$nombre, $inv, $marca, $modelo, $ip, $areaNombre, $dias, $puertos]) {
            $agregar([
                'tipo' => Equipo::RED, 'clasificacion' => Equipo::CLASE_SWITCH, 'nombre' => $nombre,
                'numero_inventario' => $inv, 'marca' => $marca, 'modelo' => $modelo, 'ip' => $ip, 'area' => $areaNombre,
                'puertos' => $puertos,
            ], $dias);
        }

        // [nombre, N.º de inventario, marca, modelo, IP, área, días, ubicación física]
        $accessPoints = [
            ['AP de guardia', 'AP-0001', 'Ubiquiti', 'UniFi 6 Lite', '10.10.252.1', 'Guardia', 220, 'Techo del pasillo, frente al box 1'],
            ['AP de consultorios', 'AP-0002', 'Ubiquiti', 'UniFi 6 Lite', '10.10.252.2', 'Consultorios externos', 160, 'Techo de la sala de espera'],
            ['AP de internación', 'AP-0003', 'TP-Link', 'EAP245', '10.10.252.3', 'Internación 3.er piso', 100, 'Pasillo, junto a la habitación 12'],
            ['AP de aula', 'AP-0004', 'TP-Link', 'EAP225', '10.10.252.4', 'Aula de docencia', 3, 'Pared del fondo del aula'],
        ];
        foreach ($accessPoints as [$nombre, $inv, $marca, $modelo, $ip, $areaNombre, $dias, $ubicacionFisica]) {
            $agregar([
                'tipo' => Equipo::RED, 'clasificacion' => Equipo::CLASE_ACCESS_POINT, 'nombre' => $nombre,
                'numero_inventario' => $inv, 'marca' => $marca, 'modelo' => $modelo, 'ip' => $ip, 'area' => $areaNombre,
                'ubicacion_fisica' => $ubicacionFisica,
            ], $dias);
        }

        // El registro inicial de cada equipo de red, el día en que se cargó.
        foreach (collect($equipos)->where('tipo', Equipo::RED)->values() as $indice => $equipo) {
            $quien = ['Jorge Pereyra', 'Ignacio Bustos'][$indice % 2];
            $inicial = [
                'area' => $equipo->area->nombre, 'sector' => $equipo->sector->nombre,
                'ubicacion_fisica' => $equipo->ubicacion_fisica, 'ip' => $equipo->ip,
            ];
            // El router de administración arrancó en otro lugar y con otra IP (ver `conHistorial`).
            if ($equipo->numero_inventario === 'RTR-0005') {
                $inicial = ['sector' => 'Contaduría', 'ubicacion_fisica' => 'Rack secundario', 'ip' => '10.10.254.9'] + $inicial;
            }
            $this->registro($equipo, EquipoMovimiento::INGRESO, (int) $equipo->created_at->diffInDays(Carbon::today()), '09:15', $quien, $inicial);
        }

        // El registro inicial de cada teléfono, el día en que se cargó.
        foreach (collect($equipos)->where('tipo', Equipo::TELEFONO)->values() as $indice => $equipo) {
            $this->registro($equipo, EquipoMovimiento::INGRESO, (int) $equipo->created_at->diffInDays(Carbon::today()), '09:10', ['Jorge Pereyra', 'Ignacio Bustos'][$indice % 2], [
                'ip' => $equipo->ip,
            ] + $this->foto($equipo));
        }
        // Lo que se les hizo: dos intervenciones y una modificación de datos.
        $this->registro($equipos[33 - 1], EquipoMovimiento::INTERVENCION, 85, '11:20', 'Jorge Pereyra', [
            'observaciones' => 'Sin tono de línea: se reemplazó el cable del teléfono.',
        ] + $this->foto($equipos[33 - 1]));
        $this->registro($equipos[35 - 1], EquipoMovimiento::INTERVENCION, 40, '10:15', 'Ignacio Bustos', [
            'observaciones' => 'No registraba en la central: se actualizó el firmware.',
        ] + $this->foto($equipos[35 - 1]));
        $this->registro($equipos[38 - 1], EquipoMovimiento::MODIFICACION, 13, '16:02', 'Jorge Pereyra', [
            'cambios' => 'Modelo: T30P → T31P',
        ] + $this->foto($equipos[38 - 1]));

        // Dos teléfonos nuevos, para que ningún sector quede sin teléfono. Van al final para no correr los ids: el 58
        // ocupa el lugar del 34, que se fue a Quirófano, y el 59 el del 36, que está en el Depósito. Cada uno heredó el
        // interno del que reemplaza.
        // [reemplaza (id), N.º de inventario, marca, modelo, IP, área, días]
        foreach ([[34, 'TEL-0011', 'Yealink', 'T31P', '10.20.1.3', 'Guardia', 25], [36, 'TEL-0012', 'Yealink', 'T31P', '10.20.8.2', 'Internación 2.º piso', 45]] as [$id, $inv, $marca, $modelo, $ip, $areaNombre, $dias]) {
            $anterior = $equipos[$id - 1];
            $agregar([
                'tipo' => Equipo::TELEFONO, 'nombre' => "Interno {$anterior->interno}", 'interno' => $anterior->interno,
                'numero_inventario' => $inv, 'marca' => $marca, 'modelo' => $modelo, 'ip' => $ip, 'area' => $areaNombre,
            ], $dias);
            $equipos[array_key_last($equipos)]->forceFill(['sector_id' => $anterior->sector_id, 'updated_at' => $this->dia($dias)])->save();
        }
        [$enGuardia, $enInternacion] = array_slice($equipos, -2);

        $seVa = $equipos[34 - 1];
        $antes = ['area_anterior' => $seVa->area->nombre, 'sector_anterior' => $seVa->sector->nombre, 'interno_anterior' => $seVa->interno];
        $quirofano = $area('Quirófano');
        $seVa->forceFill([
            'area_id' => $quirofano['id'], 'sector_id' => $quirofano['sectores']['Quirófano 2'],
            'interno' => '2302', 'nombre' => 'Interno 2302', 'updated_at' => $this->dia(25),
        ])->save();
        $seVa->load(['area', 'sector']);
        $this->registro($seVa, EquipoMovimiento::TRASLADO, 25, '10:40', 'Jorge Pereyra', $antes + $this->enlace($enGuardia) + $this->foto($seVa));
        foreach ([[$enGuardia, $seVa, 25], [$enInternacion, $equipos[36 - 1], 45]] as [$nuevo, $anterior, $dias]) {
            $this->registro($nuevo, EquipoMovimiento::INGRESO, $dias, '10:40', 'Jorge Pereyra', ['ip' => $nuevo->ip] + $this->enlace($anterior) + $this->foto($nuevo));
        }

        // Equipos en el Depósito: [equipo (id), días atrás, ubicación, quién lo dio de baja, observaciones]. Conservan su
        // historial.
        foreach ([
            [10, 2, 'Estante 3, caja 2', 'Jorge Pereyra', 'Quedó sin soporte: el analizador pasó a una PC nueva.'],
            [28, 20, 'Armario 1', 'Ignacio Bustos', 'Sin reparación: el proveedor la devolvió sin arreglo.'],
            [36, 45, 'Estante 5', 'Jorge Pereyra', 'Se cambió por un teléfono IP.'],
            [56, 15, 'Estante 4', 'Ignacio Bustos', 'Se reemplazó por uno más nuevo.'],
        ] as [$id, $dias, $ubicacionDeposito, $quien, $observaciones]) {
            $equipo = $equipos[$id - 1];
            $equipo->forceFill([
                'estado' => Equipo::BAJA, 'fecha_baja' => $this->dia($dias), 'ubicacion_deposito' => $ubicacionDeposito,
                'observacion_baja' => $observaciones, 'updated_at' => $this->dia($dias),
            ])->save();
            $this->movimiento($equipo, EquipoMovimiento::BAJA, $dias, $ubicacionDeposito, $observaciones, $quien, $id === 36 ? $this->enlace($enInternacion) : []);
        }
        $this->conCambioDeUbicacion($equipos[28 - 1]);
        $this->conVueltaDelDeposito($equipos[5 - 1]);
        $this->conHistorial($equipos[47 - 1]);

        // En reparación: [equipo (id), días atrás, qué le pasa]. Siguen de alta; la impresora 31 está en el proveedor.
        foreach ([[4, 6, 'No enciende'], [17, 1, 'Muy lenta'], [31, 5, 'No toma el papel y hace ruido al imprimir.']] as [$id, $dias, $motivo]) {
            $equipos[$id - 1]->forceFill([
                'estado' => Equipo::REPARACION, 'fecha_reparacion' => $this->dia($dias),
                'motivo_reparacion' => $motivo, 'updated_at' => $this->dia($dias),
            ])->save();
        }

        // [equipo (id), tipo, qué se hizo, técnico, días atrás, componentes cambiados (opcional, solo PC)]
        // Un componente cambiado es [componente, acción, por cuál]: para el procesador, la RAM y el disco son sus campos
        // (nombre = tipo, modelo = capacidad, marca) y la ficha de la PC queda con lo reemplazado; para el resto, un texto.
        $mantenimientos = [
            [3, 'preventivo', 'Limpieza interna y cambio de pasta térmica.', 'Jorge Pereyra', 240],
            [10, 'correctivo', 'Reemplazo del disco rígido por falla; se restauró la imagen.', 'Ignacio Bustos', 180, [['Disco', 'reemplazado', ['nombre' => 'SSD', 'modelo' => '480 GB', 'marca' => 'Kingston']]]],
            [1, 'preventivo', 'Limpieza interna y actualización de controladores.', 'Jorge Pereyra', 150],
            [5, 'correctivo', 'No encendía: se reemplazó la fuente de alimentación.', 'Ignacio Bustos', 120, [['Fuente', 'reemplazado', 'Fuente 500 W']]],
            [13, 'preventivo', 'Limpieza interna y revisión del disco.', 'Jorge Pereyra', 95],
            [7, 'correctivo', 'Reinstalación de Windows y de los programas del consultorio.', 'Ignacio Bustos', 70],
            [16, 'preventivo', 'Cambio de pasta térmica y limpieza.', 'Jorge Pereyra', 48],
            [3, 'correctivo', 'Falla de la memoria RAM: se reemplazó el módulo.', 'Ignacio Bustos', 30, [['Memoria RAM', 'reemplazado', ['nombre' => 'DDR4', 'modelo' => '8 GB', 'marca' => 'Kingston']]]],
            [20, 'preventivo', 'Limpieza interna y chequeo del disco.', 'Jorge Pereyra', 12],
            [10, 'preventivo', 'Revisión de la conexión serial con el analizador.', 'Ignacio Bustos', 4],
            // Impresoras: en vez de qué se hizo, el problema por el que se mandaron al proveedor.
            [25, 'preventivo', 'Imprime con manchas y rayas grises.', 'Jorge Pereyra', 100, [], 'Servicio Técnico Cuyo', 88, 'Cambio de tambor y limpieza general.'],
            [26, 'correctivo', 'Se atasca el papel seguido.', 'Ignacio Bustos', 60, [], 'Insumos y Soluciones S.R.L.', 49, 'Cambio de rodillo de arrastre.'],
            [29, 'correctivo', 'No imprime por red.', 'Ignacio Bustos', 33, [], 'Servicio Técnico Cuyo', 24, 'Se reemplazó la placa de red.'],
            [31, 'correctivo', 'No toma el papel y hace ruido al imprimir.', 'Ignacio Bustos', 5, [], 'Servicio Técnico Cuyo'],
            [48, 'preventivo', 'Revisión de los discos y de las copias de seguridad.', 'Ignacio Bustos', 15],
        ];
        $usuarios = User::pluck('id', 'name');
        foreach ($mantenimientos as $indice => $m) {
            [$equipoId, $tipo, $descripcion, $tecnico, $dias] = $m;
            $mantenimiento = new Mantenimiento([
                'equipo_id' => $equipoId, 'tipo' => $tipo, 'descripcion' => $descripcion,
                'tecnico' => $tecnico, 'tecnico_id' => $usuarios[$tecnico], 'fecha' => $this->dia($dias),
                'proveedor' => $m[6] ?? null, // solo las impresoras: se mandan a un proveedor externo
                'fecha_regreso' => isset($m[7]) ? $this->dia($m[7]) : null, 'resultado' => $m[8] ?? null,
            ]);
            // Se registraron el día de su fecha, en horario de trabajo.
            $mantenimiento->created_at = $mantenimiento->updated_at = $this->dia($dias)->setTime(8 + $indice % 9, ($indice * 13) % 60);
            $mantenimiento->save();
            foreach ($m[5] ?? [] as $orden => [$componente, $accion, $nuevo]) {
                $campos = ['nombre' => '', 'marca' => '', 'modelo' => ''];
                $anterior = '';
                if (is_array($nuevo)) {
                    $campos = $nuevo + $campos;
                    $nuevo = ComponentesPrincipales::texto($componente, $campos);
                    $ficha = $equipos[$equipoId - 1]->componentes()->where('tipo', $componente)->first();
                    $anterior = ComponentesPrincipales::texto($componente, $ficha->only(['nombre', 'marca', 'modelo']));
                    $ficha->update($campos);
                }
                MantenimientoComponente::create([
                    'mantenimiento_id' => $mantenimiento->id, 'componente' => $componente, 'accion' => $accion,
                    'detalle' => $nuevo, 'anterior' => $anterior, 'orden' => $orden,
                ] + $campos);
            }
        }
        $this->conCambioDeFecha();
    }

    /**
     * Compras (con su precio) e instalaciones de los últimos meses. El stock inicial es 0 y las cuentas dan el stock de
     * hoy: 4, 3, 1, 0, 6 y 2. Cada impresora termina con un registro abierto, y ninguna instalación cae mientras la
     * impresora 31 está en reparación.
     *
     * @param  Collection<int, Toner>  $toner
     * @param  array<int, Equipo>  $equipos  Indexados desde 0: la impresora 25 es `$equipos[24]`.
     */
    private function movimientosDeToner($toner, array $equipos): void
    {
        $tecnicos = User::whereIn('name', ['Mariana Torres', 'Jorge Pereyra', 'Ignacio Bustos'])->get()->values();

        // [tóner (posición), días atrás, cantidad, precio unitario]
        foreach ([
            [1, 300, 6, 94500], [1, 150, 6, 101800],
            [2, 115, 4, 61200], [2, 40, 2, 64900],
            [3, 290, 2, 128000], [3, 160, 2, 134500],
            [4, 72, 2, 47800],
            [5, 145, 6, 17900], [5, 80, 3, 18700],
            [6, 28, 3, 58300],
        ] as $n => [$pos, $dias, $cantidad, $precio]) {
            $quien = $tecnicos[$n % $tecnicos->count()];
            $compra = $toner[$pos - 1]->compras()->make([
                'fecha' => $this->dia($dias), 'cantidad' => $cantidad, 'precio_unitario' => $precio,
                'user_id' => $quien->id, 'usuario' => $quien->name,
            ]);
            $compra->created_at = $this->dia($dias)->setTime(11, 0);
            $compra->save();
        }

        // [impresora (id), tóner (posición), [[días atrás, contador al instalar], ...]]: la última queda en uso.
        foreach ([
            [25, 1, [[290, 0], [215, 2900], [140, 5800], [60, 8650]]],
            [27, 1, [[240, 400], [170, 3250], [95, 6150], [20, 9000]]],
            [26, 3, [[285, 500], [170, 12100], [45, 24350]]],
            [29, 5, [[140, 0], [85, 4300], [30, 8700]]],
            [30, 2, [[110, 100], [62, 1650], [15, 3200]]],
            [31, 4, [[70, 150], [28, 2650]]],
            [32, 6, [[25, 120]]],
        ] as $n => [$id, $pos, $instalaciones]) {
            $impresora = $equipos[$id - 1];
            $quien = $tecnicos[$n % $tecnicos->count()];
            foreach ($instalaciones as $i => [$dias, $contador]) {
                $siguiente = $instalaciones[$i + 1] ?? null;
                $utilizacion = $toner[$pos - 1]->utilizaciones()->make([
                    'equipo_id' => $impresora->id, 'impresora' => "{$impresora->numero_inventario} · {$impresora->nombre}",
                    'fecha_instalacion' => $this->dia($dias), 'contador_inicial' => $contador,
                    'fecha_reemplazo' => $siguiente ? $this->dia($siguiente[0]) : null,
                    'contador_final' => $siguiente[1] ?? null, 'paginas' => $siguiente ? $siguiente[1] - $contador : null,
                    'toner_anterior_id' => $i === 0 ? null : $toner[$pos - 1]->id,
                    'user_id' => $quien->id, 'usuario' => $quien->name,
                ]);
                $utilizacion->created_at = $this->dia($dias)->setTime(9, 30);
                $utilizacion->save();
            }
        }

        $servicio = app(TonerService::class);
        foreach ($toner as $t) {
            $t->update(['cantidad' => $servicio->calcularStock($t)]);
        }
    }

    /** Un movimiento en el Depósito, registrado a media mañana del día en que se hizo. */
    private function movimiento(Equipo $equipo, string $tipo, int $dias, string $ubicacion, string $observaciones, string $quien, array $extra = []): void
    {
        $movimiento = $equipo->movimientos()->make([
            'tipo' => $tipo, 'fecha' => $this->dia($dias), 'ubicacion' => $ubicacion,
            'observaciones' => $observaciones, 'user_id' => User::where('name', $quien)->value('id'), 'usuario' => $quien,
        ] + $extra + ($equipo->tipo === Equipo::TELEFONO ? $this->foto($equipo) : []));
        $movimiento->created_at = $this->dia($dias)->setTime(10, 30);
        $movimiento->save();
    }

    /** El área, el sector y el interno que guarda cada movimiento de un teléfono. */
    private function foto(Equipo $equipo): array
    {
        return ['area' => $equipo->area->nombre, 'sector' => $equipo->sector->nombre, 'interno' => $equipo->interno];
    }

    /** Lo que un movimiento guarda del otro teléfono de un reemplazo. */
    private function enlace(Equipo $otro): array
    {
        return ['relacionado_id' => $otro->id, 'relacionado' => "{$otro->nombre} · {$otro->numero_inventario}"];
    }

    /** Un movimiento del historial de un equipo de red o de un teléfono, con la hora en que se registró. */
    private function registro(Equipo $equipo, string $tipo, int $dias, string $hora, string $quien, array $datos): void
    {
        $movimiento = $equipo->movimientos()->make($datos + [
            'tipo' => $tipo, 'fecha' => $this->dia($dias), 'user_id' => User::where('name', $quien)->value('id'), 'usuario' => $quien,
        ]);
        $movimiento->created_at = $this->dia($dias)->setTimeFromTimeString($hora);
        $movimiento->save();
    }

    /**
     * La historia del router de administración: un cambio de IP, una ida y vuelta del Depósito y cambios de sector, de IP
     * y de ubicación física, hasta quedar como está ahora.
     */
    private function conHistorial(Equipo $equipo): void
    {
        $area = $equipo->area->nombre;
        $sector = $equipo->sector->nombre;
        $enContaduria = ['area' => $area, 'sector' => 'Contaduría', 'ubicacion_fisica' => 'Rack secundario'];

        $this->registro($equipo, EquipoMovimiento::IP, 60, '12:30', 'Ignacio Bustos', ['ip_anterior' => '10.10.254.9', 'ip' => '10.10.254.8']);
        $this->registro($equipo, EquipoMovimiento::BAJA, 26, '08:05', 'Ignacio Bustos', ['ubicacion' => 'Estante 4']);
        $this->registro($equipo, EquipoMovimiento::ALTA, 26, '11:40', 'Jorge Pereyra', $enContaduria);
        $this->registro($equipo, EquipoMovimiento::TRASLADO, 19, '16:20', 'Jorge Pereyra', [
            'area' => $area, 'sector' => $sector, 'ubicacion_fisica' => 'Rack secundario',
            'area_anterior' => $area, 'sector_anterior' => 'Contaduría', 'ubicacion_fisica_anterior' => 'Rack secundario',
        ]);
        $this->registro($equipo, EquipoMovimiento::IP, 13, '10:15', 'Jorge Pereyra', ['ip_anterior' => '10.10.254.8', 'ip' => $equipo->ip]);
        $this->registro($equipo, EquipoMovimiento::TRASLADO, 5, '14:32', 'Ignacio Bustos', [
            'area' => $area, 'sector' => $sector, 'ubicacion_fisica' => $equipo->ubicacion_fisica,
            'area_anterior' => $area, 'sector_anterior' => $sector, 'ubicacion_fisica_anterior' => 'Rack secundario',
        ]);
    }

    /** Una impresora del Depósito que después se cambió de lugar: la baja queda debajo del cambio. */
    private function conCambioDeUbicacion(Equipo $equipo): void
    {
        $equipo->forceFill(['ubicacion_deposito' => 'Armario 2, estante 1', 'updated_at' => $this->dia(8)])->save();
        $this->movimiento($equipo, EquipoMovimiento::UBICACION, 8, 'Armario 2, estante 1', 'Se reordenó el Depósito.', 'Jorge Pereyra');
    }

    /** Una PC que estuvo en el Depósito y volvió al área y el sector donde está ahora: queda de alta, con los dos movimientos. */
    private function conVueltaDelDeposito(Equipo $equipo): void
    {
        $this->movimiento($equipo, EquipoMovimiento::BAJA, 70, 'Estante 2', 'Se guardó mientras se refaccionaba el sector.', 'Ignacio Bustos');
        $vuelta = $equipo->movimientos()->make([
            'tipo' => EquipoMovimiento::ALTA, 'fecha' => $this->dia(55), 'area' => $equipo->area->nombre,
            'sector' => $equipo->sector->nombre, 'user_id' => User::where('name', 'Jorge Pereyra')->value('id'),
            'usuario' => 'Jorge Pereyra',
        ]);
        $vuelta->created_at = $this->dia(55)->setTime(10, 30);
        $vuelta->save();
    }

    /**
     * Un mantenimiento al que un administrador le corrigió la fecha: se registró un día y, al día siguiente, el
     * administrador la pasó a dos días antes (era cuando de verdad se hizo).
     */
    private function conCambioDeFecha(): void
    {
        $mantenimiento = Mantenimiento::where('equipo_id', 13)->firstOrFail();
        $registrada = $mantenimiento->fecha->copy();
        $administrador = User::where('rol', User::ADMINISTRADOR)->orderBy('id')->firstOrFail();

        $mantenimiento->update(['fecha' => $registrada->copy()->subDays(2)]);
        $cambio = $mantenimiento->cambiosFecha()->make([
            'fecha_anterior' => $registrada, 'fecha_nueva' => $registrada->copy()->subDays(2),
            'user_id' => $administrador->id, 'usuario' => $administrador->name, 'descripcion' => $mantenimiento->descripcion,
        ]);
        $cambio->created_at = $registrada->copy()->addDay()->setTime(11, 5);
        $cambio->save();
    }

    /** Deja las tablas vacías para poder repetir el seeder («Restablecer datos de ejemplo»). */
    private function vaciar(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'toner_utilizaciones', 'toner_compras', 'mantenimiento_cambios_fecha', 'mantenimiento_componentes', 'mantenimientos', 'equipo_movimientos', 'componentes',
            'equipos', 'toner', 'sectores', 'areas',
        ] as $tabla) {
            DB::table($tabla)->truncate();
        }
        Schema::enableForeignKeyConstraints();
    }
}
