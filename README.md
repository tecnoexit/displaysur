# Displaysur

Sistema de gestión para **Displaysur — Alquiler de equipos para eventos**: stock de televisores, pantallas, equipos de traducción, micrófonos, cables y afines; pedidos por fechas, salidas, devoluciones, traslados directos y plano táctil del evento.

## Stack

- Laravel 13 (PHP 8.3+), MySQL 8
- Blade + Livewire 4 + Alpine.js (incluido por Livewire) + Tailwind CSS 4
- `spatie/laravel-permission` (roles y permisos)
- `barryvdh/laravel-dompdf` (PDF)
- Konva.js (plano del evento, Etapa 5)

## Estado por etapas

| Etapa | Alcance | Estado |
| --- | --- | --- |
| 1 | Base y roles: login, usuarios, permisos, diseño base | Completada |
| 2 | Depósito: categorías, productos, stock y movimientos | Completada |
| 3 | Pedidos: reservas por fechas, estados y hoja de armado | Completada |
| 4 | Devoluciones: parciales, traslados directos e incidencias | Completada |
| 5 | Plano del evento: editor táctil, JSON, exportación PNG e impresión | Completada |

**Modelo de stock:** `C = T − Q − F` (total menos en reparación y fuera de servicio). Sobre ese físico se descuentan los compromisos de pedidos (`A`: pendientes de devolución en evento más unidades trasladadas) y el pico de demanda de reservas activas (`P`), de modo que `Disponible para un intervalo = max(0, C − A − P)` y `R = min(P, C − A)`, manteniendo la invariante `T = Q + F + A + R + D`.

El intervalo de un pedido es semiabierto `[fecha_salida, fecha_devolucion)`: las unidades se liberan el mismo día de la devolución. Los borradores y cancelados no comprometen stock; la confirmación revalida la disponibilidad bloqueando las filas de los productos afectados en orden ascendente por ID (`lockForUpdate`) dentro de una transacción, al igual que la creación, la edición, las devoluciones y los traslados. El stock cambia desde «Ajustar stock» (con motivo obligatorio), al dar de alta un producto y al registrar devoluciones con equipos dañados o faltantes o al resolver esas incidencias; cada cambio queda en `movimientos` (`Alta`, `Ajuste`, `Incidencia`, `Resolución`).

**Devoluciones, traslados e incidencias:** cada ítem de pedido lleva contadores `cantidad_devuelta`, `cantidad_transferida`, `cantidad_danada`, `cantidad_faltante` y `cantidad_trasladada`. Pendiente de devolución = `cantidad − devuelta − transferida − dañada − faltante`; lo que un pedido necesita desde el depósito = `cantidad − cantidad_trasladada`. Devolver en buen estado no mueve stock; lo dañado pasa a `en_reparacion` y lo faltante se descuenta de `stock_total`, ambos con una incidencia pendiente y un movimiento `Incidencia`. Resolver una incidencia como reingreso o baja ajusta el stock según corresponda (movimiento `Resolución` solo si hay cambio). Un traslado directo mueve unidades de un pedido `en_evento` a otro `confirmado` o `preparado` sin tocar stock ni pasar por el depósito; si la salida del destino coincide con la devolución del origen se pide confirmación explícita. El pedido se cierra automáticamente cuando no quedan unidades pendientes de devolución, aunque queden incidencias sin resolver.

**Plano del evento:** cada pedido puede tener un plano guardado en `planes_evento` (`pedido_id` único con borrado en cascada, `contenido` JSON y `user_id` del último editor). El contenido se valida y normaliza en `PlanoService` (versión 1, escenario de 800–4000 × 500–3000 px, hasta 300 elementos con posición, tamaño, rotación, color y notas) y se guarda en una transacción con bloqueo del pedido. El editor táctil (Konva.js) permite arrastrar, redimensionar y rotar con imán a grilla y guías de alineación, agregar los diez tipos de elemento, duplicar, ordenar capas, deshacer/rehacer, hacer zoom y desplazar la vista, y guarda con `Ctrl+S` o el botón **Guardar plano**. La exportación PNG (3200 × 2312 px) y la impresión se generan en el navegador con cabecera y pie de Displaysur. El Administrador crea y edita planos; Depósito solo consulta, exporta e imprime.

Fuera de alcance: precios, presupuestos y facturación.

## Roles

- **Administrador**: acceso total (usuarios, pedidos, planos, inventario, devoluciones e incidencias).
- **Depósito**: inventario, stock, salidas, despacho, devoluciones y traslados; consulta e impresión de pedidos y planos. No administra usuarios, no crea/edita pedidos, no edita planos y no resuelve incidencias.

## Puesta en marcha (local)

Requisitos: PHP 8.3+, Composer, Node 20+, MySQL 8 o MariaDB 10.4+.

```bash
composer install
npm install
copy .env.example .env        # PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

Crear las bases de datos (la de test es la que usa `phpunit.xml`):

```sql
CREATE DATABASE displaysur CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE displaysur_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Ajustar credenciales en `.env` si hace falta y luego:

```bash
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Abrir <http://localhost:8000>. Los assets ya compilados quedan en `public/build`; si se modifican estilos o JS, hay que volver a correr `npm run build` (o `npm run dev` en desarrollo).

## Usuarios demo

| Rol | Nombre | Correo | Contraseña |
| --- | --- | --- | --- |
| Administrador | Camila Fernández | `admin@displaysur.com.ar` | `Displaysur2026!` |
| Depósito | Martín Gómez | `deposito@displaysur.com.ar` | `Displaysur2026!` |

Los seeders son idempotentes: se pueden volver a ejecutar con `php artisan db:seed`.

## Pruebas

Las pruebas corren contra MySQL (`displaysur_test`, configurado en `phpunit.xml`) para poder usar bloqueos reales en las etapas de stock y traslados. Con la base creada y MySQL/MariaDB activo:

```bash
php artisan test
```

La suite cubre:

**Etapa 1**

- Autenticación: login, logout, validaciones, bloqueo por intentos repetidos y redirecciones por sesión.
- Roles y permisos: asignación de permisos a Administrador y Depósito, y restricciones del rol Depósito.
- Gestión de usuarios (Livewire): alta, edición, baja, búsqueda, filtro por rol, validaciones, protección del último Administrador y prohibición de autodemoción/autoeliminación.
- Panel de inicio: contenido según rol y fecha en español con zona horaria argentina.

**Etapa 2**

- `StockService`: cálculo de disponible (`T − Q − F` en esta etapa, `A = 0` y `R = 0`), invariante `T = Q + F + A + R + D`, alta inicial, ajuste transaccional con `lockForUpdate` y rechazo de valores negativos, total menor que no disponibles, motivo vacío o ajustes sin cambios.
- Gestión de categorías (Livewire): alta, edición, baja, búsqueda, validaciones y bloqueo de borrado cuando tiene productos.
- Gestión de productos (Livewire): alta con movimiento `Alta`, edición sin modificar stock, ajuste de stock con movimiento `Ajuste`, búsqueda, filtro por categoría, paginación y protección de borrado con movimientos.
- Historial de movimientos (Livewire): filtros por texto, tipo y rango de fechas, paginación y visualización de cambios anteriores → nuevos.
- Permisos del rol Depósito, seeder demo idempotente y resumen de inventario del panel de inicio.

**Etapa 3**

- `DisponibilidadService`: cálculo por intervalo semiabierto, pico de demanda con barrido de fechas, exclusión de un pedido al editar, apartado de pendientes y trasladadas, e integración con el resumen de `StockService`.
- `PedidoService`: alta, edición, confirmación, cancelación, preparación y despacho; códigos `PED-AAAA-NNNN`, validaciones en español, revalidación con bloqueo ordenado y rechazo de sobreasignación.
- Gestión de pedidos (Livewire): listado con búsqueda, filtros por estado y rango de fechas, paginación, estadísticas, alta/edición con ítems dinámicos y disponibilidad en vivo, detalle, confirmación/cancelación, preparación y despacho.
- Permisos por rol: Administrador crea, edita, confirma y cancela; Depósito prepara, despacha, consulta e imprime; ambos ven la hoja de armado.
- Hoja de armado imprimible (`/pedidos/{pedido}/hoja-de-armado`) y seeder de 4 pedidos demo en distintos estados.

**Etapa 4**

- `DevolucionService`: devoluciones parciales y totales con cierre automático del pedido, registro de dañados y faltantes (stock, movimiento `Incidencia` e incidencia pendiente), validación de cantidades y de stock resultante, y bloqueo ordenado con `lockForUpdate`.
- Resolución de incidencias: dañado con reingreso (sale de reparación) o baja (sale de reparación y del total), faltante con reingreso (vuelve al total) o baja (sin cambio); validación de unidades en reparación y movimiento `Resolución` solo cuando hay cambio de stock.
- Traslados directos: origen `en_evento`, destino `confirmado`/`preparado` y distinto, equipo presente en ambos, límite por pendiente del origen y necesidad del destino, confirmación explícita cuando es el mismo día, cierre automático del origen y disponibilidad sin doble descuento (`DisponibilidadService`).
- Bloqueo de cancelación y de quitar o reducir equipos recibidos por traslado directo en `PedidoService`.
- Gestión de devoluciones (Livewire): pestañas Devoluciones e Incidencias, búsqueda, filtros por estado/tipo, paginación, estadísticas, modales de devolución parcial, traslado directo con aviso de mismo día, detalle con contadores/traslados/incidencias y resolución solo para Administrador.
- Permisos: ambos roles registran devoluciones y traslados y consultan incidencias; solo el Administrador resuelve incidencias. Seeder demo con devolución parcial, traslado mismo día, incidencia pendiente y resuelta sobre los pedidos demo.

**Etapa 5**

- `PlanoService`: contenido inicial, validación y normalización del JSON del plano (versión, escenario, elementos, tipos, colores, límites y descarte de claves desconocidas), guardado transaccional con `lockForUpdate` y borrado en cascada.
- Editor de planos (Livewire + Konva.js): plano nuevo o existente, guardar con validación y mensajes en español, rechazo de texto vacío, JSON inválido o demasiado grande, estado «Solo lectura» para Depósito y estado vacío cuando el pedido aún no tiene plano.
- Gestión de planos (Livewire): listado por pedido con búsqueda, filtro con/sin plano, paginación, estadísticas y acciones según rol; enlaces «Plano» desde pedidos y resumen en el panel de inicio.
- Permisos: Administrador crea y edita planos; Depósito consulta, exporta e imprime sin poder guardar; usuarios sin rol quedan fuera.
- Seeder demo con un plano de 22 elementos para el pedido confirmado y tests de exportación/impresión cubiertos por la verificación manual en navegador.

## Estructura útil

- `app/Enums/Rol.php`: roles del sistema y etiquetas en español.
- `database/seeders/RolesYPermisosSeeder.php`: catálogo de permisos granulares y asignación por rol.
- `database/seeders/UsuariosDemoSeeder.php`: usuarios de ejemplo.
- `app/Policies/UserPolicy.php`: autorización de usuarios (el Administrador pasa por `Gate::before`).
- `app/Http/Controllers/Auth/LoginController.php`: ingreso y salida.
- `app/Http/Controllers/DashboardController.php` y `resources/views/dashboard.blade.php`: panel de inicio.
- `app/Livewire/GestionUsuarios.php` y `resources/views/livewire/gestion-usuarios.blade.php`: administración de usuarios.
- `resources/views/layouts/app.blade.php`: layout con menú lateral adaptable a PC y tablet.
- `app/Services/StockService.php`: cálculo de disponibilidad y ajustes atómicos de stock (base de pedidos y devoluciones).
- `app/Models/Categoria.php`, `app/Models/Producto.php`, `app/Models/Movimiento.php` y `app/Enums/TipoMovimiento.php`: modelo de inventario.
- `app/Policies/CategoriaPolicy.php`, `ProductoPolicy.php`, `MovimientoPolicy.php`: autorización del depósito.
- `app/Livewire/GestionCategorias.php`, `GestionProductos.php`, `HistorialMovimientos.php`: pantallas de inventario.
- `database/seeders/InventarioDemoSeeder.php`: 6 categorías, 14 productos y sus altas iniciales.
- `app/Enums/EstadoPedido.php`, `app/Models/Pedido.php`, `app/Models/PedidoItem.php` y `app/Policies/PedidoPolicy.php`: estados, modelos y autorización de pedidos.
- `app/Services/DisponibilidadService.php` y `app/Services/PedidoService.php`: disponibilidad por intervalo y operaciones transaccionales de pedidos.
- `app/Livewire/GestionPedidos.php`, `resources/views/livewire/gestion-pedidos.blade.php` y `resources/views/pedidos/hoja-de-armado.blade.php`: pantalla de pedidos e impresión.
- `database/seeders/PedidosDemoSeeder.php`: 4 pedidos de ejemplo (borrador, confirmado, preparado y en evento).
- `app/Enums/TipoIncidencia.php`, `EstadoIncidencia.php`, `TipoMovimiento.php` y `app/Models/Incidencia.php`, `TrasladoDirecto.php`: incidencias, traslados directos y tipos de movimiento de stock.
- `app/Services/DevolucionService.php` y `app/Policies/IncidenciaPolicy.php`: devoluciones, traslados directos, resolución de incidencias y su autorización.
- `app/Livewire/GestionDevoluciones.php`, `resources/views/livewire/gestion-devoluciones.blade.php` y `resources/views/devoluciones/index.blade.php`: pantalla de devoluciones e incidencias.
- `database/seeders/DevolucionesDemoSeeder.php`: devolución parcial, traslado directo del mismo día e incidencias de ejemplo.
- `app/Models/PlanoEvento.php`, `app/Policies/PlanoEventoPolicy.php` y `app/Services/PlanoService.php`: plano por pedido, autorización y validación/guardado del JSON.
- `app/Livewire/EditorPlano.php`, `app/Livewire/GestionPlanos.php` y `resources/views/livewire/editor-plano.blade.php`, `gestion-planos.blade.php`: editor táctil y listado de planos.
- `resources/js/editor-plano.js`: motor del editor con Konva.js (dibujo, arrastre, transformación, zoom, historial, exportación PNG e impresión).
- `database/migrations/2026_12_27_180000_create_planes_evento_table.php` y `database/seeders/PlanosDemoSeeder.php`: tabla y plano demo.
- `lang/es/*` y `lang/es.json`: traducciones al español.

## Convenciones

- Zona horaria `America/Argentina/Buenos_Aires`, idioma `es`, fechas visibles en formato `d/m/Y`.
- Permisos granulares en español (`usuarios.ver`, `pedidos.crear`, `traslados.registrar`, etc.).
- Todos los cambios de datos sensibles se validan en el servidor; la UI en español usa voseo.
