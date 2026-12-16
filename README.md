# Plataforma web de servicios musicales

Aplicación web para una empresa costarricense que vende y alquila instrumentos musicales, ofrece asesorías y confecciona uniformes. Centraliza **cotizaciones, alquileres, asesorías y pedidos de uniformes** con tres roles (Cliente, Empleado y Administrador) y un historial de estados por solicitud.

Proyecto de Ingeniería del Software II (BISOF 10). Los requerimientos (RF-xx / RNF-xx) están en el informe técnico de la carpeta `Documentacion`.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Servidor web | Apache (XAMPP) |
| Lenguaje | PHP 8.2 |
| Base de datos | MySQL 8.0 (acceso con PDO y consultas preparadas) |
| Interfaz | HTML5 |

## Requisitos previos

- XAMPP con **Apache** y **PHP 8.1 o superior** (extensión `pdo_mysql` activa, viene por defecto).
- **MySQL 8.0** instalado y en ejecución (servicio de Windows `MySQL80`) y, para ejecutar los scripts, MySQL Workbench o el cliente `mysql`.
- Un navegador actual (Chrome, Edge o Firefox).

> Si usas el MySQL de XAMPP en lugar de un MySQL independiente, inícialo desde el panel de XAMPP. Dos servidores MySQL no pueden usar el puerto 3306 a la vez.

## Instalación

### 1. Colocar el proyecto en Apache

El código usa rutas que empiezan con `/servicios-musicales/`, así que la carpeta del proyecto debe verse en `htdocs` con ese nombre:

```powershell
# Opción A: enlace a la carpeta del proyecto (los cambios se ven al instante)
New-Item -ItemType Junction -Path "C:\xampp\htdocs\servicios-musicales" -Target "RUTA\A\Proyecto Programado"
```

O bien copia la carpeta completa a `C:\xampp\htdocs\servicios-musicales`.

### 2. Crear la base de datos

Desde MySQL Workbench: abre cada archivo con **File → Open SQL Script** y ejecútalo con el rayo amarillo, **en este orden**:

1. `database/schema.sql` – crea la base `servicios_musicales` y las tablas.
2. `database/seed.sql` – carga roles, categorías, instrumentos y usuarios de prueba.

Desde terminal (te pedirá la contraseña de MySQL):

```powershell
mysql -u root -p -e "source database/schema.sql"
mysql -u root -p -e "source database/seed.sql"
```

Ambos scripts se pueden volver a ejecutar sin duplicar datos ni borrar nada.

> **Si tu base se creó con una versión anterior de `schema.sql`**, ejecuta además `database/migracion_02_asesorias.sql` (una sola vez, con la tabla `asesorias` vacía). Una base nueva ya lo incluye.

### 3. Configurar la conexión

Copia `config.example.php` como `config.php` y escribe la contraseña de tu MySQL:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'servicios_musicales');
define('DB_USER', 'root');
define('DB_PASS', 'tu_contraseña');
```

`config.php` está en `.gitignore`: **nunca lo subas al repositorio**.

### 4. Iniciar y abrir

Inicia **Apache** desde el panel de XAMPP y entra a:

**http://localhost/servicios-musicales/login.php**

## Usuarios de prueba

Solo para uso local. Los crea `database/seed.sql`. **Las contraseñas no se publican en el repositorio**: el equipo las entrega por privado.

| Rol | Correo |
|---|---|
| Administrador | `admin@prueba.local` |
| Empleado de Ventas/Atención | `ventas@prueba.local` |
| Empleado de Producción | `produccion@prueba.local` |
| Cliente | `cliente@prueba.local` |

También se puede crear un cliente nuevo en `http://localhost/servicios-musicales/registro.php`.

## Funcionalidades implementadas

### Cliente
- Registro e inicio de sesión (RF-01, RF-02, RF-03).
- Solicitud de cotización con varios ítems; recibe un número de seguimiento (RF-09, RF-10).
- Ver el detalle de sus cotizaciones y aceptarlas o rechazarlas si están vigentes (RF-15, RF-16).
- Catálogo de instrumentos con filtro por categoría y disponibilidad (RF-21, RF-22).
- Solicitud de alquiler con validación de existencias y costo estimado (RF-24, RF-25, RF-30).
- Reserva de asesorías presenciales o virtuales sobre horarios libres (RF-32, RF-33).
- Ver su pedido de uniformes, registrar las tallas mientras el pedido está Solicitado y consultar la fecha estimada de entrega (RF-18, RF-20).
- Panel de seguimiento con cotizaciones, alquileres, asesorías y pedidos de uniformes; el detalle de cada una muestra su historial de estados (RF-37, RF-38).

### Empleado de Ventas/Atención
- Bandeja de cotizaciones con filtros por estado, tipo y fecha; tomar y responder cotizaciones con monto, detalle y vigencia (RF-12, RF-13, RF-14).
- Registro de entrega y devolución de instrumentos; los alquileres vencidos se resaltan (RF-27, RF-28, RF-29).
- Confirmar, reprogramar y cancelar asesorías; registrar el enlace de la videollamada; agenda diaria y semanal (RF-34, RF-35, RF-36).

### Empleado de Producción
- Gestión de pedidos de uniformes: pasar cada pedido por Solicitado → En confección → Terminado → Entregado, siempre en ese orden y con historial (RF-19).
- Registrar o corregir las tallas del pedido mientras no esté terminado; la suma debe coincidir con la cantidad total (RF-18).
- Definir la fecha estimada de entrega, que el cliente ve en su pedido (RF-20).

### Administrador
- Todo lo del empleado de Ventas y de Producción, más:
- Administración del catálogo: crear, editar, activar/desactivar instrumentos y sus existencias (RF-23).
- Aprobar o rechazar alquileres, con motivo del rechazo (RF-26).
- Configuración de horarios de asesoría (RF-31).
- Administración de usuarios: crear y editar cuentas de empleados con su subtipo, restablecer su contraseña, y activar o desactivar cualquier cuenta sin perder su historial (RF-06, RF-08).
- Asignar una cotización pendiente o en proceso a un empleado de Ventas/Atención; si ya tiene responsable, solo esa persona puede tomarla (RF-13).
- Panel general con cotizaciones por tipo y estado, alquileres activos y vencidos, asesorías por estado y las del día, pedidos de uniformes por estado y usuarios activos (RF-40).

### Sistema
- Control de acceso por rol en cada página (RF-07). Un rol sin permiso recibe error 403.
- Todos los roles pueden editar su nombre y teléfono y cambiar su contraseña, que exige la contraseña actual (RF-05).
- La sesión expira tras 30 minutos de inactividad (RNF-05) y su cookie es `HttpOnly` y `SameSite=Lax`.
- La sesión se revalida contra la base de datos en cada petición: si el administrador desactiva una cuenta, su sesión abierta se cierra al instante, y un cambio de subtipo aplica sin volver a iniciar sesión.
- Al aceptar una cotización de uniformes se crea el pedido en estado "Solicitado" (RF-17).
- Cada cambio de estado se guarda con fecha, hora y usuario (RF-38).

## Pendiente

| Requerimiento | Estado |
|---|---|
| RF-04 Recuperación de contraseña | La tabla existe, falta la pantalla |
| RF-11 Adjuntar archivo a la cotización | Pendiente (opcional) |
| RF-39 Notificaciones por correo | Pendiente; la tabla `notificaciones` existe |

## Seguridad aplicada

- Contraseñas con `password_hash` (bcrypt) (RNF-01).
- Consultas SQL preparadas con PDO (RNF-02).
- Toda salida HTML pasa por `htmlspecialchars` (RNF-03).
- Token CSRF en todos los formularios que modifican datos (RNF-04).
- Mensaje de login genérico que no revela si falló el correo o la contraseña (RF-02).
- Expiración de sesión por inactividad y cookie de sesión `HttpOnly` y `SameSite=Lax` (RNF-05).
- Cabeceras `X-Frame-Options`, `X-Content-Type-Options` y `Referrer-Policy` en todas las páginas.
- Credenciales fuera del repositorio mediante `config.php` ignorado por git (RNF-18).
- Transacciones y bloqueo de filas (`FOR UPDATE`) en reservas y alquileres para evitar dobles reservas (RNF-17).

## Estructura

```
Proyecto Programado/
├── database/
│   ├── schema.sql                  Esquema completo (14 tablas)
│   ├── seed.sql                    Datos iniciales y de prueba
│   └── migracion_02_asesorias.sql  Solo para bases creadas con la primera versión
├── config.example.php              Plantilla de conexión (copiar a config.php)
├── database.php                    Conexión PDO
├── sesion.php                      Inicio de sesión PHP, plazo de inactividad y cabeceras de seguridad
├── tiempo.php                      Zona horaria única (America/Costa_Rica) para PHP y MySQL
├── helpers.php                     Escape HTML, CSRF y mensajes entre páginas
├── historial.php                   Registro de cambios de estado
├── auth_guard.php                  Control de sesión y de acceso por rol
├── AuthController.php              Login y registro
├── CotizacionController.php        Lógica de cotizaciones
├── AlquilerController.php          Lógica de catálogo y alquileres
├── AsesoriaController.php          Lógica de horarios y asesorías
├── UsuarioController.php           Lógica de cuentas de empleados y activación
├── UniformeController.php          Lógica de pedidos de uniformes, tallas y estados
├── ResumenController.php           Datos del panel general del administrador
├── SeguimientoController.php       Solicitudes del cliente para su panel de seguimiento
├── login.php, registro.php, logout.php, index.php
├── panel_cliente.php, panel_empleado.php, panel_admin.php
├── cotizacion_*.php, bandeja_cotizaciones.php, gestionar_cotizacion.php
├── catalogo.php, alquiler_*.php, admin_catalogo.php, admin_alquileres.php, gestion_alquileres.php
├── asesoria_*.php, admin_horarios.php, gestion_asesorias.php, agenda_asesorias.php
├── gestion_uniformes.php, uniforme_detalle.php
├── perfil.php
├── admin_usuarios.php
├── docs/                           Plan de pruebas, matriz requisito-prueba, defectos y revisión de seguridad
└── tests/                          Suite de pruebas de aceptación (php tests/run.php)
```

Los controladores (`*Controller.php`) concentran la lógica y el acceso a datos; las páginas solo validan el acceso, reciben el formulario y muestran el resultado (RNF-13).

## Respaldo y restauración de la base de datos

Respaldo (genera un archivo `.sql` con todo el esquema y los datos):

```powershell
mysqldump -u root -p --routines --single-transaction servicios_musicales > respaldo_servicios_musicales.sql
```

Restauración, en la misma máquina o en otra con MySQL 8 (crea la base si no existe y luego carga el archivo):

```powershell
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS servicios_musicales CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p servicios_musicales < respaldo_servicios_musicales.sql
```

Si `mysqldump` o `mysql` no están en el PATH, usa la ruta completa de la instalación (por ejemplo `C:\Program Files\MySQL\MySQL Server 8.0\bin\`). El respaldo contiene datos personales: guárdalo fuera del repositorio.

## Pruebas automatizadas

La carpeta `tests/` contiene una suite de pruebas de aceptación ligada a los requisitos del informe. Cada caso lleva su id y los requisitos que verifica.

```powershell
php tests/run.php                  # corre todos los casos
php tests/run.php --filtro=RF-33   # solo los casos de un requisito (o de un prefijo de id, p. ej. ASE)
```

- Usa una base **aparte** (`servicios_musicales_test`, que crea y borra sola) y un servidor PHP temporal en `127.0.0.1:8085`, así que **no toca tus datos reales**. Solo necesita el `config.php` con acceso a MySQL.
- Genera `tests/resultados/ultima-ejecucion.md` y la matriz `docs/matriz-requisito-prueba.md`.
- El plan, el registro de defectos y la revisión de seguridad están en la carpeta `docs/`.

## Zona horaria

La aplicación fija la zona `America/Costa_Rica` (UTC-6, sin horario de verano) en PHP y en cada conexión a MySQL (`tiempo.php`), para que «hoy» sea el mismo día para ambos sin depender de la configuración del servidor.

## Solución de problemas

| Síntoma | Causa probable |
|---|---|
| "No se pudo conectar con el servidor" al iniciar sesión | `DB_PASS` incorrecta en `config.php`, o MySQL detenido |
| La página no carga | Apache detenido, o el puerto 80 lo usa otro programa |
| Error 404 en `/servicios-musicales/...` | La carpeta no está en `htdocs` con ese nombre exacto |
| `Unknown database 'servicios_musicales'` | No se ejecutó `schema.sql` |
| `Unknown column 'horario_activo'` | Base creada con la primera versión: ejecutar `migracion_02_asesorias.sql` |
| Cualquier error inesperado | Ver el log de errores de PHP en `C:\xampp\apache\logs\error.log` |

## Limitaciones conocidas

- Las pantallas usan HTML básico, sin hoja de estilos propia.
- Las fotos de los instrumentos se registran como enlace (http/https), no como archivo subido.
- Una cotización se marca "Vencida" cuando el cliente intenta aceptarla fuera de vigencia; no hay un proceso automático.
- Las pruebas automáticas (100 casos) cubren los flujos, la seguridad y la calidad verificable por máquina. La carga con 20 usuarios, los tres navegadores, la usabilidad con usuarios y el contraste son pruebas manuales pendientes (`docs/plan-de-pruebas.md`, sección 11).
- Solo el formulario de registro muestra cada error junto a su campo; en los demás formularios los mensajes salen en una lista sobre el formulario (`DEF-07` en `docs/registro-defectos.md`).
- No hay límite de intentos de inicio de sesión ni HTTPS en el entorno de demostración (riesgos R-01 y R-02 en `docs/revision-codigo-seguridad.md`).
