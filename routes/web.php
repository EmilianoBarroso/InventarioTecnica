<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DatosDeEjemploController;
use App\Http\Controllers\DepositoController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\MantenimientoController;
use App\Http\Controllers\TableroController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\TonerController;
use App\Http\Controllers\UbicacionController;
use App\Models\Equipo;
use App\Support\TiposEquipo;
use Illuminate\Support\Facades\Route;

// Ingreso: solo sin sesión.
Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [AuthController::class, 'formulario'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'ingresar'])->middleware('throttle:5,1'); // Se limita el numero de intentos a 5
});

// Todo lo demás pide sesión.
Route::middleware('auth')->group(function () {
    Route::post('/salir', [AuthController::class, 'salir']);
    Route::post('/restablecer', [DatosDeEjemploController::class, 'restablecer']);
    Route::put('/mi-contrasena', [TecnicoController::class, 'miContrasena']);

    // Técnicos: solo el administrador.
    Route::middleware('can:administrar')->group(function () {
        Route::get('/tecnicos', [TecnicoController::class, 'index']);
        Route::post('/tecnicos', [TecnicoController::class, 'store']);
        Route::put('/tecnicos/{user}', [TecnicoController::class, 'update'])->whereNumber('user');
        Route::delete('/tecnicos/{user}', [TecnicoController::class, 'destroy'])->whereNumber('user');
        Route::post('/tecnicos/{user}/desactivar', [TecnicoController::class, 'desactivar'])->whereNumber('user');
        Route::post('/tecnicos/{user}/activar', [TecnicoController::class, 'activar'])->whereNumber('user');
        Route::post('/tecnicos/{user}/contrasena', [TecnicoController::class, 'contrasena'])->whereNumber('user');
        // «Área nueva»: un área (o una que ya existe) con un sector nuevo.
        Route::post('/areas', [UbicacionController::class, 'store']);
    });

    // Eliminar y anular: solo el administrador (el usuario común registra y edita, no borra).
    Route::middleware('can:administrar')->group(function () {
        Route::delete('/equipos/{equipo}', [EquipoController::class, 'destroy']);
        // Áreas y sectores: sus equipos pasan antes a otro lugar.
        Route::delete('/areas/{area}', [UbicacionController::class, 'destroyArea']);
        Route::delete('/sectores/{sector}', [UbicacionController::class, 'destroySector']);
        Route::delete('/mantenimientos/{mantenimiento}', [MantenimientoController::class, 'destroy']);
        Route::delete('/toner/{toner}', [TonerController::class, 'destroy']);
        Route::delete('/toner/compras/{compra}', [TonerController::class, 'eliminarCompra']);
        Route::delete('/toner/instalaciones/{utilizacion}', [TonerController::class, 'anularInstalacion'])->whereNumber('utilizacion');
    });

    Route::get('/', TableroController::class);
    Route::redirect('/equipos', '/pc');
    Route::get('/deposito', DepositoController::class);

    // PC, impresoras, teléfonos y equipos de red comparten controladores: el tipo sale de la ruta.
    foreach (TiposEquipo::RUTAS as $tipo => $ruta) {
        Route::get("/$ruta", [EquipoController::class, 'index'])->defaults('tipo', $tipo);
        Route::get("/$ruta/nuevo", [EquipoController::class, 'create'])->defaults('tipo', $tipo);
        if (TiposEquipo::conMantenimiento($tipo)) {
            Route::get("/$ruta/mantenimientos", [MantenimientoController::class, 'index'])->defaults('tipo', $tipo);
        }
        Route::get("/$ruta/{equipo}", [EquipoController::class, 'show'])->whereNumber('equipo')->defaults('tipo', $tipo);
        Route::get("/$ruta/{equipo}/editar", [EquipoController::class, 'edit'])->whereNumber('equipo')->defaults('tipo', $tipo);
    }

    // El historial de todos los teléfonos.
    Route::get('/telefonos/historial', [EquipoController::class, 'historial'])->defaults('tipo', Equipo::TELEFONO);

    // El historial de todos los equipos de red (routers, switches y access points juntos).
    Route::get('/equipos-de-red/historial', [EquipoController::class, 'historialRed']);

    // Las direcciones de cuando la sección se llamaba «Routers».
    Route::redirect('/routers', '/equipos-de-red');
    Route::redirect('/routers/{equipo}', '/equipos-de-red/{equipo}')->whereNumber('equipo');

    // Guardar equipos (no dependen del tipo de la ruta).
    Route::post('/equipos', [EquipoController::class, 'store']);
    Route::post('/equipos/verificar', [EquipoController::class, 'verificar']);
    Route::put('/equipos/{equipo}', [EquipoController::class, 'update']);
    Route::post('/equipos/{equipo}/baja', [EquipoController::class, 'baja']);
    Route::post('/equipos/{equipo}/alta', [EquipoController::class, 'alta']);
    Route::post('/equipos/{equipo}/ubicacion-deposito', [EquipoController::class, 'ubicacionDeposito']);
    Route::post('/equipos/{equipo}/ubicacion', [EquipoController::class, 'ubicacion']);
    Route::post('/equipos/{equipo}/ip', [EquipoController::class, 'ip']);
    // «Corregir asignación» cambia el interno o mueve el aparato: solo el administrador. El resto usa «Cambiar teléfono».
    Route::post('/equipos/{equipo}/asignacion', [EquipoController::class, 'asignacion'])->middleware('can:administrar');
    Route::post('/equipos/{equipo}/reemplazo', [EquipoController::class, 'reemplazo']);
    Route::post('/equipos/{equipo}/intervencion', [EquipoController::class, 'intervencion']);
    Route::post('/equipos/{equipo}/reparacion', [EquipoController::class, 'reparacion']);
    Route::delete('/equipos/{equipo}/reparacion', [EquipoController::class, 'reparada']);

    Route::post('/mantenimientos', [MantenimientoController::class, 'store']);
    Route::put('/mantenimientos/{mantenimiento}', [MantenimientoController::class, 'update']);

    Route::get('/toner', [TonerController::class, 'index']);
    Route::get('/toner/historial', [TonerController::class, 'historial']);
    Route::get('/toner/estadisticas', [TonerController::class, 'estadisticas']);
    Route::get('/toner/{toner}', [TonerController::class, 'show'])->whereNumber('toner');
    Route::post('/toner', [TonerController::class, 'store']);
    Route::put('/toner/{toner}', [TonerController::class, 'update']);
    Route::post('/toner/{toner}/compras', [TonerController::class, 'compra']);
    Route::post('/toner/instalaciones', [TonerController::class, 'instalar']);

    // Cualquier otra dirección: la pantalla «No encontramos esa página» (ver bootstrap/app.php).
    Route::fallback(fn () => abort(404));
});
