# Planes de implementación

Spec: [`../design/2026-12-04-arquitectura-design.md`](../design/2026-12-04-arquitectura-design.md)

Cada plan entrega software que funciona por sí solo. Se ejecutan en orden.

| # | Plan | Entrega | Depende de |
|---|---|---|---|
| 00 | [Base del proyecto](2026-12-04-00-foundation.md) | Repo listo, CI, commits con convención, sitio vacío desplegado en el hosting, borradores legales | Nada |
| 01 | [Sitio de presentación](2026-12-04-01-showcase-site.md) | Portada, productos, servicios, proyectos, nosotros, contacto, SEO. **Lo que esperan los clientes.** | 00 |
| 02 | [Cotizador de cámaras](2026-12-04-02-camera-quoter.md) | `/cotizar`, API PHP, base de datos, correo, WhatsApp, política de datos, backups | 00, 01 |
| 03 | [PDF y vista de cotizaciones](2026-12-04-03-pdf-and-admin.md) | PDF adjunto, vista de solo lectura para los dueños, derechos del titular, retención | 02 |
| 04 | [Precios de mercado diarios](2026-12-06-04-market-prices.md) | Los dueños publican cada día los precios del mercado desde el panel; el cotizador y el servidor calculan con la última publicación. Diseño: [`../design/2026-12-06-precios-de-mercado-design.md`](../design/2026-12-06-precios-de-mercado-design.md) | 02, 03 |

Fuera de estos planes, por falta de datos o por ser otra fase:
- **Cotizador de internet satelital:** plan nuevo cuando el usuario entregue planes, velocidades y reglas de precio. Mientras tanto muestra "Próximamente".
- **E-commerce (fase 3):** se diseña aparte.

## Datos que el usuario debe entregar (bloquean el lanzamiento, no el desarrollo)

1. Dominio y acceso al panel del hosting (plan 00, tarea 1).
2. Fotos reales de instalaciones y productos, y textos de "Nosotros" (plan 01).
3. Catálogo real: nombre, categoría, especificaciones y precio (plan 01).
4. Reglas de precio reales de cámaras (plan 02 y plan 04): instalación por nivel, margen mínimo y días de vigencia. Los precios de cámaras y grabadores los publican los dueños cada día (plan 04). Hasta entonces los valores son de relleno y el build de producción se niega a publicarlos.
5. Número de WhatsApp y correos de los dueños (plan 02).
6. Revisión de un abogado de la política de tratamiento de datos (plan 02, lanzamiento).
