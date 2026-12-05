# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Proyecto

Inventario de equipos informáticos del Hospital Universitario. Un solo sistema: Laravel 12 + Inertia + React 19 + Tailwind 4, MySQL `inventario` (Laragon). No hay API aparte ni carpetas separadas.

Todo (código, comentarios, mensajes de error, textos de la interfaz, commits) está en **español rioplatense** («Indicá», «Revisá», «Elegí»). Mantener ese estilo.

La interfaz sigue la *Plantilla de interfaz HU* y el *Manual de Marca HU* (Montserrat, azul `#003764`, dorado `#C7A36E`, modo claro y oscuro).

## Comandos

```bash
php artisan serve                 # http://127.0.0.1:8000 (usar el PHP de Laragon, no el de XAMPP del PATH)
npm run build                     # compila la interfaz a public/build
npm run dev                       # Vite en caliente (opcional, junto con artisan serve)
npm run lint                      # ESLint sobre resources/js
php artisan test                  # todas las pruebas (SQLite en memoria, ver phpunit.xml)
php artisan test --filter=nombreDelTest            # una sola prueba
php artisan test tests/Feature/Mantenimientos/ImpresoraTest.php   # pruebas de un equipo (Equipos/ y Mantenimientos/, un archivo por tipo + ComunTest)
vendor/bin/pint                   # estilo del código PHP
php artisan migrate
php artisan db:seed               # usuarios de prueba + DatosDeEjemploSeeder
```

- **Si no hay `public/hot` (Vite apagado), los cambios en JSX no se ven hasta correr `npm run build`.** Después de tocar el front: `npm run lint` y `npm run build`.
- Usuarios de prueba (contraseña `inventario`): `soporte@hospital.uncu.edu.ar` (administrador) y `jorge.pereyra@hospital.uncu.edu.ar` (usuario); también existe `ignacio.bustos@hospital.uncu.edu.ar`.
- Vite 6 y `laravel-vite-plugin` 1.x a propósito (Node 22.11; Vite 7 pide 22.12+). No actualizar.
- No commitear `.phpunit.result.cache`.

## Arquitectura

**Un solo modelo `Equipo` para los cuatro tipos** (`pc`, `impresora`, `telefono`, `router`), distinguidos por la columna `tipo`. Las rutas se generan en un bucle sobre `TiposEquipo::RUTAS` (`/pc`, `/impresoras`, `/telefonos`, `/routers`) y comparten `EquipoController` y `MantenimientoController`; el tipo llega como `->defaults('tipo', …)`. Las escrituras van a rutas sin tipo (`/equipos`, `/mantenimientos`, `/toner`).

**Lógica separada por equipo (base común + un archivo por tipo):**
- `app/Services/Equipos/`: `EquipoBase` (abstracta: campos comunes, N.º de inventario e IP únicos, área, alta, edición, baja, vuelta al alta) y `PcService`, `ImpresoraService`, `TelefonoService`, `RouterService`, que definen `tipo()`, `campos()` y completan ganchos (`limpiarPropio`, `erroresPropios`, `despuesDeGuardar`) o reemplazan métodos (`enviarAReparacion` solo PC, `marcarReparada` de impresora). `EquipoBase::para($tipo)` devuelve el service del tipo.
- `app/Services/Mantenimientos/`: `MantenimientoBase` + `PcMantenimientoService` (componentes cambiados), `ImpresoraMantenimientoService` (envíos al proveedor), `TelefonoMantenimientoService`, `RouterMantenimientoService`. `MantenimientoBase::para($tipo)`.
- `app/Http/Requests/Equipos/` y `Requests/Mantenimientos/`: un FormRequest por tipo que solo indica su service. Las rutas de guardado no llevan el tipo, así que el controlador lo averigua y llama `GuardarEquipoRequest::para($tipo)` / `GuardarMantenimientoRequest::para($tipo)` (devuelve el Request ya validado).
- Controladores compartidos (`EquipoController`, `MantenimientoController`): eligen el service con `para()`.
- Ubicación: `Area` → `Sector` (cada sector pertenece a un área; el mismo nombre puede estar en dos áreas). Un equipo tiene `area_id` y `sector_id`, los dos obligatorios. `app/Services/Equipos/UbicacionService.php` busca el área o el sector sin importar mayúsculas ni tildes y lo crea si no existe (el sector, dentro de su área). Los sectores de ejemplo están en `app/Support/SectoresDeEjemplo.php`.
- `app/Services/Concerns/ValidaDatos.php`: `hoy()` y `lanzar([...])` (lanza `ValidationException` con `{ campo: mensaje }`; la clave `general` es un aviso que no pertenece a ningún campo).
- `app/Support/TiposEquipo.php` solo tiene rutas y artículos («la PC»).
- PC: `nombre` es el «Nombre de red» y `sistema_operativo` es una lista cerrada (`app/Support/SistemasOperativos.php` ↔ `SISTEMAS_OPERATIVOS` de `lib/equipo.js`: Windows 7, 10, 11 o Linux). La validación de `opciones` en `EquipoBase::errores()` rechaza lo que no esté en la lista.
- PC, componentes principales: `app/Support/ComponentesPrincipales.php` ↔ los `principal: true` de `COMPONENTES_SUGERIDOS` (`lib/equipo.js`). Siempre tienen que estar (no se pueden quitar) y sus campos son obligatorios; `PcService::erroresPropios()` y `erroresComponentes()` de `lib/tipos.js` validan lo mismo. Son el procesador (`marca` y `modelo`, «Modelo o descripción», p. ej. «Core i5-12500», con `nombre` vacío) la memoria RAM y el disco (`nombre` = tipo y `modelo` = capacidad, texto libre con `sugerencias` fijas + lo ya cargado; marca opcional). Una RAM o un disco agregado con «+ RAM»/«+ Disco» pide los mismos campos, pero se puede quitar. En `componentes`, `nombre` es el tipo (DDR4, SSD), `modelo` el modelo o la capacidad.

**Campos de cada tipo en PHP y JS:** `campos()` de cada service y `resources/js/lib/tipos/<tipo>.js` (campos, columnas de las listas, pasos del asistente y los textos/filtros del historial en `mantenimiento`). Si se cambia uno hay que cambiar el otro. `lib/tipos.js` es el índice que los junta (`TIPOS`).

**Capas del backend:**
- Controladores finos: renderizan con `Inertia::render('carpeta/Pagina', props)` o hacen `return back()`.
- Reglas de negocio en los services, en transacciones. El tóner está en `app/Services/Equipos/TonerService.php`, junto a los services de equipos (no extiende `EquipoBase` ni está en `EquipoBase::para()`).
- `app/Http/Resources`: dan forma a lo que reciben las páginas, incluidos campos calculados (p. ej. `envio_en_curso` en `MantenimientoResource`).

**Frontend (`resources/js`):**
- `pages/` una por pantalla (la ruta de Inertia coincide con la ruta del archivo), `components/ui/` piezas genéricas (`Tabla`/`Th`/`Td`/`Principal`, `Badge`, `Button`, `Modal`/`Confirmar`, `MenuFila`, `Segmented`), `components/<dominio>/` ventanas y tablas específicas.
- Mantenimiento por equipo: `components/mantenimiento/formularios/Formulario<Tipo>.jsx` (piezas comunes en `CamposComunes.jsx`; `ModalMantenimiento` elige el formulario) y `components/mantenimiento/columnas/Columnas<Tipo>.jsx` (`TablaMantenimientos` pone fecha, equipo y acciones, y pide al tipo sus columnas).
- Las listas llegan **completas** con la página; buscador, filtros y paginación se resuelven en el navegador. `hooks/useFiltros.js` guarda los filtros en la query string (`?q=&estado=&pagina=`) sin pedir nada al servidor; `paginar()` recorta.
- Los cambios se envían con `enviar(metodo, url, datos)` de `services/http.js` (envuelve `router.post/put/delete` de Inertia en una promesa que rechaza con `ErrorApi` y los errores por campo). Cada dominio tiene su wrapper en `services/` (`equiposApi`, `mantenimientosApi`, …). Tras guardar, Laravel redirige `back()` e Inertia actualiza las props solas.
- `lib/navegacion.jsx` expone `Link`/`useNavigate`/`useLocation` sobre Inertia (con la API estilo react-router que usaban las pantallas). Importar de ahí, no de `@inertiajs/react` directamente.
- Alias `@/` → `resources/js/`.

## Reglas de dominio que no se ven a simple vista

- **Servidores:** no son un quinto tipo: un servidor es un `Equipo` de `tipo` pc con `clasificacion` = `servidor` (`Equipo::CLASIFICACIONES` ↔ `CLASIFICACIONES` de `lib/equipo.js`; `esServidor()` en los dos lados). Toda PC tiene clasificación (sin indicarla, `pc`); los demás tipos, null. Es obligatoria en el alta y **no se cambia**: `PcService::limpiarPropio` conserva la guardada al editar, llegue lo que llegue. Todo lo demás (campos, componentes, mantenimiento, reparación, Depósito) es lo de la PC; solo cambian las palabras: en el front, `configDe(tipo, equipo)` (`lib/tipos.js`) devuelve la variante `servidor` de `lib/tipos/pc.js`, y `generoDe(tipo, equipo)` la usa. La sección se llama «PC y Servidores» (`titulo`); `plural` sigue siendo «PC». Los datos de ejemplo traen 3 servidores (ids 48–50, después de los routers).
- N.º de inventario e IP únicos entre **todos** los equipos de cualquier tipo; el nombre puede repetirse; el interno solo es único entre teléfonos. Una baja libera IP e interno, no el N.º de inventario.
- Estados: alta / baja (nunca se elimina un equipo en uso, se da de baja y conserva su historial) y «en reparación», que **sigue contando como de alta** (el filtro «De alta» la incluye).
- **Depósito** (`/deposito`, `DepositoController`, `pages/Deposito.jsx`): los equipos de baja de los cuatro tipos. Las listas de cada tipo reciben solo los activos (`Equipo::sinBaja()`) y `enDeposito` (cuántos de ese tipo hay guardados). El alta, la edición y las sugerencias (`pcs`) siguen recibiendo todos: el N.º de inventario de uno de baja no se libera.
- **Baja:** `EquipoBase::darDeBaja($equipo, $datos, ?User $usuario)` pide `ubicacion` (la física dentro del Depósito, texto libre) y `observaciones` (opcional); la fecha es la de hoy, llegue lo que llegue. Deja el estado actual en `equipos` (`fecha_baja`, `observacion_baja`, `ubicacion_deposito`; `motivo_baja` ya no se escribe, solo lo tienen las bajas viejas) y crea un movimiento en `equipo_movimientos` (`EquipoMovimiento`: `tipo` baja/ubicacion/alta ↔ `MOVIMIENTOS_DEPOSITO` de `lib/equipo.js`, `fecha`, `ubicacion`, `area`/`sector`, `observaciones`, `user_id` con `nullOnDelete` y `usuario` con el nombre; `created_at` es cuándo se registró; se elimina con el equipo). Los movimientos no se editan ni se pisan. Las bajas anteriores se migraron con `usuario` «Sin registrar» y sin ubicación. `EquipoResource` manda `responsable_baja` solo con `ultimaBaja` cargada, y `movimientos` (los últimos 5) y `movimientos_total` solo en la ficha.
- **Cambio de ubicación en el Depósito:** `EquipoBase::cambiarUbicacionDeposito($equipo, $datos, ?User $usuario)` (`POST /equipos/{id}/ubicacion-deposito`, `ModalUbicacionDeposito.jsx`) solo vale para equipos de baja: pide `ubicacion` distinta de la actual (comparada con `Texto::normalizar`) y `observaciones`, actualiza `ubicacion_deposito` y crea un movimiento `ubicacion`. No toca `fecha_baja` ni `observacion_baja`. Valida los mismos campos que la baja (`datosDelDeposito`).
- **Volver al inventario:** `EquipoBase::darDeAlta($equipo, $datos, ?User $usuario)` (`POST /equipos/{id}/alta`, `ModalVolverAlta.jsx`) solo vale para equipos de baja: pide `area` y `sector` (los mismos mensajes que el alta, `erroresUbicacion`; se crean si no existen), rechaza si la IP o el interno ya los usa otro, deja el equipo de alta en ese lugar, vacía las columnas de la baja y `ubicacion_deposito`, y crea un movimiento `alta` con `area` y `sector` (los nombres; sin `ubicacion` ni observaciones). La ventana lee `ubicaciones` de las props de la página: la mandan `DepositoController`, la ficha y el historial de mantenimiento.
- **Eliminar definitivamente:** `DELETE /equipos/{id}` responde 403 si el usuario no es administrador, y `EquipoBase::eliminar()` solo borra equipos de baja (si no, aviso `general`). Borra en cascada componentes, mantenimientos y movimientos, sin dejar registro. La interfaz lo ofrece solo al administrador, en el menú ⋮ del Depósito y en «Acciones» de la ficha de un equipo de baja (`ConfirmarEliminacion.jsx`); las listas y la ficha de un equipo activo no tienen «Eliminar».
- **Impresoras:** no se reparan en el hospital, se envían a un proveedor externo. Un mantenimiento de impresora es un «envío» (siempre correctivo, con `proveedor`), y al volver se cierra con `fecha_regreso` y `resultado` vía «Marcar como reparada» (`DELETE /equipos/{id}/reparacion`). Mientras está en el proveedor no se registran otros envíos y la interfaz muestra la etiqueta «En reparación» en lugar del botón de nuevo mantenimiento.
- Usuarios y roles: `users.rol` es `administrador` o `usuario` (constantes y etiquetas en `User`; el pasante queda para más adelante). Los usuarios son también los técnicos: en un mantenimiento el técnico se elige de la lista (`mantenimientos.tecnico_id`, FK a `users` con `nullOnDelete`) y la columna `tecnico` guarda su nombre, que el servidor toma del usuario y no de lo que llegue. Un mantenimiento viejo cuyo técnico no coincide con ningún usuario queda sin vincular y pide elegirlo al editarlo. La sesión comparte `rol` (la etiqueta) y `administrador` con el front.
- Fecha del mantenimiento: no se pide al registrar. `MantenimientoBase::limpiar($datos, ?$actual, ?$usuario)` pone la de hoy al registrar y conserva la guardada al editar, llegue lo que llegue, salvo que `$usuario` sea administrador: él puede corregirla (no futura; en un envío de impresora que ya volvió, no posterior a `fecha_regreso`). Si cambia, `actualizar($m, $d, $usuario)` guarda en la misma transacción un `MantenimientoCambioFecha` (`mantenimiento_cambios_fecha`: fecha anterior y nueva, `user_id` con `nullOnDelete` y `usuario` con el nombre, y la `descripcion` de antes de guardar; `created_at` es cuándo se hizo; se elimina con el mantenimiento). La hora de registro está en `created_at` del mantenimiento y no cambia nunca (`registrado` en `MantenimientoResource`, que también trae `cambios_fecha`). Para registrar un envío «de otro día» en las pruebas hay que viajar a ese día (`travelTo`, ver `enviarImpresora`).
- PC: un mantenimiento puede registrar componentes cambiados; al crearlo se actualiza la ficha de la PC y se guarda el valor anterior. Editar o eliminar el mantenimiento no toca la PC. Si se reemplaza el procesador, la RAM o el disco, `PcMantenimientoService` pide los mismos campos y mensajes que el alta (`ComponentesPrincipales`; `mantenimiento_componentes.nombre/marca/modelo`, con el mismo significado que en `componentes`) y arma `detalle` con ellos (`ComponentesPrincipales::texto`, en el orden del formulario: «Intel Core i5-12500», «SSD NVMe 1 TB Kingston»); los otros siguen con texto libre en `detalle`. Al editar, un principal con solo `detalle` (de antes de esta regla) se acepta como texto libre; al registrar, no. En el front, `opcionesComponente()` (`lib/equipo.js`) arma el desplegable de `FormularioPc.jsx` y `opcionesDeCampo()` los de marca, modelo, tipo y capacidad (opciones fijas de `COMPONENTES_SUGERIDOS` + lo cargado en otras PC, con «Otro…» que abre un texto); el servidor sigue recibiendo `nombre`/`marca`/`modelo` como texto.
- No se puede eliminar un tóner asignado a una impresora.
- Áreas y sectores se eliminan desde la tarjeta «Ubicación» del alta (`DELETE /areas/{id}` y `/sectores/{id}`). Si tienen equipos (contando los de baja), hay que mandar `destino_area` y `destino_sector`: todos sus equipos pasan ahí (se crean si no existen) y recién después se elimina, todo en una transacción. El destino no puede ser lo que se elimina. Eliminar un área elimina también sus sectores.

## Diseño de tablas

Las tablas de inventario e historial deben entrar en el ancho de la pantalla **sin scroll horizontal** y con cada fila en una sola línea; los filtros van todos en una misma línea. Para textos largos: celda `w-[N%] max-w-0` + contenido `truncate` + `title` con el texto completo (ver `Principal truncar` en `components/ui/Tabla.jsx`).
