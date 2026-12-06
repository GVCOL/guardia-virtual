# Precios de mercado diarios en el cotizador — Diseño

Estado: flujo base APROBADO por el usuario (2026-12-06). La consulta automática de la sección 5.9 queda como fase posterior, pendiente de confirmar. Fecha: 2026-12-06. Complementa `2026-12-04-arquitectura-design.md` y `docs/plans/2026-12-04-02-camera-quoter.md`.

## 1. Intención y por qué

Hoy los dueños cotizan a mano: buscan en Google varias opciones del mercado el día de la cotización, las promedian y cobran por debajo de ese promedio. Pueden hacerlo porque compran a un proveedor aparte y cobran la mano de obra de forma que les deja precio menor que el mercado.

Se quiere que el cotizador automático haga lo mismo: que el precio que ve el cliente parta del promedio de mercado del día, con un descuento que fijan los dueños. Los dueños revisan el mercado a diario y cargan esos precios en el sistema; el cotizador los usa durante el día.

Hoy los precios son valores fijos en `packages/pricing/rules/cameras.json` (de relleno, `placeholder: true`), compilados dentro del sitio. Cambiar un precio exige un commit y un despliegue, y los dueños no editan contenido.

## 2. Metas, no-metas y anti-metas

**Metas**
- Los dueños publican los precios del día desde el panel que ya tienen, sin tocar el repositorio.
- El precio al cliente = promedio de las referencias de mercado menos un descuento, con un piso que protege la ganancia.
- Cada cotización queda ligada a los precios con los que se calculó, para poder explicarla después.
- Sin costo de infraestructura y sin dependencias de terceros.

**No-metas (por ahora)**
- Búsqueda automática de precios en tiendas o en Google en esta primera entrega. Se estudia como fase posterior (sección 5.9), solo con una API oficial.
- Mostrar al cliente el promedio de mercado ni "ahorro estimado".
- Catálogo de productos específicos: se trabaja con categorías genéricas hasta que los dueños definan los productos.
- Precios de internet satelital (siguen "Próximamente").

**Anti-metas** (fallaría aunque funcione técnicamente)
- Publicar un precio mal digitado sin que nadie lo note.
- Cotizar por debajo del costo del proveedor.
- Cotizar con precios viejos sin avisar.
- Exponer al público el costo del proveedor, el descuento o las fuentes.
- Que el precio que ve el cliente y el que calcula el servidor difieran.

## 3. Restricciones

- Hosting compartido, sin SSH, PHP 8.3, MariaDB. Costo extra: cero.
- El sitio es estático; el precio en vivo se calcula en el navegador y se recalcula siempre en el servidor (misma lógica en TypeScript y PHP, probada con los mismos casos).
- La CSP del panel de los dueños es `default-src 'none'; style-src 'self'`: **no hay JavaScript en el panel**. Todo formulario es del servidor.
- La CSP del sitio permite `connect-src 'self'`: el navegador puede pedir los precios al mismo dominio.
- El `.htaccess` del API hoy solo deja pasar `POST /api/quote`.
- Los precios y costos no son datos personales; igual no se exponen (ver anti-metas).

## 4. Enfoques considerados

| | Enfoque | Resultado |
|---|---|---|
| A | **Pantalla "Precios del día" en el panel de los dueños**, guardada en la base de datos | **Elegido por los dueños.** Todo en su hosting, con validación al anotar y registro de quién cambió qué. Es lo que más trabajo lleva. |
| B | Hoja de Google Sheets que el sitio lee una vez al día | Descartado: depende de una cuenta externa y un error de digitación llega directo al precio. |
| C | Editar un archivo del repositorio cada día | Descartado: exige commit y despliegue diarios; los dueños no editan contenido. |
| D | Búsqueda automática en tiendas | Rastrear páginas: descartado. Usar una API oficial como respaldo cuando no haya precios del día: fase posterior (sección 5.9). |

## 5. Diseño

### 5.1 Qué es fijo y qué es diario

- **Fijo (en `cameras.json`, cambia por commit y rara vez):** mano de obra de instalación por cámara y nivel, multiplicador por tipo de inmueble, cámaras sugeridas por zona, límites, y los parámetros nuevos de la sección 5.7.
- **Diario (en la base de datos, lo publican los dueños):** por cada **partida**, las referencias de mercado, el costo del proveedor y el descuento.

**Partidas** (tu llamado: son las que el cálculo actual ya usa; se renombran cuando se definan los productos): `camara_basico`, `camara_estandar`, `camara_premium`, `grabador_basico`, `grabador_estandar`, `grabador_premium`. Reemplazan a `cameraUnitCop` y `recorderBaseCop` del JSON.

### 5.2 Cálculo (aritmética entera, igual en TS y PHP)

Por partida: `referencia = promedio redondeado de los precios de mercado`. `precioDescuento = piso(referencia * (100 - descuentoPct) / 100)`. `piso = techo(costoProveedor * (100 + margenMinimoPct) / 100)`. **`precioUnitario = max(precioDescuento, piso)`.** El resto del cálculo no cambia: cámaras + instalación, multiplicador del inmueble, grabador, total redondeado hacia arriba a múltiplos de 1.000.

### 5.3 Fotos de precios (snapshots)

Cada publicación crea una "foto" inmutable. "Vigente" es la última publicada.

- `price_snapshots`: `id`, `created_at`, `admin_id`, `note` opcional.
- `price_items`: `snapshot_id`, `item_key`, `reference_cop`, `cost_cop`, `discount_pct`, `unit_cop` (el precio unitario ya calculado).
- `price_references`: `snapshot_id`, `item_key`, `price_cop`, `source` (texto o URL https, hasta 255 caracteres, se muestra como texto escapado, nunca como HTML).
- `quotes.snapshot_id` (nuevo, anulable para cotizaciones anteriores). `rules_version` se mantiene (versión del JSON fijo).

Migraciones nuevas, solo agregan (compatibles con el código anterior).

### 5.4 Pantalla de los dueños (panel `/api/admin/`)

Tres acciones nuevas, todas con la sesión, el token CSRF y los encabezados del panel que ya existen, y sin JavaScript:

1. **`prices`** (formulario). Para cada partida: costo del proveedor, descuento % y **5 casillas** de referencias (precio + fuente). Arranca prellenada con los valores de la foto vigente (costos y descuentos; las referencias vacías, porque son del día).
2. **`prices` (paso de vista previa, POST).** El servidor valida y muestra por partida: promedio, precio unitario resultante, si se aplicó el piso, y advertencias. Nada se guarda todavía.
3. **`prices_publish` (POST).** Guarda la foto en una transacción. Requiere marcar una casilla de confirmación si hubo advertencias.
4. **`prices_history`** lista las últimas 30 fotos; el detalle muestra referencias, fuentes, costos y quién publicó (auditoría).

**Validaciones** (en el servidor): las 6 partidas completas; mínimo 3 referencias por partida; enteros positivos en pesos con tope razonable; descuento entre 0 y 50; costo mayor que 0; URL de fuente solo `https` o texto. **Advertencia (no bloquea):** una referencia a más de 40 % de la mediana de su partida, un precio unitario que cambia más de 15 % frente a la foto anterior, o un precio donde se aplicó el piso.

### 5.5 Lectura pública de precios

`GET /api/prices` devuelve `{ snapshotId, publishedAt, items: { camara_basico: unitCop, ... } }`. **Solo los precios unitarios.** Nunca costos, descuentos, referencias ni fuentes. Responde 503 `prices_unavailable` si no hay foto, y `Cache-Control: no-store`. Mismas comprobaciones de origen que `/api/quote`, y el `.htaccess` del API pasa a permitir `GET prices`.

### 5.6 Flujo del cotizador

1. Al abrir `/cotizar/`, el navegador pide `/api/prices` y calcula el precio en vivo con esos valores.
2. Al enviar, manda también el `snapshotId` que vio. El servidor recalcula con esa foto si es la vigente o lo fue en las últimas 24 horas (para que nadie quede a mitad de cotización cuando los dueños actualicen). Si es más vieja, responde 409 `prices_changed` con los precios nuevos y el navegador los muestra.
3. La cotización guarda `snapshot_id`. El correo y el PDF dicen "Precios del [fecha]. Válida hasta [fecha]" (3 días desde la cotización; tu llamado, configurable).
4. **Precios viejos o ausentes:** si la foto vigente tiene más de 3 días, o `/api/prices` falla, el cotizador no calcula. Muestra "Los precios se están actualizando" y ofrece contacto por WhatsApp con las acciones de respaldo que ya existen. No se guarda ninguna cotización en ese estado (tu llamado, más simple que cotizar "por confirmar").

`QuotePdf` hoy compara `rules_version`; pasará a recalcular el desglose con la foto de la cotización.

### 5.7 Parámetros nuevos en `cameras.json`

`margenMinimoPct`, `precioVigenteDias` (3), `cotizacionVigenciaDias` (3). Son valores de negocio que deciden los dueños; los iniciales son de relleno y `check-pricing-ready` los trata como tales.

### 5.8 Aviso diario a los dueños (incluido en la primera entrega, tu llamado)

Si a una hora fijada (por ejemplo 9:00) no hay una publicación del día, un cron diario (`bin/price-reminder.php`) envía un correo a los dueños con el enlace al panel. Usa el mismo envío de correo ya probado y no cuesta nada. Es la protección más barata contra el caso "no hay precios".

### 5.9 Consulta automática como respaldo (fase posterior, a confirmar)

Idea del usuario: si no hay precios vigentes, el sistema consulta internet por su cuenta y los compara y promedia con la última actualización de los dueños.

Lo investigado: la API de búsqueda de Google (Custom Search JSON) está cerrada a clientes nuevos y termina el 2027-01-01, y devuelve páginas, no precios. Mercado Libre tiene una API oficial de búsqueda de publicaciones (sitio de Colombia: `MCO`), gratuita pero con aplicación registrada y token; sus condiciones de uso para comparar precios y la migración de endpoints en curso NO están verificadas. No se rastrean páginas web.

Si se construye, con estas salvaguardas (el precio automático nunca debe ser peor que no tener precio):
- Se ejecuta por cron una vez al día solo cuando no hay publicación vigente, y guarda una foto marcada `source = 'auto'`.
- Por partida, una consulta definida por los dueños (por ejemplo texto y rango de precio razonable), mínimo 5 resultados, descartando el 20 % más alto y el 20 % más bajo.
- El resultado se acota a ±15 % frente a la última foto de los dueños; si queda fuera, se descarta y no se publica nada.
- Vence a los 7 días como máximo; después el cotizador vuelve al aviso con WhatsApp.
- Las cotizaciones hechas con una foto automática quedan marcadas y el correo a los dueños lo dice, además del correo diario de la sección 5.8.
- Nunca reemplaza costos ni descuento: solo la parte de mercado; el piso de ganancia sigue vigente.

Depende de tener definidos los productos (sin ellos no hay consultas que escribir) y de que los dueños registren una aplicación gratuita en Mercado Libre y verifiquen sus condiciones. Por eso queda como un plan aparte, después del flujo base.

### 5.10 Lanzamiento

Antes de encender el cotizador debe existir al menos una foto real publicada. Se añade al checklist de lanzamiento del cotizador. El cotizador sigue apagado por defecto.

## 6. Pruebas

- Casos compartidos (`fixtures`) con foto de precios: el mismo resultado en TypeScript y PHP, incluida la aplicación del piso y el redondeo.
- PHPUnit contra MariaDB (ya está en CI): publicación, validaciones, vista previa sin guardar, historial, `GET /api/prices` sin datos sensibles, 409 por foto vieja, 503 sin foto.
- Playwright: el cotizador pide los precios (simulados), muestra el aviso con precios viejos y maneja el 409.
- La prueba de escape del panel y la de CSRF cubren los formularios nuevos.

## 7. Lo que queda al constructor

El HTML y los textos exactos de las pantallas, los nombres de las columnas e índices, el orden de las migraciones, el formato del mensaje de error de cada validación y cómo se redondea el promedio (se propone al entero más cercano). También verificar que el respaldo cifrado (`SqlDumper`) incluya las tablas nuevas.

## 8. Cifras que decide el negocio (no son del código)

Descuento % por partida, margen mínimo sobre el costo, días de vigencia de los precios y de la cotización, y los nombres definitivos de las partidas cuando se conozcan los productos. Mientras tanto se usan valores de relleno marcados como tales, y el cotizador no se enciende con ellos.
