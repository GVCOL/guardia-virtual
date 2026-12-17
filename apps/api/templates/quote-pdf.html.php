<?php
/** @var array<string, mixed> $v @var Closure $e */
/** @var \Guardia\Api\Pdf\CompanyContact $c */
$c = $v['contact'];
// Datos fijos de las cotizaciones de Guardia Virtual (iguales a las cotizaciones manuales).
$nit = '98538626-7';
$bank = 'Cuenta de ahorros Bancolombia 462-536043-10';
// Marca de agua: logo ya aclarado (7 %) junto al logo del encabezado; si falta, se omite.
$watermark = dirname((string) $v['logo']) . '/watermark.jpg';
$hasWatermark = is_file($watermark);
// 573028557777 -> +57 302 855 7777; cualquier otro formato se imprime tal cual.
$phone = static fn (string $p): string => preg_match('/^57(\d{3})(\d{3})(\d{4})$/D', $p, $m) === 1
    ? "+57 {$m[1]} {$m[2]} {$m[3]}" : $p;
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Cotización Guardia Virtual</title>
<style>
@page { margin: 34pt 40pt 40pt 40pt; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1b1f; line-height: 1.3;<?php if ($hasWatermark) : ?> background-image: url('<?= $e($watermark) ?>'); background-repeat: no-repeat; background-position: -40pt -34pt; background-size: 612pt 792pt;<?php endif; ?> }
table { width: 100%; border-collapse: collapse; }
.head td { vertical-align: top; }
.head .doc { text-align: right; }
.doc .kicker { font-size: 8pt; letter-spacing: 2pt; color: #5c403f; }
.doc .title { font-size: 17pt; font-weight: bold; color: #9e001f; margin: 2pt 0; }
.doc .meta { font-size: 8.5pt; color: #5c403f; }
.rule { border-top: 3pt solid #c8102e; margin: 6pt 0 8pt 0; height: 0; }
.addressee { margin-bottom: 8pt; }
.addressee .label { font-size: 8pt; color: #5c403f; letter-spacing: 1pt; }
.addressee .name { font-size: 12pt; font-weight: bold; }
.intro { text-align: justify; margin: 4pt 0; font-size: 8.6pt; }
.pitch { text-align: justify; margin: 4pt 0 6pt 0; padding: 4pt 8pt; font-size: 8.6pt; border-left: 3pt solid #c8102e; background: #f7f6fa; }
h2 { font-size: 8.5pt; letter-spacing: 1.5pt; color: #9e001f; text-transform: uppercase; margin: 8pt 0 3pt 0; }
.details th { width: 16%; text-align: left; font-size: 8pt; color: #5c403f; padding: 4pt 6pt; border-bottom: 1pt solid #e5bdbb; }
.details td { width: 34%; padding: 4pt 6pt; border-bottom: 1pt solid #e5bdbb; }
.items th { text-align: left; background: #1a1b1f; color: #ffffff; font-size: 8.5pt; padding: 6pt; letter-spacing: 0.5pt; }
.items td { padding: 5pt 6pt; border-bottom: 1pt solid #e5bdbb; }
.items tr { page-break-inside: avoid; }
td.amount, th.amount { text-align: right; }
.total { margin-top: 8pt; background: #c8102e; color: #ffffff; padding: 8pt 12pt; font-size: 13pt; page-break-inside: avoid; }
.total span { float: right; font-weight: bold; }
.note { margin-top: 8pt; padding: 6pt 8pt; border: 1pt solid #e5bdbb; font-size: 8.8pt; page-break-inside: avoid; }
.terms { margin-top: 4pt; page-break-inside: avoid; }
.terms td { width: 50%; vertical-align: top; padding: 6pt 8pt; border: 1pt solid #e5bdbb; font-size: 9pt; }
.terms .t { font-size: 8pt; letter-spacing: 1pt; color: #5c403f; }
.terms .v { font-size: 10.5pt; font-weight: bold; margin-top: 2pt; }
.footer { margin-top: 8pt; padding-top: 6pt; border-top: 1pt solid #e5bdbb; font-size: 8.5pt; color: #5c403f; page-break-inside: avoid; }
.footer strong { color: #1a1b1f; }
</style></head><body>
<table class="head"><tr>
<td style="width:52%"><img src="<?= $e($v['logo']) ?>" alt="Guardia Virtual" style="width:150pt"></td>
<td class="doc">
<div class="kicker">DOCUMENTO</div>
<div class="title">COTIZACIÓN</div>
<div class="meta">Fecha: <?= $e($v['issued']) ?><?php if ($v['reference'] !== '') : ?><br>Referencia: <?= $e($v['reference']) ?><?php endif; ?><br>NIT: <?= $e($nit) ?></div>
</td></tr></table>
<div class="rule"></div>

<div class="addressee">
<div class="label">SEÑORES</div>
<div class="name"><?= $e($v['name']) ?></div>
<div><?= $e($v['municipio']) ?>, Antioquia</div>
</div>

<div class="intro">Cordial saludo:<br>
<strong>GUARDIA VIRTUAL</strong> es una empresa especializada en la prestación de todo tipo de servicios tecnológicos,
con un equipo humano experto en electrónica, electricidad, domótica, automatización, informática, redes de datos y
computación. Garantizamos la utilización de equipos y accesorios de la mejor calidad en todos nuestros procesos,
gracias a convenios con las mejores marcas y proveedores en tecnología.</div>
<div class="pitch">Contamos con más de 20 años de trayectoria en el mercado y con una exitosa experiencia destacada por nuestros
clientes gracias a nuestro <strong>SENTIDO DE LA RESPONSABILIDAD</strong>, con lo que buscamos ofrecer un servicio de
<strong>CALIDAD CON TODA SEGURIDAD</strong>.</div>

<h2>Cotización de cámaras de seguridad</h2>
<table class="details">
<tr><th>Inmueble</th><td><?= $e($v['property']) ?></td><th>Cámaras</th><td><?= $e($v['cameras']) ?></td></tr>
<tr><th>Zonas</th><td><?= $e($v['zones']) ?></td><th>Nivel</th><td><?= $e($v['level']) ?></td></tr>
</table>

<?php if ($v['rows'] !== null) : ?>
<table class="items" style="margin-top:10pt">
<thead><tr><th>Concepto</th><th class="amount">Valor estimado</th></tr></thead>
<tbody>
<?php foreach ($v['rows'] as $r) : ?>
<tr><td><?= $e($r['label']) ?></td><td class="amount"><?= $e($r['amount']) ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

<div class="total">Total estimado <span><?= $e($v['total']) ?> COP</span></div>

<div class="note">
<strong>La instalación está incluida.</strong> Este valor es un estimado, no una oferta en firme; el precio final se
confirma tras una visita técnica. <?php if (($v['priceDate'] ?? '') !== '') : ?>Precios del <?= $e($v['priceDate']) ?>. <?php endif; ?>Vigencia del estimado: <?= $e($v['validityDays']) ?> días, hasta el <?= $e($v['validUntil']) ?>.
</div>

<h2>Condiciones</h2>
<table class="terms"><tr>
<td><div class="t">GARANTÍA</div><div class="v">Un año</div></td>
<td><div class="t">FORMA DE PAGO</div><div class="v">50% al iniciar y 50% al entregar</div><div style="margin-top:3pt"><?= $e($bank) ?></div></td>
</tr></table>

<div class="footer">
<strong><?= $e($c->name) ?></strong> &middot; Teléfono: <?= $e($phone($c->phone)) ?> &middot; WhatsApp: <?= $e($phone($c->whatsapp)) ?> &middot; Correo: <?= $e($c->email) ?><br>
Cobertura: Antioquia.
</div>
</body></html>
