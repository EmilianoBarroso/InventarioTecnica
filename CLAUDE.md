# CLAUDE.md

Inventario de equipos informáticos (Hospital Universitario). Aplicación **MVC + Services** en un solo repositorio: **Laravel 12 + Inertia + React 19 + Tailwind 4**, MySQL `inventario` (Laragon).

## Estilo y Respuestas (Strict)
- **Idioma:** Todo (código, comentarios, UI, errores, commits) en **español rioplatense** («Indicá», «Revisá», «Elegí»).
- **Marca UI:** Montserrat, azul `#003764`, dorado `#C7A36E`, soporte modo claro y oscuro (*Plantilla de interfaz HU* y *Manual de Marca HU*).
- **Brevedad en el chat:** Sé directo. No expliques cambios obvios, no resumas al final y no muestres archivos enteros si editás pocas líneas.
- **Exploración limpia:** Cuando necesités buscar qué archivos tocar para una tarea, delegá la exploración a un subagente o usá `Grep` con `offset`/`limit` en lugar de leer archivos completos en el hilo principal.


## Comandos y Flujo de Verificación
- `php artisan serve` (usar PHP de Laragon, no XAMPP del PATH).
- `npm run lint && npm run build` (**obligatorio** tras editar JSX si no corre `npm run dev` / `public/hot`).
- **Tests:** Corré SOLO el test de la HU (`php artisan test --filter=NombreTest` o el archivo puntual en `tests/Feature/{Equipos,Mantenimientos}/`). Nunca corras las 166 pruebas completas salvo que te lo pida explícitamente.
- **Pint:** Ejecutalo SOLO sobre archivos nuevos o modificados (`vendor/bin/pint ruta/Archivo.php`), nunca sobre todo el repo.
- **Navegador:** Probá la pantalla en el navegador una sola vez al finalizar toda la HU (no en pasos intermedios).
- `php artisan migrate` | `php artisan inventario:crear-administrador`
- **Prohibido:** No actualizar Vite 6 ni `laravel-vite-plugin` 1.x (Node 22.11). No commitear `.phpunit.result.cache`.

## Arquitectura y Reglas de Negocio
- **Modelo único `Equipo`** (`tipo`: `pc`, `impresora`, `telefono`, `red`). Rutas generadas vía `TiposEquipo::RUTAS` compartiendo `EquipoController` y `MantenimientoController`; escrituras van a `/equipos`, `/mantenimientos`, `/toner`.
- **Services por tipo:** `EquipoBase::para($tipo)` (`app/Services/Equipos/`) y `MantenimientoBase::para($tipo)` (`app/Services/Mantenimientos/`). Validaciones dinámicas vía `GuardarEquipoRequest::para($tipo)` y `GuardarMantenimientoRequest::para($tipo)`.
- **Sincronización PHP ↔ JS:** Los `campos()` de cada service deben coincidir con `resources/js/lib/tipos/<tipo>.js` (agrupados en `lib/tipos.js`).
- **Unicidad y estados:**
  - N.º de inventario e IP son únicos entre **todos** los tipos; el interno solo entre teléfonos. La baja libera IP e interno, **no** el N.º de inventario.
  - Nunca se borra un equipo en uso: pasa a estado **baja** (se ve en `/deposito`, `Equipo::sinBaja()` filtra activos). «En reparación» sigue contando como **de alta**.
  - Equipo de red (`tipo` `red`, ruta `/equipos-de-red`) y teléfono **no tienen mantenimiento** (`TiposEquipo::conMantenimiento()`, `conMantenimiento: false` en JS).
  - Equipo de red: `clasificacion` `router` | `switch` | `access_point` (no se cambia al editar). Bocas en router y switch, Wi-Fi en router, `ubicacion_fisica` obligatoria en router y access point.
  - Equipo de red: lleva historial (`equipo_movimientos`). Al editar no cambian área, sector, ubicación física ni IP (`RedService::camposFijos()`): solo con «Editar ubicación» y «Cambiar IP», así queda registrado.
  - Teléfono: interno, N.º de inventario, marca, modelo, IP, área y sector son obligatorios; no distingue analógico/IP. El nombre («Interno 2201») se arma solo.
  - Teléfono: lleva historial (`equipo_movimientos`) con intervenciones, modificaciones de datos y cambios de área, sector o interno.
  - Teléfono: área, sector e interno no cambian al editar (`TelefonoService::camposFijos()`): solo con «Cambiar asignación» (o al volver del Depósito).
  - Un sector no se queda sin teléfono: si el último cambia de sector o se da de baja, el reemplazo sale del Depósito o es uno nuevo, y los dos historiales quedan enlazados.
  - Servidor = PC (`tipo` `pc`) con `clasificacion` `servidor` (no se cambia al editar) y `ubicacion_fisica` obligatoria.
  - Tóner (`TonerService`): stock = `stock_inicial` + compras − instalaciones, y `cantidad` se **recalcula** en cada escritura (no se suma ni se resta). La compra lleva precio unitario; el stock solo baja al instalar el tóner en una impresora de alta (`toner_utilizaciones`, con fecha y contador; cerrar la anterior da el rendimiento = contador final − inicial). Eliminar una compra y anular la última instalación de una impresora (`anularInstalacion`: devuelve la unidad, reabre la anterior y restaura `toner_id`) son solo del administrador (la compra, sin dejar el stock negativo); los registros de tóner sobreviven a la impresora eliminada (`impresora` guarda el nombre); un modelo con compras o instalaciones no se elimina. El tóner está dentro de Impresoras (pestañas «Impresoras · Tóner»). Estadísticas (`EstadisticasTonerService::calcular($periodo, $fecha, $tonerId)`, `/toner/estadisticas`; el Tablero usa el mismo servicio en la pestaña Impresoras): períodos `semanal` (la fecha y los 6 días anteriores), `mensual` (de a 7 días desde el 1, cortado en hoy) y `seis_meses` (calendario, por defecto), con filtro solo por modelo. El consumo cuenta por **fecha de reemplazo** (las instaladas quedan afuera); promedio = páginas de las unidades con contador final ÷ cantidad de esas unidades; duración = días promedio de todas las reemplazadas; «Sin datos» si no se puede calcular. No muestran costo, gasto ni compra sugerida.
  - Ubicación: `Area` → `Sector` (ambos obligatorios; `UbicacionService` busca/crea ignorando mayúsculas y tildes).

  - Técnicos (`TecnicoService`, `/tecnicos`, solo administrador vía Gate `administrar` + `can:administrar`): son los `users`; se **desactivan** (`users.activo`); los Usuario y Visor también se pueden eliminar (sus mantenimientos conservan el nombre y `tecnico_id` queda en null), un administrador no se elimina. El desactivado no ingresa (`AuthController` y middleware `UsuarioActivo`) ni aparece en `sugerencias()['tecnicos']`, pero un mantenimiento viejo suyo se puede editar. Nadie se desactiva ni se quita el rol de administrador a sí mismo; siempre queda un administrador activo. Desactivar o restablecer la contraseña cierra sus sesiones (`cerrarSesiones`). Cambiar el nombre lo actualiza en `mantenimientos.tecnico`. `PUT /mi-contrasena` es para todos.
