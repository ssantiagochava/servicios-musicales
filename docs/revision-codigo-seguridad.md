# Revisión de código y riesgos de seguridad y calidad

Revisión realizada en la Semana 4 sobre la versión candidata. Combina **revisión estática del código** (lectura y búsquedas automáticas) con **pruebas dinámicas** de la suite (`tests/`). Cada hallazgo indica el caso que lo respalda.

**Tamaño revisado:** 26 páginas PHP, 8 controladores, 14 tablas, unas 4 000 líneas de código de aplicación y unas 2 400 de pruebas. No hay librerías de terceros (solo PHP y PDO), así que no hay dependencias que auditar.

## 1. Resultados por categoría

| Categoría | Resultado | Evidencia |
|---|---|---|
| **Inyección SQL** (RNF-02) | Sin hallazgos. Los controladores usan 68 sentencias preparadas de PDO. Las 10 consultas directas (`->query`) son SQL fijo sin datos de usuario; la única con una variable (`$tabla`, en `ResumenController`) se valida contra una lista de 3 tablas. Ningún controlador lee `$_GET`/`$_POST` | CAL-03, AUT-12 |
| **XSS** (RNF-03) | Sin hallazgos. Toda la salida de datos pasa por `e()` (`htmlspecialchars`). Se probó un `<script>` y un cierre de atributo en 13 pantallas y en el nombre, la foto, los requisitos, el motivo de rechazo, las notas y el enlace | AUT-13, CAL-04 |
| **CSRF** (RNF-04) | 15 páginas con formularios que modifican datos exigen token; con token ausente o falso responden 400. Se corrigió el registro (`DEF-03`). El **login no lleva token**: no modifica datos (ver riesgo R-03) | AUT-14, AUT-15 |
| **Contraseñas** (RNF-01) | Todas se guardan con `password_hash` (bcrypt, 60 caracteres); ninguna legible | AUT-11 |
| **Sesiones** (RNF-05) | Cookie `HttpOnly` y `SameSite=Lax`; el identificador se regenera al iniciar sesión; expiración a los 30 min de inactividad; la cuenta se revalida contra la base en cada petición (una cuenta desactivada pierde la sesión al instante) | AUT-16, AUT-17, AUT-21, AUT-25 |
| **Control de acceso** (RF-07) | Matriz de 16 páginas × 4 roles verificada, sin desviaciones. Un cliente no puede ver ni modificar solicitudes de otro (404). Los empleados no pueden aprobar alquileres ni el administrador desactivarse a sí mismo | AUT-09, AUT-10, COT-15, ALQ-08, ALQ-14, ASE-11, UNI-06 |
| **Credenciales** (RNF-18) | `config.php` excluido por `.gitignore`; no hay contraseñas ni tokens en lo versionado | CAL-12 |
| **Integridad y concurrencia** (RNF-17) | Transacciones con bloqueo de fila (`FOR UPDATE`) en reservas, alquileres, cotizaciones y uniformes. 4 reservas simultáneas del mismo bloque → 1 sola se guarda; 4 aprobaciones simultáneas de la última unidad → 1 sola | ASE-05, ALQ-13 |
| **Cabeceras de seguridad** | Se añadieron `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` y `Referrer-Policy: same-origin` en todas las páginas | CAL-19 |
| **Datos personales** (RNF-06) | Solo nombre, correo, teléfono (opcional) y tipo de cliente; se agregó el aviso de uso conforme a la Ley 8968 (`DEF-02`) | CAL-17, AUT-04 |
| **Código peligroso** | Sin `eval`, `unserialize`, ejecución de comandos ni `include` con entrada del usuario | Búsqueda estática |
| **Arquitectura** (RNF-13) | Ninguna página accede directamente a la base; la lógica vive en controladores. Se corrigió `panel_cliente.php` (`DEF-05`) | CAL-01, CAL-02 |

## 2. Hallazgos corregidos durante la revisión

Defectos de seguridad y calidad ya corregidos (detalle en el [registro de defectos](registro-defectos.md)): zona horaria (`DEF-01`), aviso de datos personales (`DEF-02`), CSRF en el registro (`DEF-03`), formato de fechas (`DEF-04`), SQL en una página (`DEF-05`), etiquetas accesibles (`DEF-06`). Además se agregaron las cabeceras de seguridad y se endureció `ResumenController` con una lista fija de tablas.

## 3. Registro de riesgos

Probabilidad e impacto en escala Baja / Media / Alta, para un sistema de demostración en red local.

| ID | Riesgo | Prob. | Impacto | Estado | Mitigación |
|---|---|---|---|---|---|
| R-01 | **Fuerza bruta sobre el login**: no hay límite de intentos fallidos | Media | Media | Abierto | Bloqueo temporal tras N intentos por cuenta o por IP. Las contraseñas bcrypt encarecen el ataque, pero no lo evitan |
| R-02 | **Tráfico sin cifrar**: el entorno de demostración usa HTTP | Media | Alta si se expone a internet | Aceptado para la demostración local | Publicar solo con HTTPS. La cookie ya se marca `secure` automáticamente cuando el sitio usa HTTPS |
| R-03 | **Login y recuperación sin token CSRF**: un sitio ajeno podría iniciar la sesión del usuario en una cuenta del atacante (*login CSRF*) | Baja | Baja | Aceptado | No modifica datos del usuario; si se agrega la recuperación de contraseña (RF-04) conviene añadir el token a ambos formularios |
| R-04 | **Cuenta de MySQL con privilegios totales**: `config.php` usa `root` en el entorno de desarrollo | Media | Alta | Abierto | Crear un usuario dedicado con permisos solo sobre `servicios_musicales` y usarlo en `config.php` |
| R-05 | **Enumeración de cuentas**: el registro responde «Este correo ya está registrado» (lo exige HU-01) | Media | Baja | Aceptado por requisito | El login ya devuelve un mensaje genérico; limitar la frecuencia del registro si se publica |
| R-06 | **Política de contraseñas mínima**: solo se exige un largo de 8 caracteres | Media | Baja | Abierto | Exigir mayúsculas, números o una lista de claves comunes |
| R-07 | **Contraseña inicial de empleados** la define el administrador y no se obliga a cambiarla | Media | Baja | Abierto | Marcar la cuenta para cambio obligatorio en el primer inicio (hay pantalla de perfil desde RF-05) |
| R-08 | **Sin política de contenido (CSP)**: la interfaz usa estilos en línea | Baja | Media | Aceptado | Mover los estilos a una hoja CSS y activar una CSP restrictiva |
| R-09 | **Respaldos con datos personales** sin cifrar | Baja | Media | Documentado | El README advierte guardarlos fuera del repositorio; cifrarlos si salen de la máquina |
| R-10 | **Datos de prueba con contraseñas conocidas** (`seed.sql`, README) si se usaran en un entorno real | Media | Alta | Documentado | Son solo para uso local: cambiarlas o no cargar `seed.sql` fuera del entorno de demostración |
| R-11 | **Sin pruebas de carga ni de navegadores** | Media | Media | Pendiente | Completar la lista manual del plan de pruebas §11 |
| R-12 | **Pérdida de cobertura de la suite** al agregar funciones sin casos nuevos | Media | Media | Abierto | Cada función nueva debe traer su caso y la matriz se regenera sola con `php tests/run.php` |

## 4. Revisión entre pares

La rúbrica pide revisión entre pares. Esta revisión la hizo quien desarrolló el código con apoyo de la suite automática, por lo que **no sustituye a la revisión de un compañero**. Para cumplirla:

1. Un compañero revisa los Pull Requests de `feature/pruebas-qa` en GitHub (pestaña *Files changed*), con foco en `auth_guard.php`, `sesion.php`, `database.php` y los controladores.
2. Anota sus comentarios en el propio Pull Request y los hallazgos nuevos en el [registro de defectos](registro-defectos.md).
3. Cada integrante ejecuta `php tests/run.php` en su equipo: la suite es la misma para todos.
