# Inventario Técnica

Sistema del Hospital Universitario para inventariar equipos informáticos.

Es **un solo sistema**: Laravel 12 (PHP 8.3 o más) con Inertia y React 19 + Tailwind 4. Laravel entrega las pantallas y guarda los datos en MySQL (base `inventario`, en Laragon). No hay un front aparte ni una API aparte.

La interfaz sigue la *Plantilla de interfaz HU* y el *Manual de Marca HU* (Montserrat, azul `#003764`, dorado `#C7A36E`, modo claro y oscuro). Los logos y el favicon vienen de <https://github.com/developershu/proyectimages>.

## Qué tiene

El menú lateral tiene **Tablero, PC y Servidores, Impresoras, Tóner, Equipos de red, Teléfonos y Depósito**. El alta de cada uno se hace desde adentro de su apartado, con el botón «+ Nueva…» arriba a la derecha.

- **Servidores (en «PC y Servidores»):** un servidor se registra, consulta, edita, repara, da de baja y mantiene igual que una PC, con los mismos datos y componentes. En el alta se elige la **clasificación** «PC · Servidor», que **después de guardar no se puede cambiar** (el resumen lo avisa antes): si quedó mal, hay que darlo de baja, que el administrador lo elimine y volver a cargarlo. La lista tiene el filtro «Todos · PC · Servidores» (`?clasificacion=servidor`, y con él el botón de alta dice «Nuevo servidor»); los servidores llevan la etiqueta «Servidor» en la lista, el historial y el tablero, que además tiene la tarjeta «Servidores». Los servidores tienen además la **ubicación física** (obligatoria, texto libre de hasta 120 caracteres): dónde está instalado dentro del hospital. Se carga en el alta y la edición, se ve en el resumen y la ficha, con el filtro «Servidores» aparece en la lista debajo de «Área › Sector» y se vuelve a pedir (precargada) al volver del Depósito.
- **PC:** alta en 3 pasos: datos y ubicación (nombre de red, N.º de inventario, IP, sistema operativo, área y sector), componentes y resumen. El paso de componentes tiene arriba los **componentes principales**, que no se pueden quitar: el procesador, con Marca y Modelo o descripción («Core i5-12500»); la memoria RAM, con Tipo de memoria («DDR4») y Capacidad («8 GB»), y el disco, con Tipo de disco («SSD») y Capacidad («480 GB»). Todos son obligatorios (la marca de la RAM y la del disco son opcionales). El tipo y la capacidad se escriben, con sugerencias: las habituales (DDR3, DDR4, DDR5; HDD, SSD, SSD NVMe; capacidades comunes) y lo ya cargado en otras PC. Abajo, en «Otros componentes», van los que se agregan con «+ RAM», «+ Disco» y «Otro componente»: una RAM o un disco agregado pide lo mismo que el principal; de los otros, solo la marca es obligatoria. Tiene ficha, edición y **mantenimiento**.
- **Impresoras, Teléfonos y Equipos de red:** alta en 2 pasos (datos y ubicación, y resumen). La impresora puede tener un tóner asignado; el teléfono es analógico o IP, y solo el IP pide dirección.
- **Mantenimiento (PC, impresoras y teléfonos):** cada lista tiene el botón «Historial de mantenimiento» arriba y un botón «Mantenimiento» en cada fila, que abre la ventana con ese equipo ya elegido. El historial de cada tipo está en `/pc/mantenimientos`, `/impresoras/mantenimientos` y `/telefonos/mantenimientos`: tiene buscador con sugerencias, los desplegables «Tipo» (Correctivo/Preventivo) y «Estado» (De alta/De baja; las PC de baja muestran una etiqueta roja «De baja» en vez del botón) y «Nuevo mantenimiento» en cada fila (para cuando el equipo vuelve a entrar). La ficha de cada equipo muestra su propio historial.
- **Equipos de red (routers, switches y access points):** no tienen mantenimiento: ni botones, ni historial, ni tarjeta en la ficha. Cada fila de su lista tiene ver, editar y el menú ⋮.
- **Componentes cambiados (solo PC):** la ventana de mantenimiento tiene una sección opcional «Componentes cambiados». Cada fila lleva el componente (un desplegable con «Componentes principales»: procesador, memoria RAM y disco, y «Otros componentes»: fuente, placa madre, placa de video, cooler, lectora, placa de red, los demás que ya tiene esa PC y «Otro componente…», que pide escribir cuál es), debajo «Reemplazado» o «Reparado» y, si se reemplazó, «Por cuál se reemplazó». Para el procesador, la RAM y el disco se cargan los mismos campos que en el alta de la PC (con los mismos mensajes), así la ficha queda completa, pero cada uno es un desplegable (marca y modelo del procesador; tipo, capacidad y marca de la RAM y del disco) con las opciones habituales más lo que ya tienen cargado las otras PC; los modelos del procesador son los de la marca elegida, y «Otro…» al final de cada lista abre un campo de texto para escribir lo que no esté; para los otros es un texto libre con sugerencias de lo ya escrito antes y de otras PC. Al registrar, lo reemplazado se actualiza en la ficha de la PC y el historial lo lee en una línea, armada con los campos, y guarda qué había antes («Disco: reemplazado por SSD NVMe 1 TB Kingston (antes: SSD 480 GB)»). Un mantenimiento registrado con texto libre antes de este cambio se edita igual, sin pedir los campos. Editar o eliminar un mantenimiento no modifica la PC. El buscador del historial también busca por componente.
- **Alta y baja (todos los tipos):** un equipo que deja de usarse se **da de baja** en vez de eliminarlo: desde el menú ⋮ de la lista o desde «Acciones» en la ficha, indicando la **ubicación física** dentro del Depósito (obligatoria, texto libre) y observaciones (opcionales); la fecha es la de hoy y queda a nombre de quien tiene la sesión. Conserva sus datos y su historial de mantenimiento, pero no se le pueden registrar mantenimientos hasta volver a darlo de alta. Al darlo de baja sale de la lista de su tipo y pasa al **Depósito**; el tablero cuenta solo los de alta (y avisa cuántos hay en el Depósito). La IP y el interno de un equipo de baja quedan libres para otro; el N.º de inventario no. Si al volver a darlo de alta su IP (o su interno) ya la usa otro equipo, hay que editarla antes.
- **Depósito:** sección del menú (`/deposito`) con los equipos de baja de los cuatro tipos, la baja más reciente primero: equipo (con enlace a su ficha), ubicación dentro del Depósito, observaciones, fecha de baja, responsable (quién lo dio de baja), el botón «Dar de alta» (ver «Volver al inventario»), y el menú ⋮ con «Cambiar ubicación», «Ver ficha» y, para el administrador, «Eliminar definitivamente». Tiene buscador con sugerencias (busca también por ubicación y observaciones) y el filtro «Todos · PC · Impresoras · Teléfonos · Equipos de red» (`?tipo=pc`). Cada lista muestra arriba «N en el Depósito» cuando hay equipos de ese tipo guardados, y la ficha de uno de ellos lo avisa (desde cuándo, ubicación, quién lo dio de baja y observaciones) y vuelve al Depósito.
- **Cambiar la ubicación dentro del Depósito:** desde el menú ⋮ del Depósito o desde la ficha del equipo (la alerta o «Acciones»). La ventana muestra la ubicación actual y pide la nueva (obligatoria y distinta; no cuentan las mayúsculas ni las tildes) y observaciones opcionales; la fecha es la de hoy y queda a nombre de quien tiene la sesión. Cada cambio es un movimiento nuevo y los anteriores no se pisan.
- **Volver al inventario:** «Dar de alta» en el Depósito, «Volver a dar de alta» en la ficha o «Dar de alta» en el menú ⋮ del historial de mantenimiento. La ventana pide el área y el sector donde queda (vienen elegidos los que tenía; se puede agregar uno nuevo) y el equipo vuelve a la lista de su tipo. La vuelta queda como un movimiento con ese destino («Volvió a Laboratorio › Química»), la fecha de hoy y quien tiene la sesión.
- **Movimientos en el Depósito:** cada baja, cada cambio de ubicación y cada vuelta quedan guardados como un movimiento (fecha, ubicación, usuario y observaciones). La ficha muestra los últimos cinco, del más reciente al más viejo, y avisa cuántos hay en total. Las bajas anteriores a este registro conservan su motivo y figuran «Sin indicar» (ubicación) y «Sin registrar» (usuario).
- **Eliminar definitivamente (solo el administrador):** solo equipos del Depósito, desde el menú ⋮ de su fila o desde «Acciones» en su ficha, con confirmación. Borra el equipo con sus componentes, su historial de mantenimiento y sus movimientos: no queda ningún registro y no se puede deshacer. Un equipo en uso no se puede eliminar: primero hay que darlo de baja. El servidor controla las dos cosas.
- **En reparación (solo PC):** desde el menú ⋮ de la lista o «Acciones» en la ficha, «Enviar a reparación» pide desde cuándo y qué le pasa (lista de sugerencias o texto libre). La PC sigue de alta —se le pueden registrar mantenimientos—, pero figura «En reparación» hasta «Marcar como reparada». La lista de PC tiene el filtro «De alta · En reparación» (`?estado=reparacion`; «De alta» incluye las en reparación) y, con ese filtro, la columna muestra qué le pasa y desde cuándo. El tablero tiene la tarjeta «En reparación» en la pestaña PC, con el enlace a esa lista. Una PC en reparación también se puede dar de baja.
- **Fecha del mantenimiento:** no se escribe: la pone el sistema con el día en que se registra (en las impresoras, la fecha de envío al proveedor), y la hora de registro queda en `created_at`. La ventana de mantenimiento no tiene campo de fecha: muestra un aviso, y al editar cuenta cuándo se registró y la fecha que quedó. El servidor ignora la fecha que llegue y, al editar, conserva la guardada. **Solo un administrador puede corregirla, al editar** (máximo hoy; en un envío de impresora que ya volvió, no después del regreso): ve el campo «Fecha», y cada cambio queda auditado (fecha de antes y de ahora, quién y cuándo, y la descripción tal como estaba). La ventana de edición lista los «Cambios de fecha» (también la ve el usuario común) y el historial marca la fecha cambiada con un ícono («antes era …»). La hora de registro (`created_at`) no cambia nunca.
- **Filtro por fechas en el historial:** los tres historiales de mantenimiento tienen los campos «Desde» y «Hasta» (se puede completar uno solo; ambos incluyen el día elegido), que se combinan con el buscador y con los desplegables Tipo y Estado. Las fechas quedan en la dirección (`?desde=…&hasta=…`) y, si «Hasta» queda antes que «Desde», se avisa.
- **Sugerencias al escribir:** los buscadores de las listas y del historial muestran, mientras se escribe, los equipos que ya están cargados (con teclado: flechas, Enter y Esc). El selector de PC de la ventana de mantenimiento funciona igual.
- **Nombre con sugerencias en el alta:** al escribir el nombre de una PC, impresora o equipo de red nuevo se ofrecen los nombres ya cargados de ese tipo (sin repetidos), para escribir más rápido y mantener el mismo estilo. El nombre sigue pudiendo repetirse.
- **Listas con lo ya cargado:** al escribir la marca y el modelo de un componente se ofrece lo que ya usan otras PC (el modelo se limita a la marca escrita; lo más usado va primero). En la ventana de mantenimiento, «Técnico» es un desplegable con los usuarios del sistema (viene elegido quien tiene la sesión; no se escribe un nombre) y «Qué se hizo» muestra como botones las frases usadas antes.
- **Anti-duplicados en el alta (todos los tipos):** si el N.º de inventario (en teléfonos, también el N.º de interno) es igual o se parece a un equipo ya cargado del mismo tipo, aparece un aviso con «Ver…» y «Registrar mantenimiento». El idéntico no deja avanzar; si solo se parece («INV-0012» y «12»), en el resumen hay que confirmar «Sí, es otro/a…» para guardar. El nombre no se compara: puede repetirse.
- **Sistema operativo (PC):** se elige de una lista cerrada (Windows 7, Windows 10, Windows 11 o Linux), sin texto libre. Las listas, la ficha y el tablero lo muestran con un color según su soporte: Windows 11 en verde, Windows 10 en amarillo (ya sin soporte), Windows 7 en rojo y Linux en azul. Las PC cargadas antes con «Versión de Windows» se convirtieron solas («Windows 11 Pro» → «Windows 11»).
- **Tóner:** stock con mínimo, entradas y salidas. Avisa cuando queda por debajo del mínimo, también en el tablero.
- **Área:** se elige de una lista. Para agregar una nueva hay un botón aparte con ventana de confirmación, que avisa si el nombre ya existe o se parece a uno existente («Guardía» ≈ «Guardia»).
- **Sector:** obligatorio. Cada área tiene sus propios sectores («Guardia» → «Triage», «Box 1»…), así que se elige después del área, que es la que muestra sus sectores; si se cambia el área, el sector se vacía. Agregar uno nuevo funciona igual que con el área, pero compara solo con los sectores de esa área.
- **Eliminar un área o un sector:** desde el mismo formulario, con «Eliminar» al lado de cada «Agregar». Si tiene equipos (también los de baja), antes se elige a qué área y sector pasan todos; después se elimina. Al eliminar un área también se eliminan sus sectores.
- **Tablero:** las tarjetas de arriba (PC, Impresoras, Teléfonos, Equipos de red) funcionan como pestañas: al tocar una, el tablero muestra el detalle de ese tipo sin salir de la pantalla (`?tipo=impresora` en la dirección). Cada tipo tiene sus tarjetas de resumen (PC: servidores, en reparación y en el Depósito; impresoras: tóner asignado y bajo; teléfonos: IP y analógicos; equipos de red: por marca), «Últimos…», «… por área» y «… cargados en el año» (gráfico o tabla). Además, el aviso de tóner bajo el mínimo.

Reglas: el N.º de inventario y la IP no se repiten entre ningún equipo, sea del tipo que sea; el nombre sí puede repetirse (solo el interno no se repite entre teléfonos). No se puede eliminar un tóner que usa una impresora.

## Cómo levantarlo

Necesita Laragon con **MySQL** iniciado y la base `inventario` creada.

```bash
php artisan serve        # http://127.0.0.1:8000
```

Usá el PHP de Laragon (8.3 o 8.5), no el de XAMPP del PATH. En el `.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=inventario`, usuario `root` sin contraseña (el de Laragon).

La primera vez, o para empezar de cero:

```bash
composer install
npm install
php artisan migrate
php artisan db:seed      # usuarios de prueba y datos de ejemplo
npm run build            # arma la interfaz (public/build)
```

Usuarios de prueba, con contraseña `inventario` (se muestran en el ingreso solo en entorno local): `soporte@hospital.uncu.edu.ar` (administrador), `jorge.pereyra@hospital.uncu.edu.ar` e `ignacio.bustos@hospital.uncu.edu.ar` (usuarios). Los usuarios son también los técnicos que se eligen al registrar un mantenimiento.

Los datos de ejemplo son ficticios. «Restablecer datos de ejemplo» (pie del menú, solo en entorno local) borra lo cargado y los vuelve a poner.

Mientras se desarrolla la interfaz: `npm run dev` (Vite) en otra terminal, junto con `php artisan serve`. Con `npm run build` queda lista y no hace falta Vite.

Otros comandos: `php artisan test` (pruebas), `vendor/bin/pint` (estilo del código PHP).

> Vite 6 y `laravel-vite-plugin` 1.x a propósito: Vite 7 pide Node 22.12 o más y acá hay 22.11.

## Cómo está armado (MVC)

- **Modelos** (`app/Models`): `Equipo` (PC, impresoras, teléfonos y equipos de red, con campo `tipo`), `EquipoMovimiento`, `Componente`, `Area`, `Toner`, `Mantenimiento`, `MantenimientoComponente` y `User`.
- **Controladores** (`app/Http/Controllers`): finos; reciben el pedido y devuelven la página o redirigen. `EquipoController`, `MantenimientoController`, `TonerController`, `TableroController`, `DepositoController`, `AuthController` y `DatosDeEjemploController`.
- **Validación** (`app/Http/Requests`): un Request por equipo en `Equipos/` (`GuardarPcRequest`, `GuardarImpresoraRequest`…) y en `Mantenimientos/` (`GuardarMantenimientoPcRequest`…), más `GuardarTonerRequest` e `IngresarRequest`. Los errores llegan a las pantallas como `{ campo: mensaje }`.
- **Reglas de negocio** (`app/Services`), **un archivo por equipo** para que, si algo falla, el error diga de cuál es:
  - `Equipos/`: `EquipoBase` (lo común: N.º de inventario e IP únicos, área, baja y alta) y `PcService`, `ImpresoraService`, `TelefonoService`, `RedService` (los campos y lo propio de cada uno).
  - `Mantenimientos/`: `MantenimientoBase` y `PcMantenimientoService` (componentes cambiados), `ImpresoraMantenimientoService` (envíos al proveedor), `TelefonoMantenimientoService` (los equipos de red no tienen mantenimiento).
  - `Equipos/TonerService` (stock de tóner, junto a los equipos).
- **Vista** (`resources/js`): páginas React que Inertia pinta con los datos que manda cada controlador. `pages/` (una por pantalla), `components/`, `layouts/`, `hooks/` y `lib/tipos/` (la configuración de cada equipo en su archivo: campos, columnas, pasos del asistente y textos del historial). El mantenimiento tiene un formulario y unas columnas por equipo (`components/mantenimiento/formularios/` y `columnas/`). Los campos de `lib/tipos/<tipo>.js` y los de su service en PHP tienen que coincidir.
- **Rutas**: `routes/web.php`. PC, impresoras, teléfonos y equipos de red comparten controladores; el tipo sale de la dirección (`/pc`, `/impresoras`, `/telefonos`, `/equipos-de-red`; `/routers` redirige a esta última).
- **Datos**: migraciones en `database/migrations`; datos de ejemplo en `database/seeders` (`DatosDeEjemploSeeder`).

Las listas llegan completas con la página y el buscador, los filtros y la paginación se resuelven en el navegador (el hospital maneja cientos de equipos, no millones); los filtros quedan en la dirección. Los cambios (alta, baja, mantenimiento…) se envían a Laravel con Inertia y la pantalla se actualiza sola.

## Pendiente

- Ilustraciones de Storyset (estilo «Pana», celeste) para los estados vacíos: `Vacio` ya acepta la prop `ilustracion`.
- Los celulares no están contemplados: «Teléfonos» son solo fijos con número de interno.
