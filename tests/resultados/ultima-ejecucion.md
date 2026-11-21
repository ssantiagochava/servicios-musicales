# Resultado de la ejecución de pruebas

- **Fecha:** 2026-11-20 23:50
- **Entorno:** PHP 8.2.12, MySQL 8.0.46, Windows, servidor PHP integrado en 127.0.0.1:8085
- **Base de datos:** `servicios_musicales_test` (recreada desde `schema.sql` y `seed.sql` antes de cada ejecución)
- **Comando:** `php tests/run.php`

## Resumen

| Aprobados | Fallidos | Omitidos | Total |
|---|---|---|---|
| 93 | 0 | 7 | 100 |

## Casos

| Caso | Requisitos | Descripción | Resultado | Detalle | ms |
|---|---|---|---|---|---|
| AUT-01 | RF-01 | Un registro válido crea una cuenta con rol Cliente (HU-01) | Aprobado |  | 165 |
| AUT-02 | RF-01 | Un correo ya registrado muestra «Este correo ya está registrado» (HU-01) | Aprobado |  | 49 |
| AUT-03 | RF-01, RNF-09 | El registro valida cada campo con su mensaje específico en español | Aprobado |  | 206 |
| AUT-04 | RNF-06 | El formulario de registro muestra el aviso de uso de datos personales (Ley 8968) | Aprobado |  | 46 |
| AUT-05 | RF-02 | Credenciales válidas llevan al panel de cada rol (HU-02) | Aprobado |  | 537 |
| AUT-06 | RF-02 | Un login inválido muestra el mismo mensaje genérico sin revelar qué dato falló (HU-02) | Aprobado |  | 124 |
| AUT-07 | RF-03 | Cerrar sesión destruye la sesión: volver a una página protegida redirige al login (HU-03) | Aprobado |  | 181 |
| AUT-08 | RF-03 | Las páginas protegidas indican al navegador no guardar copia (el botón Atrás no muestra datos) | Aprobado |  | 150 |
| AUT-09 | RF-07 | Cada rol solo accede a sus páginas; el resto responde «Acceso denegado» (HU-05) | Aprobado |  | 2245 |
| AUT-10 | RF-07 | Sin sesión, toda página protegida redirige al inicio de sesión (HU-05) | Aprobado |  | 266 |
| AUT-11 | RNF-01 | Ninguna contraseña legible en la tabla usuarios: todas son hashes bcrypt | Aprobado |  | 191 |
| AUT-12 | RNF-02 | Entradas con inyección SQL no alteran las consultas ni provocan errores | Aprobado |  | 508 |
| AUT-13 | RNF-03 | Un <script> escrito en un campo se muestra escapado y no se ejecuta | Aprobado |  | 463 |
| AUT-14 | RNF-04 | Un envío sin token CSRF válido es rechazado en los formularios que modifican datos | Aprobado |  | 503 |
| AUT-15 | RNF-04, RF-01 | El formulario de registro (que crea datos) también exige token CSRF | Aprobado |  | 21 |
| AUT-16 | RNF-05 | Tras 30 minutos de inactividad se pide iniciar sesión otra vez | Aprobado |  | 339 |
| AUT-17 | RNF-05 | La cookie de sesión es HttpOnly y SameSite=Lax | Aprobado |  | 129 |
| AUT-18 | RF-06 | Un empleado de Producción creado por el administrador inicia sesión y solo ve pedidos de uniformes (HU-04) | Aprobado |  | 436 |
| AUT-19 | RF-06 | Crear empleado sin correo o con datos inválidos no crea la cuenta (HU-04) | Aprobado |  | 348 |
| AUT-20 | RF-06 | Al editar un empleado el cambio de subtipo y de contraseña aplica de inmediato | Aprobado |  | 938 |
| AUT-21 | RF-08 | Una cuenta desactivada no inicia sesión, pierde su sesión abierta y conserva su historial | Aprobado |  | 751 |
| AUT-22 | RF-08 | El administrador no puede desactivar su propia cuenta ni dejar el sistema sin administradores | Aprobado |  | 108 |
| AUT-23 | RF-05 | Cada usuario edita su nombre y teléfono y cambia su contraseña con validaciones | Aprobado |  | 1324 |
| AUT-24 | RF-04 | Recuperación de contraseña por enlace temporal (60 min, un solo uso) | Omitido | No implementado: requiere enviar correo (la tabla password_resets existe, falta la pantalla y el servidor de correo). | 0 |
| AUT-25 | RF-02, RNF-05 | El identificador de sesión cambia al iniciar sesión (evita la fijación de sesión) | Aprobado |  | 136 |
| COT-01 | RF-09 | Solicitar una cotización de Uniformes entrega número de seguimiento y estado Pendiente (HU-06) | Aprobado |  | 291 |
| COT-02 | RF-09 | Se aceptan los seis tipos de cotización y se rechaza uno inventado | Aprobado |  | 648 |
| COT-03 | RF-10 | Dos ítems con cantidades válidas se guardan completos (HU-07) | Aprobado |  | 292 |
| COT-04 | RF-10, RNF-09 | Un ítem con cantidad 0 muestra «La cantidad debe ser mayor que cero» y no se guarda (HU-07) | Aprobado |  | 368 |
| COT-05 | RF-12 | Filtrar la bandeja por Pendiente muestra solo las pendientes, ordenadas por fecha (HU-08) | Aprobado |  | 513 |
| COT-06 | RF-12 | La bandeja filtra también por tipo y por rango de fechas | Aprobado |  | 455 |
| COT-07 | RF-14 | Atender → En proceso; responder con monto y vigencia → Enviada y el cliente la ve (HU-09) | Aprobado |  | 563 |
| COT-08 | RF-14, RNF-09 | La respuesta rechaza monto inválido, detalle vacío y vigencia pasada | Aprobado |  | 677 |
| COT-09 | RF-13 | Asignar y reasignar cotizaciones a empleados de Ventas; solo el asignado puede tomarla | Aprobado |  | 1454 |
| COT-10 | RF-15 | El cliente acepta o rechaza una cotización vigente y no puede responder dos veces (HU-10) | Aprobado |  | 1028 |
| COT-11 | RF-15 | Una cotización vencida no se puede aceptar: no hay botón y el envío manual se rechaza (HU-10) | Aprobado |  | 640 |
| COT-12 | RF-16 | El historial del cliente lista sus cotizaciones de la más reciente a la más antigua | Aprobado |  | 3572 |
| COT-13 | RF-17 | Al aceptar una cotización de Uniformes se crea un pedido Solicitado que Producción ve (HU-11) | Aprobado |  | 638 |
| COT-14 | RF-17 | Aceptar una cotización de otro tipo, o rechazar una de Uniformes, no crea pedido | Aprobado |  | 1001 |
| COT-15 | RF-07, RF-15 | Un cliente no puede ver ni responder las cotizaciones de otro | Aprobado |  | 826 |
| COT-16 | RF-38, RF-14 | El detalle muestra cada cambio de estado con fecha, hora y nombre de quien lo hizo (HU-26) | Aprobado |  | 657 |
| COT-17 | RF-11 | Adjuntar una imagen o PDF de referencia de hasta 5 MB | Omitido | No implementado (requerimiento opcional): la tabla tiene la columna archivo_referencia pero no hay carga de archivos. | 0 |
| ALQ-01 | RF-21 | El catálogo muestra cada instrumento activo con foto, tarifa, requisitos y periodo (HU-13) | Aprobado |  | 342 |
| ALQ-02 | RF-22 | El catálogo filtra por categoría y por disponibilidad | Aprobado |  | 593 |
| ALQ-03 | RF-23 | El administrador crea, edita y desactiva instrumentos; el desactivado sale del catálogo (HU-14) | Aprobado |  | 748 |
| ALQ-04 | RF-23, RNF-09 | El formulario del catálogo valida nombre, categoría, tarifa, existencias y foto | Aprobado |  | 467 |
| ALQ-05 | RF-24 | Con fechas válidas la solicitud queda Solicitado; fin anterior o igual al inicio da error (HU-15) | Aprobado |  | 698 |
| ALQ-06 | RF-25 | Sin existencias en las fechas elegidas se informa «No hay disponibilidad para esas fechas» (HU-16) | Aprobado |  | 846 |
| ALQ-07 | RF-26 | El administrador aprueba o rechaza con motivo; el cliente ve el rechazo con su motivo (HU-17) | Aprobado |  | 971 |
| ALQ-08 | RF-26, RF-07 | Un empleado no ve ni puede usar la opción de aprobar (HU-17) | Aprobado |  | 529 |
| ALQ-09 | RF-27 | Solo un alquiler Aprobado pasa a Entregado, con fecha (HU-18) | Aprobado |  | 888 |
| ALQ-10 | RF-28 | La devolución con condición Buena pasa a Devuelto y libera la existencia (HU-19) | Aprobado |  | 1276 |
| ALQ-11 | RF-29 | Un alquiler entregado con fecha de fin pasada aparece marcado como vencido | Aprobado |  | 750 |
| ALQ-12 | RF-30 | El costo estimado es la tarifa por el número de periodos solicitados (redondeado hacia arriba) | Aprobado |  | 973 |
| ALQ-13 | RNF-17, RF-26 | Dos aprobaciones simultáneas de la última unidad no dejan existencias negativas | Aprobado |  | 2186 |
| ALQ-14 | RF-07, RF-24 | Un cliente no puede ver el alquiler de otro | Aprobado |  | 631 |
| ALQ-15 | RF-38, RF-26 | Cada cambio de estado del alquiler queda en el historial con el usuario que lo hizo | Aprobado |  | 734 |
| ASE-01 | RF-31 | El administrador crea un bloque y el cliente lo ve disponible al reservar (HU-20) | Aprobado |  | 361 |
| ASE-02 | RF-31, RNF-09 | La creación de horarios valida fecha, horas, modalidad y duplicados | Aprobado |  | 486 |
| ASE-03 | RF-32 | Reservar un horario disponible deja la asesoría Pendiente y oculta el bloque (HU-21) | Aprobado |  | 625 |
| ASE-04 | RF-33 | Un bloque ya reservado muestra «El horario ya no está disponible» al segundo cliente (HU-22) | Aprobado |  | 818 |
| ASE-05 | RF-33, RNF-17 | Cuatro reservas simultáneas del mismo bloque: solo la primera se guarda | Aprobado |  | 2546 |
| ASE-06 | RF-34 | Confirmar pasa a Confirmada; cancelar libera el horario (HU-23) | Aprobado |  | 1082 |
| ASE-07 | RF-34 | Reprogramar mueve la asesoría a otro bloque libre de la misma modalidad y libera el anterior | Aprobado |  | 1629 |
| ASE-08 | RF-35 | El enlace virtual válido lo ve el cliente; un texto que no es URL se rechaza (HU-24) | Aprobado |  | 1112 |
| ASE-09 | RF-36 | La agenda diaria y semanal muestra solo asesorías confirmadas | Aprobado |  | 1156 |
| ASE-10 | RF-31 | Solo se elimina un bloque libre; uno con asesoría asociada se conserva | Aprobado |  | 719 |
| ASE-11 | RF-07, RF-32 | Un cliente no puede ver la asesoría de otro; Producción no gestiona asesorías | Aprobado |  | 673 |
| ASE-12 | RF-38, RF-34 | Cada cambio de la asesoría queda en el historial con el usuario que lo hizo | Aprobado |  | 645 |
| UNI-01 | RF-19 | El pedido avanza Solicitado → En confección → Terminado → Entregado y el cliente ve cada estado (HU-12) | Aprobado |  | 1066 |
| UNI-02 | RF-19 | El sistema no permite saltar estados ni avanzar un pedido ya entregado (HU-12) | Aprobado |  | 1140 |
| UNI-03 | RF-18 | Las tallas deben sumar la cantidad total del pedido, sin repetir ni valores inválidos | Aprobado |  | 1019 |
| UNI-04 | RF-18 | El cliente edita tallas solo mientras está Solicitado; Producción hasta que se termina | Aprobado |  | 1233 |
| UNI-05 | RF-20 | La fecha estimada de entrega la fija Producción y la ve el cliente en su pedido | Aprobado |  | 1379 |
| UNI-06 | RF-07, RF-19 | Ventas y clientes no gestionan uniformes; un cliente no ve el pedido de otro | Aprobado |  | 872 |
| UNI-07 | RF-38, RF-19 | Cada cambio del pedido de uniformes queda en el historial con el usuario que lo hizo | Aprobado |  | 672 |
| SEG-01 | RF-37 | El panel del cliente muestra cotización, alquiler, asesoría y uniformes con tipo, fecha y estado (HU-25) | Aprobado |  | 1033 |
| SEG-02 | RF-40 | Los totales del panel del administrador coinciden con la base de datos | Aprobado |  | 674 |
| SEG-03 | RF-40 | El panel del administrador cuenta las asesorías confirmadas de hoy | Aprobado |  | 564 |
| SEG-04 | RF-39 | Se envía un correo al cliente en cada cambio de estado de sus solicitudes | Omitido | No implementado: requiere configurar un servidor de correo (la tabla notificaciones existe, sin uso). | 0 |
| CAL-01 | RNF-13 | Arquitectura por capas: las páginas no contienen SQL; toda consulta vive en los controladores | Aprobado |  | 6 |
| CAL-02 | RNF-13 | Cada módulo tiene su controlador y las páginas siguen la convención de nombres acordada | Aprobado |  | 2 |
| CAL-03 | RNF-02 | Revisión de código: ninguna consulta SQL se arma con datos de la petición | Aprobado |  | 3 |
| CAL-04 | RNF-03 | Los datos escritos por usuarios se muestran escapados en todas las pantallas que los exhiben | Aprobado |  | 1293 |
| CAL-05 | RNF-07 | Las páginas principales responden en menos de 3 segundos (medición secuencial) | Aprobado |  | 656 |
| CAL-06 | RNF-07 | Carga con 20 usuarios simultáneos en el entorno de demostración | Omitido | No automatizable aquí: el servidor PHP integrado atiende de a una petición. Debe medirse en XAMPP/Apache (por ejemplo con Apache Bench o las herramientas del navegador). | 0 |
| CAL-07 | RNF-09 | Los errores de validación del registro aparecen junto al campo correspondiente | Aprobado |  | 166 |
| CAL-08 | RNF-10 | Accesibilidad básica: cada campo de formulario tiene etiqueta y las páginas declaran idioma, título y viewport | Aprobado |  | 1853 |
| CAL-09 | RNF-12 | Diseño adaptable: todas las páginas declaran viewport y no fijan anchos mayores a 360 px | Aprobado |  | 282 |
| CAL-10 | RNF-11, RNF-08, RNF-10, RNF-12 | Pruebas con navegadores reales (Chrome, Edge, Firefox), con 3 usuarios y con herramienta de accesibilidad | Omitido | Verificación manual: requiere abrir los flujos principales en los tres navegadores, la prueba de usabilidad con 3 usuarios (RNF-08), contraste 4.5:1 y vista móvil de 360 px. | 0 |
| CAL-11 | RNF-14 | Control de versiones: repositorio Git con ramas por módulo y commits entendibles | Aprobado |  | 270 |
| CAL-12 | RNF-18 | El repositorio no contiene contraseñas ni tokens: config.php está excluido | Aprobado |  | 201 |
| CAL-13 | RNF-15 | Entorno de ejecución: PHP 8.2+, MySQL 8+, extensión pdo_mysql y esquema completo | Aprobado |  | 2 |
| CAL-14 | RNF-16 | Existe un procedimiento documentado para respaldar y restaurar la base de datos | Aprobado |  | 0 |
| CAL-15 | RNF-19 | Las acciones administrativas (crear usuarios, aprobar alquileres) quedan registradas con fecha y usuario | Omitido | Parcial: las aprobaciones de alquiler quedan en historial_estados con usuario y fecha, pero no existe un registro de auditoría para crear/editar usuarios o administrar el catálogo (requisito opcional). | 252 |
| CAL-16 | RNF-20 | Interfaz en español, fechas dd/mm/aaaa y montos en colones (₡) en todas las pantallas | Aprobado |  | 1531 |
| CAL-17 | RNF-06 | Solo se solicitan los datos personales necesarios y el registro informa su uso | Aprobado |  | 38 |
| CAL-18 | RNF-09 | Errores de validación junto al campo en el resto de formularios (login, perfil, cotización, administración) | Omitido | Parcial (DEF-07): solo el registro muestra cada error junto a su campo. En los demás formularios los mensajes son específicos y en español pero salen en una lista sobre el formulario. Plan: aplicar el mismo patrón (errorCampo) a perfil y cotización primero. | 0 |
| CAL-19 | RNF-03, RNF-04 | Las páginas envían cabeceras de seguridad contra clickjacking y detección de tipo de contenido | Aprobado |  | 134 |
| CAL-20 | RF-40, RF-24, RF-31 | PHP y MySQL usan la misma zona horaria (America/Costa_Rica) para que «hoy» coincida a cualquier hora | Aprobado |  | 1531 |
