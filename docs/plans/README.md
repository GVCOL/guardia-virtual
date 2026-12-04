# Planes de implementación

Spec: [`../design/2026-12-04-arquitectura-design.md`](../design/2026-12-04-arquitectura-design.md)

Cada plan entrega software que funciona por sí solo. Se ejecutan en orden.

| # | Plan | Entrega | Depende de |
|---|---|---|---|
| 00 | [Base del proyecto](2026-12-04-00-foundation.md) | Repo listo, CI, commits con convención, sitio vacío desplegado en el hosting, borradores legales | Nada |
| 01 | [Sitio de presentación](2026-12-04-01-showcase-site.md) | Portada, productos, servicios, proyectos, nosotros, contacto, SEO. **Lo que esperan los clientes.** | 00 |
| 02 | [Cotizador de cámaras](2026-12-04-02-camera-quoter.md) | `/cotizar`, API PHP, base de datos, correo, WhatsApp, política de datos, backups | 00, 01 |
| 03 | [PDF y vista de cotizaciones](2026-12-04-03-pdf-and-admin.md) | PDF adjunto, vista de solo lectura para los dueños, derechos del titular, retención | 02 |

Fuera de estos planes, por falta de datos o por ser otra fase:
- **Cotizador de internet satelital:** plan nuevo cuando el usuario entregue planes, velocidades y reglas de precio. Mientras tanto muestra "Próximamente".
- **E-commerce (fase 3):** se diseña aparte.

## Datos que el usuario debe entregar (bloquean el lanzamiento, no el desarrollo)

1. Dominio y acceso al panel del hosting (plan 00, tarea 1).
2. Fotos reales de instalaciones y productos, y textos de "Nosotros" (plan 01).
3. Catálogo real: nombre, categoría, especificaciones y precio (plan 01).
4. Reglas de precio reales de cámaras (plan 02). Hasta entonces los precios son de relleno y el build de producción se niega a publicarlos.
5. Número de WhatsApp y correos de los dueños (plan 02).
6. Revisión de un abogado de la política de tratamiento de datos (plan 02, lanzamiento).
