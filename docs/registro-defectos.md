# Registro de defectos

Defectos encontrados por la suite automatizada en la **ejecución inicial** (96 casos: 74 aprobados, 16 fallidos, 6 omitidos) y su estado en la **versión candidata** (100 casos: 93 aprobados, 0 fallidos, 7 omitidos).

Evidencia: [`../tests/resultados/ejecucion-inicial.md`](../tests/resultados/ejecucion-inicial.md) (antes) y [`../tests/resultados/ultima-ejecucion.md`](../tests/resultados/ultima-ejecucion.md) (después).
Gravedad según el [plan de pruebas](plan-de-pruebas.md#9-criterios-de-entrada-salida-y-gravedad). Prioridad de atención: 1 = la más urgente, asignada por gravedad e impacto.

## Resumen

| Gravedad | Encontrados | Corregidos | Abiertos |
|---|---|---|---|
| Alta | 2 | 2 | 0 |
| Media | 5 | 4 | 1 (parcial) |
| Baja | 5 | 5 | 0 |
| **Total** | **12** | **11** + 1 corregido parcialmente | |

## Defectos

| ID | Descripción | Requisito / HU | Gravedad | Prioridad | Detectado por | Estado |
|---|---|---|---|---|---|---|
| DEF-01 | Zona horaria sin definir: PHP (en XAMPP, Europa/Berlín) y MySQL (hora local) discrepan de día después de las 5 p. m. en Costa Rica | RF-24, RF-31, RF-40 | **Alta** | 1 | SEG-03 | Corregido |
| DEF-02 | El formulario de registro no informa el uso de los datos personales (Ley N.º 8968) | RNF-06 | **Alta** | 2 | AUT-04, CAL-17 | Corregido |
| DEF-03 | El registro (que crea cuentas) no exige token CSRF | RNF-04, RF-01 | Media | 3 | AUT-15 | Corregido |
| DEF-04 | Fechas y horas se muestran como `AAAA-MM-DD` en 13 pantallas, no `dd/mm/aaaa` | RNF-20, HU-26 | Media | 4 | COT-16, UNI-05, CAL-16 | Corregido |
| DEF-05 | `panel_cliente.php` ejecutaba SQL directamente en la página | RNF-13 | Media | 5 | CAL-01 | Corregido |
| DEF-06 | 27 campos de formulario (en 4 pantallas) sin etiqueta accesible | RNF-10 | Media | 6 | CAL-08 | Corregido |
| DEF-07 | Los errores del registro salían en una lista aparte y no junto a cada campo | RNF-09 | Media | 7 | CAL-07 | Corregido en el registro; **abierto** en los demás formularios (ver §«Defectos abiertos») |
| DEF-08 | Mensaje de correo repetido difiere del de HU-01 («Este correo electrónico ya está registrado») | RF-01, HU-01 | Baja | 8 | AUT-02 | Corregido |
| DEF-09 | Mensaje de cantidad inválida difiere de HU-07 («Cada ítem necesita una descripción y una cantidad…») | RF-10, HU-07 | Baja | 8 | COT-04 | Corregido |
| DEF-10 | Mensaje de falta de existencias difiere de HU-16 («No hay existencias de este instrumento…») | RF-25, HU-16 | Baja | 8 | ALQ-06, ALQ-10 | Corregido |
| DEF-11 | Mensaje de bloque ocupado difiere de HU-22 («Otro cliente reservó ese horario…») | RF-33, HU-22 | Baja | 8 | ASE-04 | Corregido |
| DEF-12 | No había un procedimiento documentado de respaldo y restauración de la base de datos | RNF-16 | Baja | 9 | CAL-14 | Corregido |

### Detalle y corrección de cada defecto

**DEF-01 · Zona horaria (Alta).**
*Reproducción:* con `date.timezone = Europe/Berlin` (valor por defecto de XAMPP), a las 23:43 hora de Costa Rica PHP responde `2026-11-21 06:43` mientras `CURDATE()` de MySQL aún devuelve `2026-11-20`. Al crear un horario de asesoría «para hoy» la aplicación respondía «La fecha no puede ser anterior a hoy».
*Impacto:* validaciones de fechas pasadas, vigencia de cotizaciones, disponibilidad «hoy» y asesorías del día podían fallar o dar datos distintos según la hora.
*Corrección:* `tiempo.php` fija `America/Costa_Rica` en PHP y `database.php` fija `time_zone = '-06:00'` en cada conexión MySQL, así «hoy» es el mismo para ambos sin depender del servidor.
*Verificación:* SEG-03 y CAL-20 pasan; al deshacer la corrección a propósito, ambos vuelven a fallar.

**DEF-02 · Aviso de datos personales (Alta).**
*Reproducción:* abrir `registro.php`; no hay ningún aviso.
*Impacto:* incumple RNF-06 (imprescindible) y la Ley 8968 (el titular debe ser informado del uso de sus datos).
*Corrección:* aviso de privacidad sobre el botón «Registrarse», con la finalidad, la no cesión a terceros y la referencia a la ley.

**DEF-03 · CSRF en el registro (Media).**
*Reproducción:* enviar `POST registro.php` sin token desde otro sitio: la cuenta se creaba (HTTP 200).
*Corrección:* el formulario incluye el token y el servidor lo exige (`exigirCsrf()`), con HTTP 400 si falta o es falso.

**DEF-04 · Formato de fechas (Media).**
*Reproducción:* abrir cualquier detalle de cotización, alquiler, asesoría o uniforme: «2026-11-25», «2026-11-20 23:29:21».
*Corrección:* `fechaCR()` y `fechaHoraCR()` en `helpers.php` aplicadas en 13 pantallas y en la consulta de seguimiento; los campos `<input type="date">` conservan el formato interno del navegador.

**DEF-05 · SQL en una página (Media).**
*Corrección:* la consulta se movió a `SeguimientoController.php` (`solicitudesDelCliente()`); el caso CAL-01 vigila que ninguna página vuelva a tener acceso directo a la base. De paso, la fecha de las asesorías en ese panel ya sale en `dd/mm/aaaa` y el orden desempata por referencia.

**DEF-06 · Etiquetas de campos (Media).**
*Detectado:* 12 campos de la solicitud de cotización, 12 de las tallas en la gestión de uniformes, y las observaciones de entrega, el nuevo horario y el enlace virtual de las asesorías.
*Corrección:* `aria-label` en esos campos y, de forma preventiva, en los de devolución, motivo de rechazo y tallas del cliente. El caso CAL-08 recorre 16 pantallas con datos que hacen aparecer todos esos formularios.

**DEF-07 · Errores junto al campo (Media).**
*Corrección en el registro:* cada error se muestra en el mismo bloque del campo, con `role="alert"`, `aria-invalid` y `aria-describedby`. Los demás formularios siguen con lista sobre el formulario (ver abajo).

**DEF-08 a DEF-11 · Textos de las historias (Baja).** Ahora cada mensaje contiene el texto exacto del criterio de aceptación y conserva la ayuda adicional (por ejemplo «No hay disponibilidad para esas fechas. Prueba con otro periodo.»).

**DEF-12 · Respaldo (Baja).** Sección «Respaldo y restauración» en el README con `mysqldump`, la restauración y una advertencia sobre datos personales.

## Defectos abiertos y limitaciones conocidas

| ID | Qué falta | Impacto | Alternativa actual | Plan de corrección |
|---|---|---|---|---|
| DEF-07 (parcial) | Errores junto al campo en login, perfil, cotización y formularios de administración (RNF-09, imprescindible) | Medio: los mensajes son específicos y en español, pero salen en una lista sobre el formulario | El usuario ve el mensaje exacto del problema | Reutilizar el patrón `errorCampo()` del registro, empezando por perfil y cotización |
| RF-04 | Recuperación de contraseña por correo | Medio para el usuario que olvida su clave | El administrador restablece la contraseña de un empleado; un cliente debe pedirla al administrador | Configurar el envío de correo y completar la pantalla (la tabla `password_resets` ya existe) |
| RF-39 | Notificaciones por correo | Bajo (deseable) | El cliente consulta su panel de seguimiento | Misma configuración de correo; la tabla `notificaciones` ya existe |
| RF-11 | Adjuntar archivo a la cotización | Bajo (opcional) | El cliente describe lo que necesita en el campo de características | Subida con validación de tipo y 5 MB |
| RNF-19 | Registro de auditoría de acciones administrativas | Bajo (opcional) | Las aprobaciones de alquiler y los cambios de estado ya quedan en `historial_estados` con usuario y fecha | Tabla de auditoría para usuarios y catálogo |
| RNF-07 | Medición con 20 usuarios simultáneos | Desconocido hasta medir | Cada página responde en menos de 3 s en prueba secuencial (CAL-05) | Medir con Apache Bench en XAMPP |
| RNF-08, RNF-10, RNF-11, RNF-12 | Partes manuales (usabilidad con usuarios, contraste, 3 navegadores, vista móvil) | Medio para RNF-11 (imprescindible) | Etiquetas, viewport y estructura ya verificados por máquina | Completar la lista de verificación del plan de pruebas §11 |

## Problemas de la propia suite detectados y corregidos

Se registran por honestidad: no son defectos del producto, pero habrían dado resultados falsos.

| Problema | Efecto | Corrección |
|---|---|---|
| Variables PHP pegadas a «»» (por ejemplo `$texto»`) se leen como un solo nombre | Mensajes de error vacíos y falsos fallos | Llaves `{$texto}` y revisión automática de todo el código de pruebas |
| El cliente HTTP no seguía la redirección tras un envío exitoso | No veía los avisos de éxito | `post()` sigue la redirección; `postSinSeguir()` para comprobar la 302 |
| Fechas de horarios al azar que podían repetirse | ASE-07 falló una vez de forma intermitente | Generación de bloques que evita repetidos |
| Fechas pasadas mal construidas con `strtotime("+-10 days")` | ALQ-11 fallaba por una fecha inválida | `sprintf('%+d days', …)` |
| El caso de accesibilidad no hacía aparecer algunos formularios | Cobertura menor que la afirmada | Datos adicionales y comprobaciones de que los formularios existen |
