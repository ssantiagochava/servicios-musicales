# Plan de pruebas — Plataforma web de servicios musicales

Proyecto de Ingeniería del Software II (BISOF 10) · Semana 4: pruebas, integración y QA

## 1. Objetivo

Verificar que el sistema cumple los requisitos de la línea base de la Semana 2 (40 requerimientos funcionales y 20 no funcionales, con sus 26 historias de usuario), encontrar defectos, corregir primero los de mayor gravedad y dejar evidencia reproducible para que otra persona pueda repetir la verificación.

**Pregunta de revisión de la semana:** ¿los casos prioritarios pasan, los fallos están corregidos o justificados y otra persona puede reproducir la verificación?
Respuesta: sí — `php tests/run.php` reproduce toda la verificación en un solo comando (ver §8).

## 2. Alcance

| Dentro del alcance | Fuera del alcance |
|---|---|
| Los 4 flujos de negocio: cotizaciones, alquileres, asesorías y pedidos de uniformes | Pruebas de carga con 20 usuarios simultáneos (requieren Apache; ver §10) |
| Cuentas, sesión, roles y permisos (cliente, empleado de Ventas, empleado de Producción, administrador) | Pruebas en los tres navegadores y con usuarios reales (manuales; ver §10) |
| Seguridad: SQL, XSS, CSRF, sesiones, contraseñas, credenciales, cabeceras | Funciones no implementadas: RF-04 (recuperar contraseña), RF-11 (adjuntos), RF-39 (correos) |
| Calidad no funcional verificable por máquina: capas, formatos, accesibilidad básica, entorno | Contraste de color y navegación con teclado con una herramienta específica |

## 3. Referencias

- Informe técnico: `Documentacion/Proyecto escrito/Informe_Tecnico_Plataforma_Servicios_Musicales.pdf` (RF-01 a RF-40, RNF-01 a RNF-20, HU-01 a HU-26).
- Matriz de trazabilidad requisito–prueba: [`matriz-requisito-prueba.md`](matriz-requisito-prueba.md) (generada automáticamente).
- Registro de defectos: [`registro-defectos.md`](registro-defectos.md).
- Revisión de código y riesgos de seguridad: [`revision-codigo-seguridad.md`](revision-codigo-seguridad.md).
- Resultados: [`../tests/resultados/ejecucion-inicial.md`](../tests/resultados/ejecucion-inicial.md) y [`../tests/resultados/ultima-ejecucion.md`](../tests/resultados/ultima-ejecucion.md).

## 4. Estrategia y niveles de prueba

| Nivel | Qué verifica | Cómo |
|---|---|---|
| **Aceptación funcional** | Cada criterio de aceptación de las historias de usuario, incluidos los textos de error exactos que pide el informe | Navegadores HTTP automáticos que usan la aplicación como lo haría una persona: envían formularios, siguen redirecciones y leen la pantalla |
| **Integración** | Controladores + base de datos MySQL real (transacciones, restricciones, estados) | Los mismos casos; se consulta la base para comprobar lo que quedó guardado |
| **Seguridad** | Inyección SQL, XSS, CSRF, fijación de sesión, expiración, control de acceso, aislamiento entre clientes, cabeceras | Casos AUT-09 a AUT-17 y AUT-25, CAL-03, CAL-04, CAL-12, CAL-19 |
| **Concurrencia** | Que dos operaciones simultáneas no dejen datos inconsistentes (RNF-17) | Procesos PHP lanzados a la vez contra la misma fila (ALQ-13, ASE-05) |
| **Revisión estática** | Arquitectura por capas, sentencias preparadas, secretos fuera del repositorio | Casos CAL-01 a CAL-03, CAL-11, CAL-12 |
| **Manual** | Navegadores, usabilidad, contraste, carga | Lista de verificación de §10 |

**Sobre las pruebas unitarias:** no se escriben pruebas unitarias aisladas porque casi toda la lógica del sistema es acceso y reglas sobre la base de datos (por ejemplo «no hay dos reservas del mismo bloque»), y eso solo se comprueba de verdad contra MySQL. Por eso las reglas se verifican en el nivel de integración, con la base real.

## 5. Entorno de pruebas

| Elemento | Valor |
|---|---|
| Base de datos | `servicios_musicales_test` en MySQL 8.0.46, **recreada desde `schema.sql` y `seed.sql` antes de cada ejecución**. Nunca se tocan los datos reales |
| Servidor | Servidor PHP integrado en `127.0.0.1:8085` (PHP 8.2.12), con un enrutador que expone la aplicación en `/servicios-musicales/` igual que Apache |
| Sistema | Windows 11 |
| Requisitos | `config.php` con acceso a MySQL; extensiones `curl`, `pdo_mysql`, `mbstring` |

Diferencia con producción: el entorno de demostración usa Apache de XAMPP. El servidor integrado atiende de a una petición, por eso la prueba de carga queda fuera (§10). El resto del código es el mismo.

## 6. Datos de prueba

- Cuentas sembradas por `database/seed.sql`: administrador, empleado de Ventas, empleado de Producción y cliente (credenciales en el README; son datos ficticios de uso local).
- Cada caso crea sus propios clientes, empleados, instrumentos y horarios con identificadores únicos, así que los casos no dependen entre sí ni del orden de ejecución.
- No se usan datos personales reales.

## 7. Organización de los casos

100 casos, cada uno con un identificador y los requisitos que verifica:

| Prefijo | Módulo | Casos |
|---|---|---|
| AUT | Cuentas, sesión, permisos y seguridad | 25 |
| COT | Cotizaciones | 17 |
| ALQ | Catálogo y alquileres | 15 |
| ASE | Horarios y asesorías | 12 |
| UNI | Pedidos de uniformes | 7 |
| SEG | Seguimiento del cliente y panel del administrador | 4 |
| CAL | Calidad no funcional y revisión estática | 20 |

Cada caso lleva su resultado esperado dentro del propio código (`tests/casos/`), con el texto de la historia de usuario cuando aplica. La matriz de trazabilidad se regenera en cada ejecución completa.

## 8. Cómo ejecutar (reproducibilidad)

```powershell
php tests/run.php                  # todos los casos
php tests/run.php --filtro=RF-33   # solo los casos de un requisito
php tests/run.php --filtro=ASE     # solo los casos de un módulo
```

Genera `tests/resultados/ultima-ejecucion.md` y `docs/matriz-requisito-prueba.md`. El código de salida es 0 si no hay casos fallidos y 1 si los hay, lo que permite usarlo en una integración continua.

## 9. Criterios de entrada, salida y gravedad

**Entrada:** la versión compila (sin errores de sintaxis), la base se crea desde `schema.sql` y el servidor arranca.

**Salida (versión candidata):** ningún caso fallido con gravedad crítica o alta; los casos de gravedad media o baja corregidos o con impacto, alternativa y plan documentados en el registro de defectos; todo lo no verificado, justificado.

| Gravedad | Significado |
|---|---|
| Crítica | Pérdida o corrupción de datos, o falla de seguridad explotable |
| Alta | Un requisito imprescindible falla, o un dato clave sale incorrecto en situaciones comunes |
| Media | Un requisito se cumple solo en parte o con una desviación visible |
| Baja | Texto o presentación que difiere de lo especificado, sin efecto en los datos |

## 10. Resultados

| | Casos | Aprobados | Fallidos | Omitidos |
|---|---|---|---|---|
| **Ejecución inicial** (antes de corregir) | 96 | 74 | **16** | 6 |
| **Ejecución final** (versión candidata) | 100 | 93 | **0** | 7 |

- Los 16 fallos iniciales correspondían a 12 defectos distintos (`DEF-01` a `DEF-12`), todos corregidos; el detalle está en el registro de defectos.
- Entre una ejecución y otra se agregaron 4 casos: AUT-25 (fijación de sesión), CAL-18 (alcance parcial de RNF-09), CAL-19 (cabeceras de seguridad) y CAL-20 (zona horaria).
- **Prueba de sensibilidad:** se deshizo a propósito la corrección de zona horaria y los casos SEG-03 y CAL-20 volvieron a fallar, lo que confirma que la suite detecta esa regresión.
- **Cobertura de requisitos:** 54 de 60 requisitos con al menos un caso aprobado y ninguno con fallos (ver la matriz).

### Casos omitidos y por qué

| Caso | Requisito | Motivo |
|---|---|---|
| AUT-24 | RF-04 | No implementado: requiere enviar correo |
| COT-17 | RF-11 | No implementado (requisito opcional): carga de archivos |
| SEG-04 | RF-39 | No implementado: requiere un servidor de correo |
| CAL-06 | RNF-07 | Carga con 20 usuarios: el servidor integrado atiende de a una petición |
| CAL-10 | RNF-11, RNF-08, RNF-10, RNF-12 | Verificación manual (ver lista siguiente) |
| CAL-15 | RNF-19 | Opcional: no hay registro de auditoría de acciones administrativas |
| CAL-18 | RNF-09 | Parcial: solo el registro muestra el error junto a cada campo (`DEF-07`) |

## 11. Pruebas manuales pendientes

Completar con el equipo antes de la entrega final y guardar las capturas sin datos sensibles.

**RNF-11 — Navegadores** (flujos: iniciar sesión, solicitar cotización, solicitar alquiler, reservar asesoría)

| Flujo | Chrome | Edge | Firefox |
|---|---|---|---|
| Iniciar sesión y cerrar sesión | ☐ | ☐ | ☐ |
| Solicitar una cotización | ☐ | ☐ | ☐ |
| Solicitar un alquiler | ☐ | ☐ | ☐ |
| Reservar una asesoría | ☐ | ☐ | ☐ |

**RNF-08 — Facilidad de uso:** 3 personas distintas completan una solicitud de cotización sin ayuda. Anotar tiempo (meta: menos de 5 min) y dificultades.

| Persona | Tiempo | ¿Sin ayuda? | Observaciones |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

**RNF-10 — Accesibilidad:** contraste mínimo 4.5:1, navegación completa con teclado (Tab) y revisión con una herramienta (por ejemplo la auditoría de accesibilidad de Chrome). Las etiquetas de los campos ya se verifican en CAL-08.

**RNF-12 — Diseño adaptable:** abrir las pantallas principales a 360 px y a 1920 px y confirmar que no hay desplazamiento horizontal.

**RNF-07 — Carga con 20 usuarios simultáneos** (con Apache de XAMPP): por ejemplo con Apache Bench (`ab`, incluido en `C:\xampp\apache\bin`) contra una página pública:

```powershell
ab -n 200 -c 20 http://localhost/servicios-musicales/login.php
```

Meta: respuestas por debajo de 3 s.

## 12. Limitaciones y riesgos de la prueba

- El servidor de pruebas es monohilo: la concurrencia se verifica con procesos PHP independientes contra la base, no con varios navegadores a la vez.
- La suite comprueba lo que se ve en el HTML; no ejecuta JavaScript ni valida el aspecto visual. La aplicación casi no usa JavaScript.
- Los casos que dependen de la hora (SEG-03) se omiten cerca de medianoche.
- La matriz muestra requisitos como «aprobados» cuando al menos un caso automático los verifica; en RNF-10 y RNF-12 queda además la parte manual de §11.
