<?php
/** @var array<string, mixed> $v @var Closure $e */
/** @var \Guardia\Api\Pdf\CompanyContact $c */
$c = $v['contact'];
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Cotización Guardia Virtual</title>
<style>
@page { margin: 36pt 42pt; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1a1b1f; }
.header { border-bottom: 3pt solid #c8102e; padding-bottom: 8pt; margin-bottom: 14pt; }
.header img { width: 190pt; }
h1 { font-size: 16pt; color: #9e001f; margin: 0 0 4pt 0; }
.muted { color: #5c403f; font-size: 9pt; }
table { width: 100%; border-collapse: collapse; margin-top: 8pt; }
th { text-align: left; background: #efedf3; color: #5c403f; font-size: 9pt; padding: 6pt; }
td { padding: 6pt; border-bottom: 1pt solid #e5bdbb; }
tr { page-break-inside: avoid; }
td.amount, th.amount { text-align: right; }
.total { margin-top: 12pt; background: #c8102e; color: #ffffff; padding: 10pt 12pt; font-size: 14pt; page-break-inside: avoid; }
.total span { float: right; font-weight: bold; }
.note { margin-top: 12pt; padding: 8pt; background: #f4f3f8; page-break-inside: avoid; }
.footer { margin-top: 16pt; font-size: 9pt; color: #5c403f; page-break-inside: avoid; }
</style></head><body>
<div class="header"><img src="<?= $e($v['logo']) ?>" alt="Guardia Virtual"></div>
<h1>Cotización de cámaras de seguridad</h1>
<div class="muted">Fecha: <?= $e($v['issued']) ?><?php if ($v['reference'] !== '') : ?> &middot; Referencia: <?= $e($v['reference']) ?><?php endif; ?></div>

<table>
<tr><th style="width:30%">Cliente</th><td><?= $e($v['name']) ?></td></tr>
<tr><th>Municipio</th><td><?= $e($v['municipio']) ?></td></tr>
<tr><th>Tipo de inmueble</th><td><?= $e($v['property']) ?></td></tr>
<tr><th>Zonas</th><td><?= $e($v['zones']) ?></td></tr>
<tr><th>Cámaras</th><td><?= $e($v['cameras']) ?></td></tr>
<tr><th>Nivel</th><td><?= $e($v['level']) ?></td></tr>
</table>

<?php if ($v['rows'] !== null) : ?>
<table>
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

<div class="footer">
<strong><?= $e($c->name) ?></strong><br>
Teléfono: <?= $e($c->phone) ?><br>
WhatsApp: <?= $e($c->whatsapp) ?><br>
Correo: <?= $e($c->email) ?><br>
Cobertura: Antioquia.
</div>
</body></html>
