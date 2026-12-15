# Censo y proteccion de datos: entrega del 15 de diciembre de 2026

El censo solicita datos de quien responde y cantidades de habitantes. No recoge por este flujo nombres/documentos de otros adultos o menores ni informacion de salud. Cada adulto declara actuar por si mismo. El consentimiento se presta con una sola casilla al enviar; cerrar el formulario permite negarse sin afectar ingreso o servicios esenciales.

La respuesta conserva en la misma transaccion el texto exacto de autorizacion, la politica publicada, sus referencias, la declaracion, la fecha con zona horaria y los datos tecnicos del envio. La huella SHA-256 permite comprobar integridad; no es una firma digital ni acredita identidad verificada. El PDF incorpora la constancia. Los registros anteriores conservan su evidencia original, sin atribuirles nuevas autorizaciones.

El formulario exige una politica publicada integra. La decision queda vinculada a la copropiedad, inmueble y texto mostrado; vence a las dos horas y se consume al guardar. Las restricciones previas requieren revision del responsable. Los plazos de solicitudes parten de la recepcion en fecha colombiana y no se reinician al verificar identidad; se mantiene el vencimiento anterior si es mas exigente.

## Pendiente de gestion del responsable

En Documentos, generar nuevas versiones, completar canales y periodos o criterios de conservacion por base, revisar, aprobar y publicar. Las plantillas actualizadas no sustituyen automaticamente versiones publicadas ni compromisos firmados. Comunicar los cambios sustanciales antes de implementarlos. Confirmar que los contratos de proveedores y la gestion real de solicitudes e incidentes correspondan con los documentos. El cambio de software no certifica cumplimiento integral.

## Verificacion y operacion

- PHPUnit: 148 pruebas, 762 aserciones, una prueba omitida.
- Prueba HTTP en base local nueva con datos ficticios: rechazo sin autorizacion, sin desafio de sesion, inmueble de otra copropiedad y repeticion; un registro por instrumento; descarte de campos antiguos de salud y terceros; descarga de ambos PDF.
- Inspeccion visual de todas las paginas de ambos comprobantes.
- Migracion aditiva 2026-12-14-000001 aplicada primero local y luego produccion por comando PHP CLI con TLS. Produccion mantuvo 14 censos poblacionales, 10 censos de mascotas, 3 consentimientos y 13 documentos. Esquema previo guardado en writable/uploads/privacy-release, excluido de Git.
- La reversion de codigo debe conservar las columnas de evidencia. No ejecutar una eliminacion de las nuevas evidencias.

Para repetir la prueba aislada desde la raiz:

1. `php spark privacy:smoke prepare` (solo loopback; copia estructura, nunca registros).
2. `php -S 127.0.0.1:8098 -t public build/privacy-smoke-router.php`.
3. `python tests/smoke/privacy_http.py`.
4. `php spark privacy:smoke verify`.

La base de prueba y los artefactos quedan locales para inspeccion; no hay limpieza destructiva automatica. Las pruebas de estructura clonada no sustituyen las restricciones del motor en produccion.

## Base normativa consultada

Ley 1581 de 2012, en particular autorizacion informada y consultable, derechos y tramite de consultas/reclamos: https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=49981

Decreto 1074 de 2015, capitulo 25, politica, prueba de autorizacion, conservacion y responsabilidad demostrada: https://www.cancilleria.gov.co/sites/default/files/Normograma/docs/decreto_1074_2015_pr025.htm
