# Matriz de trazabilidad requisito–prueba

Generada automáticamente por `php tests/run.php` el 2026-11-20 23:50. Cada fila es un requisito de la línea base de la Semana 2; las columnas indican qué casos lo verifican y el último resultado.

| Requisito | Nombre | Prioridad | Casos | Resultado |
|---|---|---|---|---|
| RF-01 | Registro de clientes | Imprescindible | AUT-01, AUT-02, AUT-03, AUT-15 | Aprobado |
| RF-02 | Inicio de sesión | Imprescindible | AUT-05, AUT-06, AUT-25 | Aprobado |
| RF-03 | Cierre de sesión | Imprescindible | AUT-07, AUT-08 | Aprobado |
| RF-04 | Recuperación de contraseña | Deseable | AUT-24 (omitido) | No verificado |
| RF-05 | Edición de perfil | Deseable | AUT-23 | Aprobado |
| RF-06 | Gestión de cuentas de empleados | Imprescindible | AUT-18, AUT-19, AUT-20 | Aprobado |
| RF-07 | Control de acceso por rol | Imprescindible | AUT-09, AUT-10, COT-15, ALQ-08, ALQ-14, ASE-11, UNI-06 | Aprobado |
| RF-08 | Activación y desactivación de usuarios | Deseable | AUT-21, AUT-22 | Aprobado |
| RF-09 | Solicitud de cotización | Imprescindible | COT-01, COT-02 | Aprobado |
| RF-10 | Detalle de ítems de la cotización | Imprescindible | COT-03, COT-04 | Aprobado |
| RF-11 | Adjuntar archivo de referencia | Opcional | COT-17 (omitido) | No verificado |
| RF-12 | Bandeja de cotizaciones | Imprescindible | COT-05, COT-06 | Aprobado |
| RF-13 | Asignación de cotizaciones | Deseable | COT-09 | Aprobado |
| RF-14 | Respuesta de cotización | Imprescindible | COT-07, COT-08, COT-16 | Aprobado |
| RF-15 | Aceptación o rechazo de cotización | Imprescindible | COT-10, COT-11, COT-15 | Aprobado |
| RF-16 | Historial de cotizaciones | Deseable | COT-12 | Aprobado |
| RF-17 | Creación de pedido de uniformes | Imprescindible | COT-13, COT-14 | Aprobado |
| RF-18 | Tallas y cantidades del pedido | Deseable | UNI-03, UNI-04 | Aprobado |
| RF-19 | Actualización de estado de uniformes | Imprescindible | UNI-01, UNI-02, UNI-06, UNI-07 | Aprobado |
| RF-20 | Fecha estimada de entrega | Deseable | UNI-05 | Aprobado |
| RF-21 | Catálogo de instrumentos | Imprescindible | ALQ-01 | Aprobado |
| RF-22 | Filtro del catálogo | Deseable | ALQ-02 | Aprobado |
| RF-23 | Administración del catálogo | Imprescindible | ALQ-03, ALQ-04 | Aprobado |
| RF-24 | Solicitud de alquiler | Imprescindible | ALQ-05, ALQ-14, CAL-20 | Aprobado |
| RF-25 | Validación de disponibilidad | Imprescindible | ALQ-06 | Aprobado |
| RF-26 | Aprobación de alquiler | Imprescindible | ALQ-07, ALQ-08, ALQ-13, ALQ-15 | Aprobado |
| RF-27 | Registro de entrega | Imprescindible | ALQ-09 | Aprobado |
| RF-28 | Registro de devolución | Imprescindible | ALQ-10 | Aprobado |
| RF-29 | Alquileres activos y vencidos | Deseable | ALQ-11 | Aprobado |
| RF-30 | Costo estimado del alquiler | Deseable | ALQ-12 | Aprobado |
| RF-31 | Configuración de horarios | Imprescindible | ASE-01, ASE-02, ASE-10, CAL-20 | Aprobado |
| RF-32 | Reservación de asesoría | Imprescindible | ASE-03, ASE-11 | Aprobado |
| RF-33 | Bloqueo de horarios ocupados | Imprescindible | ASE-04, ASE-05 | Aprobado |
| RF-34 | Gestión de asesorías | Imprescindible | ASE-06, ASE-07, ASE-12 | Aprobado |
| RF-35 | Enlace de reunión virtual | Imprescindible | ASE-08 | Aprobado |
| RF-36 | Agenda de asesorías | Deseable | ASE-09 | Aprobado |
| RF-37 | Panel de seguimiento del cliente | Imprescindible | SEG-01 | Aprobado |
| RF-38 | Historial de estados | Imprescindible | COT-16, ALQ-15, ASE-12, UNI-07 | Aprobado |
| RF-39 | Notificaciones por correo | Deseable | SEG-04 (omitido) | No verificado |
| RF-40 | Panel general del administrador | Deseable | SEG-02, SEG-03, CAL-20 | Aprobado |
| RNF-01 | Almacenamiento seguro de contraseñas | Imprescindible | AUT-11 | Aprobado |
| RNF-02 | Prevención de inyección SQL | Imprescindible | AUT-12, CAL-03 | Aprobado |
| RNF-03 | Prevención de XSS | Imprescindible | AUT-13, CAL-04, CAL-19 | Aprobado |
| RNF-04 | Protección CSRF | Deseable | AUT-14, AUT-15, CAL-19 | Aprobado |
| RNF-05 | Expiración de sesión | Deseable | AUT-16, AUT-17, AUT-25 | Aprobado |
| RNF-06 | Datos personales mínimos | Imprescindible | AUT-04, CAL-17 | Aprobado |
| RNF-07 | Tiempo de respuesta | Deseable | CAL-05, CAL-06 (omitido) | Aprobado |
| RNF-08 | Facilidad de uso | Deseable | CAL-10 (omitido) | No verificado |
| RNF-09 | Mensajes de error claros | Imprescindible | AUT-03, COT-04, COT-08, ALQ-04, ASE-02, CAL-07, CAL-18 (omitido) | Aprobado |
| RNF-10 | Accesibilidad básica | Deseable | CAL-08, CAL-10 (omitido) | Aprobado |
| RNF-11 | Navegadores soportados | Imprescindible | CAL-10 (omitido) | No verificado |
| RNF-12 | Diseño adaptable | Deseable | CAL-09, CAL-10 (omitido) | Aprobado |
| RNF-13 | Arquitectura por capas | Imprescindible | CAL-01, CAL-02 | Aprobado |
| RNF-14 | Control de versiones | Imprescindible | CAL-11 | Aprobado |
| RNF-15 | Entorno de ejecución | Imprescindible | CAL-13 | Aprobado |
| RNF-16 | Respaldo de datos | Opcional | CAL-14 | Aprobado |
| RNF-17 | Integridad de operaciones críticas | Deseable | ALQ-13, ASE-05 | Aprobado |
| RNF-18 | Gestión de credenciales | Imprescindible | CAL-12 | Aprobado |
| RNF-19 | Registro de acciones administrativas | Opcional | CAL-15 (omitido) | No verificado |
| RNF-20 | Idioma y formatos | Imprescindible | CAL-16 | Aprobado |

**Resumen de cobertura:** 54 requisitos aprobados, 0 con fallos, 6 no verificados (casos omitidos), 0 sin caso.

> «No verificado» significa que el requisito se prueba a mano o aún no está implementado; el motivo está en el caso omitido de `tests/resultados/ultima-ejecucion.md`.
