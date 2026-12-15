# Seguimiento de compromisos · Implementación del programa de tratamiento de datos personales

| | |
|---|---|
| **Cliente** | [Nombre de la copropiedad] |
| **Reunión de arranque** | 14/12/2026 |
| **Fecha de inicio del plan** | ☐ por confirmar en la reunión |
| **Meta de cobertura** | ☐ por confirmar (propuesta: 80 % de las unidades con decisión vigente) |
| **Responsable operativo (copropiedad)** | ☐ nombre · cargo · horario |
| **Consultor Cycloid** | [Nombre del consultor] · [correo] · [teléfono] |
| **Fuente de verdad** | Pestaña **Implementación** del módulo en censo. Este documento registra lo acordado con el cliente; si una fecha cambia en el módulo, se actualiza aquí y se anota en la bitácora (sección 7). |

**Alcance de la cobertura:** la meta por unidades es operativa y no constituye un umbral de cumplimiento legal ni acredita autorizaciones de todos los habitantes. Cada tratamiento requiere su propio fundamento y evidencia.

**Cómo marcar el estado:** ✅ cumplido · 🟢 a tiempo (falta más de una semana) · 🟡 vence en 7 días o menos · 🔴 vencido · ⬜ sin iniciar.

---

## 1. Decisiones de la reunión de arranque

Con estas respuestas se programa el plan en el módulo durante la reunión y se marca el primer hito (reunión de arranque) con su evidencia.

| # | Decisión | Acuerdo | Estado |
|---|---|---|---|
| 1 | Fecha de inicio del plan | | ⬜ |
| 2 | Meta de cobertura (propuesta: 80 %) | | ⬜ |
| 3 | Responsable operativo de la copropiedad | | ⬜ |
| 4 | Fecha de la sesión del consejo que aprueba los documentos | | ⬜ |
| 5 | Canales para socializar (circular, cartelera, asamblea, grupos) | | ⬜ |
| 6 | Guardas que tendrán usuario de portería (uno por guarda, no compartido) | | ⬜ |
| 7 | Quién envía la información de la sección 3 y en qué fecha | | ⬜ |
| 8 | Fecha de la próxima sesión de seguimiento | | ⬜ |

**Supuestos internos por confirmar con el cliente:** la administración marca sus hitos y los del consejo; Cycloid programa y reabre hitos; el cierre es el día 90.

---

## 2. Lo que Cycloid Talent se compromete a entregar

| Entregable | Detalle | Hito relacionado | Estado |
|---|---|---|---|
| Módulo habilitado | Instrumento de tratamiento de datos personales activo para la copropiedad. | `arranque_habilitado` | ⬜ |
| Siete documentos maestros | Generados desde el inventario real de la copropiedad, versionados y sellados con huella SHA-256: Política, Aviso de privacidad, Autorización, Consultas y reclamos, Manual de seguridad, Compromiso de confidencialidad, Acuerdo con Encargados. | `doc_generados`, `doc_portal`, `doc_todos` | ⬜ |
| Portal de residentes | Firma desde el celular con QR o enlace, código por correo, decisión por finalidad, firma y constancia en PDF. Validado de punta a punta con la administración. | `hab_portal_probado` | ⬜ |
| Correo habilitado | Envío de códigos y constancias, con el proveedor registrado como Encargado y acuerdo vigente. | `hab_correo` | ⬜ |
| Vista de portería | Estado de cada apartamento (al día / pendiente / debe actualizar) y QR del portal, sin nombres ni decisiones. | `hab_vigilancia` | ⬜ |
| Plan y semáforo | Plan de 90 días en seis fases dentro de la pestaña Implementación, con semáforo y bitácora. | `arranque_reunion` | ⬜ |
| Informe final | Cobertura, documentos vigentes y recomendaciones. | `cierre_informe` | ⬜ |
| Acta de entrega | Recibo a satisfacción por el consejo. | `cierre_acta` | ⬜ |

---

## 3. Lo que necesitamos de la copropiedad

Lo que no se tenga el día de la reunión se puede enviar en la primera semana. Solo se incluyen tratamientos que existan de verdad: si no hay biometría o las cámaras no graban, los documentos no lo incluyen.

| Información | Qué se pide | Quién la envía | Fecha compromiso | Recibido |
|---|---|---|---|---|
| Identidad | Razón social, NIT, dirección, correo y teléfono de privacidad. | | | ⬜ |
| Responsable operativo | Nombre, cargo y horario de atención a los titulares. | | | ⬜ |
| Estructura del conjunto | Torres, pisos y apartamentos por piso, o rango de casas. | | | ⬜ |
| Cámaras | Si graban, cuántos días guardan y qué zonas cubren. | | | ⬜ |
| Control de acceso | Si usan huella o rostro, y la alternativa sin biometría. | | | ⬜ |
| Proveedores | Vigilancia, software contable, TI y nube, con contrato y representante. | | | ⬜ |
| Archivo físico | Dónde está y quién custodia las llaves y los préstamos. | | | ⬜ |
| Incidentes | Canal para reportar pérdidas o accesos indebidos. | | | ⬜ |

---

## 4. Plan de 90 días: hitos

- **23 hitos:** 17 se cumplen solos cuando el sistema registra el avance; 6 son **manuales** y se marcan con evidencia verificable (número de acta, fecha, folio).
- Las fechas se calculan desde la fecha de inicio y se pueden mover hito por hito en el módulo.
- La columna **Fecha ref.** supone inicio el **14/12/2026**; si se acuerda otra fecha, actualizarla.
- Las fases se traslapan a propósito: mientras se preparan los documentos ya se pueden cargar las unidades.

### Fase 0 · Arranque (día 0 a 7)

| Hito | Responsable | Tipo | Día | Fecha ref. | Fecha real | Evidencia | Estado |
|---|---|---|---|---|---|---|---|
| Reunión de arranque | Cycloid | **Manual** | 0 | 14/12/2026 | | | ⬜ |
| Módulo habilitado | Cycloid | Auto | 0 | 14/12/2026 | | | ⬜ |
| Responsable operativo designado | Administración | Auto | 7 | 21/12/2026 | | | ⬜ |

### Fase 1 · Diagnóstico (día 7 a 14)

| Hito | Responsable | Tipo | Día | Fecha ref. | Fecha real | Evidencia | Estado |
|---|---|---|---|---|---|---|---|
| Resumen del programa completo (identidad, dirección, canal de privacidad) | Cycloid | Auto | 7 | 21/12/2026 | | | ⬜ |
| Inventario de bases y finalidades | Cycloid | Auto | 14 | 28/12/2026 | | | ⬜ |
| Terceros clasificados (Encargado, Responsable o sin tratamiento) | Cycloid | Auto | 14 | 28/12/2026 | | | ⬜ |

### Fase 2 · Documentos (día 21 a 30)

| Hito | Responsable | Tipo | Día | Fecha ref. | Fecha real | Evidencia | Estado |
|---|---|---|---|---|---|---|---|
| Siete documentos generados | Cycloid | Auto | 21 | 04/01/2027 | | | ⬜ |
| Aprobación del consejo (acta) | Consejo | **Manual** | 28 | 11/01/2027 | | | ⬜ |
| Política, Aviso y Autorización publicados (habilitan el portal) | Cycloid | Auto | 30 | 13/01/2027 | | | ⬜ |
| Siete documentos publicados | Cycloid | Auto | 30 | 13/01/2027 | | | ⬜ |

### Fase 3 · Habilitación (día 14 a 37)

| Hito | Responsable | Tipo | Día | Fecha ref. | Fecha real | Evidencia | Estado |
|---|---|---|---|---|---|---|---|
| Unidades habitacionales configuradas | Administración | Auto | 14 | 28/12/2026 | | | ⬜ |
| Correo habilitado (proveedor como Encargado con acuerdo vigente) | Cycloid | Auto | 33 | 16/01/2027 | | | ⬜ |
| Usuarios de vigilancia creados (uno por guarda) | Administración | Auto | 33 | 16/01/2027 | | | ⬜ |
| Portal validado de punta a punta con la administración | Cycloid | **Manual** | 35 | 18/01/2027 | | | ⬜ |
| Compromisos de confidencialidad de los guardas firmados | Vigilancia | Auto | 37 | 20/01/2027 | | | ⬜ |

### Fase 4 · Socialización (día 37 a 70)

| Hito | Responsable | Tipo | Día | Fecha ref. | Fecha real | Evidencia | Estado |
|---|---|---|---|---|---|---|---|
| Aviso publicado en canales (cartelera, correo, web) | Administración | Auto | 37 | 20/01/2027 | | | ⬜ |
| Circular o asamblea informativa con enlace o QR | Administración | **Manual** | 38 | 21/01/2027 | | | ⬜ |
| Cobertura del 25 % | Vigilancia | Auto | 45 | 28/01/2027 | | | ⬜ |
| Cobertura del 50 % | Vigilancia | Auto | 56 | 08/02/2027 | | | ⬜ |
| Meta de cobertura acordada | Administración | Auto | 70 | 22/02/2027 | | | ⬜ |

### Fase 5 · Cierre (día 77 a 90)

| Hito | Responsable | Tipo | Día | Fecha ref. | Fecha real | Evidencia | Estado |
|---|---|---|---|---|---|---|---|
| Primer control de seguridad registrado | Administración | Auto | 77 | 01/03/2027 | | | ⬜ |
| Informe final entregado | Cycloid | **Manual** | 84 | 08/03/2027 | | | ⬜ |
| Acta de entrega y recibo | Consejo | **Manual** | 90 | 14/03/2027 | | | ⬜ |

---

## 5. Reglas acordadas para operar el plan

- **Hitos manuales:** los marca quien es responsable, siempre con una evidencia verificable (número de acta, fecha, folio). Todo queda en la bitácora del módulo.
- **Reabrir un hito:** solo Cycloid, con motivo escrito.
- **Firma de residentes:** la decisión es individual. Cada adulto firma por sí mismo y la administración no registra decisiones en nombre de nadie.
- **Portería:** cada guarda tiene usuario propio. Si la empresa de vigilancia es externa, se registra como tercero y cada guarda firma un compromiso de confidencialidad.
- **Documentos:** se publican en orden (primero Política y Aviso, luego Autorización y los demás). Cualquier cambio crea una versión nueva y la anterior se conserva.
- **Derechos de los titulares:** consultas en 10 días hábiles y reclamos en 15.

## 6. Roles y accesos

| Rol | Qué hace | Qué ve |
|---|---|---|
| Cycloid Talent | Configura el programa, genera los documentos y programa el plan. | Todo el módulo, para acompañar. |
| Administración | Opera el programa, atiende las solicitudes y marca sus hitos. | Todo lo de su conjunto. |
| Consejo y comité | Aprueban los documentos y hacen seguimiento. | Consulta, sin editar. |
| Vigilancia | Orienta a los residentes y muestra el QR. | Solo el estado de cada apartamento. |
| Residentes | Deciden y ejercen sus derechos. | Su propia decisión y su constancia. |

## 7. Bitácora de seguimiento

| Fecha | Sesión / evento | Acuerdos o cambios (fechas movidas, hitos cumplidos, pendientes) | Responsable del siguiente paso |
|---|---|---|---|
| 14/12/2026 | Reunión de arranque | | |
| | | | |
