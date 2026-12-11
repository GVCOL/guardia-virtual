# Guardia Virtual — Diseño de arquitectura (Fase base)

Estado: BORRADOR para aprobación (revisión 2). Fecha: 2026-12-04.

Cambios de la revisión 2: portada limpia con botón "Cotizar" en el menú, cotizador en página propia con primer filtro (cámaras o internet), instalación incluida en la cotización, cobertura solo en Antioquia, sin emojis, convención de commits y propuesta de repositorios (secciones 12 a 14).

## 1. Intención y por qué

Guardia Virtual vende e instala cámaras de seguridad e internet satelital. Los dueños hacen todo ellos mismos (instalación, compras, cotizaciones), con precios bajos y cámaras de buena calidad. Ya hay clientes esperando ver una página.

Se construye un sitio web que:
1. **Muestra lo que ofrecen** (productos, servicios, proyectos, nosotros, contacto).
2. Tiene un **cotizador automático** con dos opciones (cámaras e internet satelital) que envía la cotización por correo y/o WhatsApp. La instalación va incluida en la cotización.
3. **Cumple la ley colombiana de protección de datos** desde el primer día.
4. Corre en el **hosting que el dueño ya paga** (plan H1, $90.000 COP/año), sin costos extra.

El e-commerce (carrito, pagos con Wompi, pedidos) queda para una fase posterior, pero la arquitectura no debe impedirlo.

## 2. Metas, no-metas y anti-metas

**Metas**
- Sitio público rápido, en español, con la identidad del mockup (Tailwind, Inter, rojo de marca).
- Portada limpia que muestra lo que ofrecen, con el botón "Cotizar" siempre visible en el menú.
- Cotizador en su propia página (`/cotizar`) con un primer filtro: cámaras de seguridad o internet satelital. Es un asistente de 4 pasos (inmueble, zonas, nivel, resumen) con botones "Continuar" y "Atrás", valores por defecto inteligentes, precio en vivo desde el paso de zonas y datos de contacto solo en el resumen. Meta: pocos clics hasta ver el precio estimado: con `/cotizar/?tipo=camaras` (enlace desde las páginas de cámaras) el precio aparece tras 3 clics; desde `/cotizar/` sin parámetros, tras 5. La maqueta aprobada (asistente por pasos) prevalece sobre la meta anterior de 3 clics.
- Visual cuidado e interactivo: animaciones y fotos reales. **Sin emojis** en el sitio.
- Cobertura inicial solo en Antioquia.
- Datos personales protegidos, con consentimiento registrado y respaldos propios.
- Costo extra de infraestructura: cero.
- Que el sitio no se caiga y sea fácil de mantener por una sola persona.

**No-metas (por ahora)**
- E-commerce, carrito, pagos, pedidos, facturación.
- Cuentas de clientes.
- Reseñas con moderación, modo oscuro, cotización para constructoras.
- Panel de administración para los dueños.
- Envío automático de WhatsApp por API de Meta.

**Anti-metas** (fallaría aunque funcione técnicamente)
- Recoger datos personales sin autorización y política publicadas.
- Confiar en un precio calculado solo en el navegador.
- Una dependencia de pago o un servicio gratis que se pause y deje el cotizador caído.
- Un diseño que obligue a rehacer el sitio para agregar e-commerce.

## 3. Restricciones

- **Hosting (plan H1):** panel de control, 10 GB NVMe, 500 GB de tráfico/mes, 2 CPU y 4 GB RAM garantizados, 10 cuentas de correo, 2 bases de datos, 1 dominio, WordPress + 400 apps, LiteSpeed, Imunify360, copias de seguridad, SSL gratis. **No tiene "Node.js App"**, así que no puede ejecutar Next.js con servidor.
- Los dueños no editan contenido: lo hace el desarrollador (decisión del usuario).
- Cobertura solo en Antioquia. Fuera de Antioquia el cotizador avisa y ofrece contacto por WhatsApp (decisión mía, a confirmar).
- La instalación siempre viene incluida en el precio de la cotización.
- Los planes, precios y reglas del internet satelital los define el usuario más adelante. Mientras tanto, el cotizador de internet muestra "Próximamente".
- Presupuesto de infraestructura: lo que ya paga el dueño.
- Ley 1581 de 2012 y reglamentarios (autorización previa, política de tratamiento, aviso de privacidad, canal de reclamos, medidas de seguridad, transferencia internacional). Validar con un abogado.
- Mockup de Stitch como referencia visual (carpeta `stitch_guardia_virtual_security_landing_page`, `DESIGN.md` incluidos).

## 4. Enfoques considerados

| | Enfoque | Resultado |
|---|---|---|
| A | WordPress + WooCommerce en el hosting | Descartado: el usuario no lo quiere y el cotizador sería un plugin a medida. |
| B | **Next.js estático + backend PHP/MySQL en el hosting** | **Elegido.** |
| C | Next.js en Vercel + Supabase | Descartado: Vercel Hobby es solo para uso no comercial, Supabase gratis pausa proyectos inactivos y no incluye backups, y los datos quedarían fuera de Colombia. |
| D | Next.js en Cloudflare gratis (OpenNext) | Descartado por ahora: riesgo de compatibilidad con PDF y otras APIs de Node. |
| E | VPS propio con Docker | Descartado: costo extra y carga de administración. |

**Por qué B:** usa lo que ya se paga, mantiene React/Next/Tailwind para el sitio, deja los datos en el hosting (posiblemente en Colombia, por confirmar) y mantiene el costo en cero.

**Lo que B sacrifica:** funciones de servidor de Next (server actions, middleware, ISR, optimización de imágenes en vivo); la lógica de precios se escribe una vez en un JSON y se valida en PHP; al llegar el e-commerce habrá que mover el backend a un servidor real (el sitio y los componentes se conservan).

## 5. Arquitectura

```
Navegador ─► Hosting H1 (LiteSpeed)
              ├─ /           archivos estáticos generados por Next.js
              └─ /api/*.php  backend PHP
                              ├─ valida y recalcula precio (reglas JSON)
                              ├─ guarda en MySQL (quotes, consents)
                              ├─ envía correo por SMTP de cuenta propia (cliente + dueños)
                              └─ (fase 2) genera PDF
GitHub ─► GitHub Actions ─► build de Next ─► SFTP/FTPS al hosting
Cron del hosting ─► mysqldump cifrado ─► almacenamiento externo
```

**Contrato de API del cotizador** (se mantiene estable aunque el backend cambie de lugar):
`POST /api/quote` con JSON `{ kind: 'cameras' | 'internet', details{...}, municipio, contact{name,email,phone}, consent{accepted, policyVersion}, turnstileToken }` → `{ ok, quoteId, estimate }`. Para `cameras`, `details` lleva `{ property, zones[], cameras, level }`. Para `internet`, `details` se define cuando el usuario entregue los planes. `municipio` debe pertenecer a Antioquia.

## 6. Stack

| Capa | Elección |
|---|---|
| Sitio | Next.js (App Router, `output: 'export'`), TypeScript estricto, React |
| Estilos | Tailwind CSS, tokens del `DESIGN.md`; solo modo claro al inicio |
| Contenido | JSON/MDX en el repositorio (productos, servicios, proyectos) |
| Cotizador | Componente React por pasos, React Hook Form + Zod, reglas de precio en JSON compartido |
| Backend | PHP 8.x, scripts pequeños, consultas preparadas, validación de entrada, límite de peticiones |
| Base de datos | MySQL/MariaDB del plan |
| Correo | Cuenta propia del dominio vía SMTP, con SPF y DKIM |
| Anti-spam | Cloudflare Turnstile |
| PDF (fase 2) | Dompdf o TCPDF |
| WhatsApp | Enlace `wa.me` con resumen y aviso a los dueños |
| Pruebas | Vitest, Playwright (flujo completo del cotizador) |
| CI/CD | GitHub Actions: build, pruebas, despliegue por SFTP/FTPS |
| Monitoreo | Monitor de disponibilidad gratuito; registros del backend sin datos personales |
| Analítica | Sin cookies (Plausible o Umami) o ninguna al inicio |

## 7. Datos y cumplimiento

**Tablas mínimas**
- `consents`: id, fecha, versión de la política, hash del texto aceptado, hash de IP.
- `quotes`: id, fecha, tipo de inmueble, zonas (JSON), cantidad de cámaras, nivel, estimado, versión de reglas de precio, nombre, correo, teléfono, id de consentimiento.

**Medidas**
- Casilla de autorización obligatoria, enlazada a la política de tratamiento y al aviso de privacidad.
- Canal de consultas y reclamos visible (correo dedicado).
- Retención limitada: propuesta de 12 meses y borrado automático (a validar con un abogado).
- Datos mínimos: no se pide cédula ni dirección en el cotizador.
- TLS, secretos fuera del repositorio, acceso a la base restringido.
- Backups: los del hosting, más un `mysqldump` cifrado fuera del hosting, con prueba de restauración documentada.
- Confirmar con el proveedor la ubicación de los servidores. Si están fuera de Colombia, la política debe cubrir la transferencia internacional.

## 8. Fases

0. **Base:** repositorio, CI/CD, dominio y correo, política de datos y textos legales, porte de tokens de diseño.
1. **Mostrar:** inicio (limpio, con botón "Cotizar"), productos (catálogo), ficha de producto, servicios, proyectos, nosotros, contacto. Página `/cotizar` con el filtro inicial y el cotizador de cámaras, con envío por correo y WhatsApp. El cotizador de internet muestra "Próximamente" hasta tener planes y precios. Secciones sin datos reales muestran un banner "Próximamente".
2. **Cotizador completo:** PDF adjunto, vista de cotizaciones guardadas para los dueños, borrado por retención.
3. **E-commerce (futuro):** backend en servidor real, carrito, Wompi, pedidos. Se diseña aparte.

## 9. Riesgos

- Capacidades del hosting sin confirmar (ver sección 10).
- Los precios reales y las reglas de cotización aún no existen.
- Duplicar la lógica de precios entre cliente y servidor.
- Imunify360 puede bloquear peticiones legítimas.
- Moverse a un backend real en la fase 3.

## 10. Verificaciones pendientes del hosting

| Qué | Si falla |
|---|---|
| Acceso SFTP o FTPS | Despliegue manual o panel de archivos |
| Tareas cron | Backup con un script PHP protegido por token, llamado desde GitHub Actions |
| Versión de PHP 8.1 o superior | Ajustar librerías o pedir el cambio al proveedor |
| Ubicación de los servidores | Cubrirlo en la política de datos |
| SMTP de las cuentas de correo | Usar el servicio de correo local del hosting con SPF/DKIM |
| Tipo de base de datos (MySQL/MariaDB) | Ajustar sintaxis SQL |

## 11. Pendiente para quien construya

- Esquema final de reglas de precio (con los dueños).
- Redacción final de la política de datos (con abogado).
- Estructura del repositorio y convenciones.
- Elección entre Dompdf y TCPDF.
- Planes, velocidades, precios y reglas del cotizador de internet (los entrega el usuario).

## 12. Experiencia de cotización

```
Portada ──[Cotizar]──► /cotizar
                         │ paso 0: ¿Cámaras o Internet?   (1 clic)
                         ├─ Cámaras: tipo ─► zonas ─► nivel (preelegido) ─► precio en vivo
                         └─ Internet: Próximamente (flujo por definir)
                                       ▼
                    "Enviarme esta cotización" ─► datos + autorización ─► correo y WhatsApp
```

- Al terminar una cotización se ofrece sumar la otra opción con un clic (idea mía, a confirmar).
- Los planes se muestran con "desde $X" y un clic abre el cotizador con ese plan preelegido.
- Sin emojis: iconografía lineal, animaciones sutiles y fotos reales de instalaciones. Las maquetas aprobadas están en `.superpowers/brainstorm/` (no versionar).

## 13. Convenciones de trabajo

- **Commits:** Conventional Commits en inglés (`feat`, `fix`, `refactor`, `docs`, `chore`, `test`, `style`, `perf`, `build`, `ci`). Descripción corta, en imperativo, sin punto final. Ejemplo: `feat(quote): add camera zone selector`.
- Una sola idea por commit. Ramas cortas y fusionadas a `main`.
- Agregar `.superpowers/` y `.env*` al `.gitignore`.

## 14. Repositorios (propuesta, pendiente de elegir)

**Decidido:** un monorepo `GVCOL/guardia-virtual` (https://github.com/GVCOL/guardia-virtual), con pnpm workspaces y alcance de paquetes `@guardia/*`:

```
apps/web/             @guardia/web      Next.js (export estático)
apps/api/             @guardia/api      PHP (endpoints, correo, PDF)
packages/pricing/     @guardia/pricing  reglas de precio en JSON + tipos + casos de prueba compartidos
ops/                                    scripts de backup y despliegue (sin secretos)
docs/                                   diseño (docs/design), planes (docs/plans), legal (docs/legal)
```

El contenido (catálogo, servicios, proyectos) vive dentro de `apps/web/content`. Se separa en `@guardia/content` solo si hace falta.

Los planes de implementación por fase están en `docs/plans/`.
