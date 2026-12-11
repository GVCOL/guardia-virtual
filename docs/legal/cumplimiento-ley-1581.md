# Matriz de cumplimiento: Ley 1581 de 2012 y Decreto 1074 de 2015
Estado: BORRADOR, no publicar hasta revisión legal

Nota: no es asesoría legal. Es una lista de lo que entiendo que exige la ley, con el estado real en este proyecto. Los números de artículos deben confirmarse. [VALIDAR CON ABOGADO.]

Estado: Cumple = ya está en el código o en los procedimientos. Parcial = falta un dato o una decisión. Pendiente = no se puede resolver con código.

| Requisito | Norma | Estado | Dónde / qué falta |
|---|---|---|---|
| Autorización previa, expresa e informada | Ley 1581, art. 9 | Cumple | Casilla obligatoria en el cotizador y en las reseñas; el formulario no se envía sin ella |
| Prueba de la autorización | Ley 1581, art. 9; Decreto 1074 | Cumple | Tabla `consents`: fecha, versión, hash SHA-256 del texto, hash de la IP |
| Informar finalidad, derechos, carácter voluntario y quién es el responsable con su contacto | Ley 1581, art. 12 | Parcial | Aviso junto a cada formulario con todo eso y el correo de contacto (`NEXT_PUBLIC_CONTACT_EMAIL`). Falta definir ese correo y los datos de la empresa |
| Política de tratamiento publicada, en lenguaje claro | Decreto 1074, art. 2.2.2.25.3.1 | Parcial | `politica-tratamiento-datos.md`, completa pero en borrador; faltan datos de la empresa y revisión |
| Aviso de privacidad | Decreto 1074, arts. 2.2.2.25.3.2 y 2.2.2.25.3.3 | Parcial | `aviso-privacidad.md`, borrador |
| Derechos del titular (conocer, actualizar, rectificar, suprimir, revocar, acceder gratis) | Ley 1581, art. 8 | Cumple | Política; `bin/subject-request.php` con export o delete (la exportación incluye estado y notas de seguimiento); rectificación manual por procedimiento |
| Atender consultas (10 + 5 días hábiles) y reclamos (15 + 8) | Ley 1581, arts. 14 y 15 | Cumple | `procedimiento-derechos-titular.md` y el manual interno |
| No recoger datos sensibles ni de menores | Ley 1581, arts. 5 a 7 | Cumple | No se piden; la política lo dice |
| Finalidad y minimización | Ley 1581, art. 4 | Cumple | Solo nombre, correo, teléfono, municipio y detalle; cada dato tiene su finalidad en la política |
| Seguridad y confidencialidad | Ley 1581, arts. 4 y 17 | Cumple | HTTPS, IP en hash, acceso al panel con contraseña, bloqueo y sesiones cortas, copias cifradas |
| Conservación limitada y eliminación | Ley 1581, arts. 4 y 17 | Cumple | Purga automática a 12 meses; contador 120 días. Falta confirmar que el plazo es adecuado |
| Manual interno de políticas y procedimientos | Ley 1581, art. 17, lit. k | Parcial | `manual-interno-datos.md`, borrador; falta designar a la persona responsable |
| Reportar incidentes de seguridad a la SIC | Ley 1581, art. 17, lit. n | Parcial | Procedimiento en el manual; falta confirmar plazo y canal |
| Contrato o condiciones con encargados (transmisión) | Decreto 1074, art. 2.2.2.25.5.2 | Pendiente | Revisar las condiciones de Latinoamérica Hosting, Cloudflare, el correo y las copias |
| Transferencia internacional (servidor en Alemania) | Ley 1581, art. 26 | Pendiente | Decisión legal. Mitigación: el aviso del formulario informa que los datos quedan en Alemania |
| Registro Nacional de Bases de Datos | Ley 1581, art. 25; Decreto 090 de 2018 | Pendiente | Entiendo que solo obliga a empresas por encima de cierto monto de activos; confirmar si aplica |
| Cookies | (sin norma específica; aplica la ley si hay datos personales) | Cumple | El sitio no usa cookies. Solo `localStorage` con la selección no personal del cotizador |
| Contador de visitas | Ley 1581 (si fuera dato personal) | Parcial | Sin IP, sal aleatoria diaria que se borra, sin cruce con cotizaciones, respeta No rastrear. Apagado por defecto. Falta confirmar que no es dato personal |

## Antes de abrir el sitio al público con datos reales

1. Completar los datos de la empresa en la política, el aviso y el manual, y definir `NEXT_PUBLIC_CONTACT_EMAIL`.
2. Quitar las marcas de borrador solo después de que un abogado revise los textos. El build rechaza una política con marcas, a propósito.
3. Resolver los puntos "Pendiente" de la tabla.
4. Para un prototipo sin datos reales de personas, el sitio puede probarse con la política de prueba (`apps/web/scripts/build-quoter.mjs`).
