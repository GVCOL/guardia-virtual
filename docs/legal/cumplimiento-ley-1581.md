# Matriz de cumplimiento: Ley 1581 de 2012 y Decreto 1074 de 2015
Estado: actualizada el 2026-12-11, tras la revisión legal informada por los propietarios.

Nota: lista de lo que entendemos que exige la ley, con el estado real en este proyecto. Los números de artículos son de memoria; confirmar los que se citen en documentos oficiales.

Estado: Cumple = ya está en el código o en los procedimientos. Parcial = falta un dato o una decisión. Pendiente = no se puede resolver con código.

| Requisito | Norma | Estado | Dónde / qué falta |
|---|---|---|---|
| Autorización previa, expresa e informada | Ley 1581, art. 9 | Cumple | Casilla obligatoria en el cotizador y en las reseñas; el formulario no se envía sin ella |
| Prueba de la autorización | Ley 1581, art. 9; Decreto 1074 | Cumple | Tabla `consents`: fecha, versión, hash SHA-256 del texto, hash de la IP |
| Informar finalidad, derechos, carácter voluntario y quién es el responsable con su contacto | Ley 1581, art. 12 | Cumple | Aviso junto a cada formulario con todo eso y el correo de contacto. Al construir el sitio hay que definir `NEXT_PUBLIC_CONTACT_EMAIL=guardiavirtual.co@gmail.com` |
| Política de tratamiento publicada, en lenguaje claro | Decreto 1074, art. 2.2.2.25.3.1 | Cumple | `politica-tratamiento-datos.md`, versión `2026-12-11-573ca0b8`; falta agregarla a `policy_versions` en `config.php` al desplegar |
| Aviso de privacidad | Decreto 1074, arts. 2.2.2.25.3.2 y 2.2.2.25.3.3 | Cumple | `aviso-privacidad.md` |
| Derechos del titular (conocer, actualizar, rectificar, suprimir, revocar, acceder gratis) | Ley 1581, art. 8 | Cumple | Política; `bin/subject-request.php` con export o delete (la exportación incluye estado y notas de seguimiento); rectificación manual por procedimiento |
| Atender consultas (10 + 5 días hábiles) y reclamos (15 + 8) | Ley 1581, arts. 14 y 15 | Cumple | `procedimiento-derechos-titular.md` y el manual interno |
| No recoger datos sensibles ni de menores | Ley 1581, arts. 5 a 7 | Cumple | No se piden; la política lo dice |
| Finalidad y minimización | Ley 1581, art. 4 | Cumple | Solo nombre, correo, teléfono, municipio y detalle; cada dato tiene su finalidad en la política |
| Seguridad y confidencialidad | Ley 1581, arts. 4 y 17 | Cumple | HTTPS, IP en hash, acceso al panel con contraseña, bloqueo y sesiones cortas, copias cifradas |
| Conservación limitada y eliminación | Ley 1581, arts. 4 y 17 | Cumple | Purga automática a 12 meses; contador 120 días. Falta confirmar que el plazo es adecuado |
| Manual interno de políticas y procedimientos | Ley 1581, art. 17, lit. k | Cumple | `manual-interno-datos.md`; responsables designados: los representantes legales |
| Reportar incidentes de seguridad a la SIC | Ley 1581, art. 17, lit. n | Cumple | Procedimiento en el manual. Antes de un reporte real, confirmar plazo y canal vigentes de la SIC |
| Contrato o condiciones con encargados (transmisión) | Decreto 1074, art. 2.2.2.25.5.2 | Pendiente | Revisar las condiciones de Latinoamérica Hosting, Cloudflare, el correo y las copias |
| Transferencia internacional (servidor en Alemania) | Ley 1581, art. 26 | Cumple | La política y el aviso del formulario informan que los datos quedan en Alemania. Pendiente solo confirmar con el hosting el país real del servidor |
| Registro Nacional de Bases de Datos | Ley 1581, art. 25; Decreto 090 de 2018 | Pendiente | Entiendo que solo obliga a empresas por encima de cierto monto de activos; confirmar si aplica |
| Cookies | (sin norma específica; aplica la ley si hay datos personales) | Cumple | El sitio no usa cookies. Solo `localStorage` con la selección no personal del cotizador |
| Contador de visitas | Ley 1581 (si fuera dato personal) | Cumple | Sin IP, sal aleatoria diaria que se borra, sin cruce con cotizaciones, respeta No rastrear; descrito en la sección 14 de la política. Se activa con la variable `NEXT_PUBLIC_HITS_ENABLED=true` |

## Antes de abrir el sitio al público con datos reales

1. Archivar en `docs/legal/` el concepto escrito del abogado.
2. Agregar la versión de la política a `policy_versions` en `config.php`: `pnpm --filter @guardia/web policy:entry` con `POLICY_EFFECTIVE_DATE` igual a la fecha del despliegue.
3. Definir las variables del repositorio: `NEXT_PUBLIC_CONTACT_EMAIL`, `POLICY_EFFECTIVE_DATE` y `NEXT_PUBLIC_HITS_ENABLED=true`.
4. Resolver los puntos "Pendiente" de la tabla: contrato o condiciones con los proveedores, y confirmar si deben inscribirse en el Registro Nacional de Bases de Datos.
5. Configurar las copias de seguridad (`docs/decisions/2026-12-11-copias-de-seguridad.md`) y, solo entonces, mencionarlas en la política.
6. Crear el buzón de envío y configurar SPF, DKIM y DMARC (`docs/launch-checklist-quoter.md`).
