<?php
/** @var array<string, mixed> $v @var Closure $e */
/** @var \Guardia\Api\Pdf\CompanyContact $c */
$c = $v['contact'];
// Datos fijos de las cotizaciones de Guardia Virtual (iguales a las cotizaciones manuales).
$nit = '98538626-7';
$bank = 'Ahorros Bancolombia 462-536043-10';
// "17/12/2026" -> "17 de diciembre de 2026" y "17.12.2026" (como las cotizaciones manuales).
$months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$parts = explode('/', (string) $v['issued']);
$day = (int) ($parts[0] ?? 0);
$month = (int) ($parts[1] ?? 0);
$year = (int) ($parts[2] ?? 0);
$longDate = isset($months[$month]) ? "$day de {$months[$month]} de $year" : (string) $v['issued'];
$numDate = $month >= 1 && $month <= 12 ? sprintf('%02d.%02d.%04d', $day, $month, $year) : (string) $v['issued'];
// Fondo: logo ya aclarado, del tamaño de la hoja; si falta, se omite.
$watermark = dirname((string) $v['logo']) . '/watermark.jpg';
$hasWatermark = is_file($watermark);
// 573028557777 -> +57 302 855 7777; cualquier otro formato se imprime tal cual.
$phone = static fn (string $p): string => preg_match('/^57(\d{3})(\d{3})(\d{4})$/D', $p, $m) === 1
    ? "+57 {$m[1]} {$m[2]} {$m[3]}" : $p;
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Cotización Guardia Virtual</title>
<style>
@page { margin: 40pt 50pt 36pt 50pt; }
body { font-family: 'DejaVu Serif', serif; font-size: 9.5pt; color: #1c1c1c; line-height: 1.4;<?php if ($hasWatermark) : ?> background-image: url('<?= $e($watermark) ?>'); background-repeat: no-repeat; background-position: -50pt -40pt; background-size: 612pt 792pt;<?php endif; ?> }
table { width: 100%; border-collapse: collapse; }
.sans { font-family: 'DejaVu Sans', sans-serif; }
.r { text-align: right; }
.small { font-size: 7.8pt; color: #444; }
.lines td { padding: 7pt 2pt; border-bottom: 0.6pt solid #9a9a9a; vertical-align: top; }
.lines th { font-family: 'DejaVu Sans', sans-serif; font-size: 7.5pt; font-weight: bold; text-align: left; padding: 5pt 2pt; border-top: 1.2pt solid #1c1c1c; border-bottom: 1.2pt solid #1c1c1c; text-transform: uppercase; }
.lines th.r { text-align: right; }
.terms td { padding: 4pt 0; vertical-align: top; }
.terms td.k { width: 28%; font-size: 7.5pt; color: #666; text-transform: uppercase; }
.terms td.val { font-weight: bold; font-size: 9.8pt; }
</style></head><body>
<table><tr>
<td style="vertical-align:top"><img src="<?= $e($v['logo']) ?>" alt="Guardia Virtual" style="width:140pt"></td>
<td class="r sans" style="vertical-align:top; font-size:8.5pt; color:#444">Medellín, <?= $e($longDate) ?><br>NIT: <?= $e($nit) ?><?php if ($v['reference'] !== '') : ?><br>Ref. <?= $e($v['reference']) ?><?php endif; ?></td>
</tr></table>
<div style="border-top:2.2pt solid #c8102e; margin:9pt 0 12pt 0"></div>

<div style="font-size:19pt; font-weight:bold; margin-bottom:10pt">Cotización <?= $e($numDate) ?></div>
<div style="margin-bottom:10pt">Señores:<br><strong style="font-size:11.5pt"><?= $e($v['name']) ?></strong><br><?= $e($v['municipio']) ?>, Antioquia</div>

<p style="margin:0 0 12pt 0">Cordial saludo:<br>Esta es la cotización estimada de cámaras de seguridad que solicitó en guardiavirtual.co.</p>

<table class="lines">
<tr><th>Concepto</th><th style="width:8%; text-align:center">Nº</th><th class="r" style="width:24%">Valor estimado</th></tr>
<?php if ($v['rows'] !== null) : $i = 0; foreach ($v['rows'] as $r) : $i++; ?>
<tr>
<td><?= $e($r['label']) ?><?php if ($i === 1) : ?><br><span class="small"><?= $e($v['cameras']) ?> cámaras, nivel <?= $e($v['level']) ?>, <?= $e(mb_strtolower((string) $v['property'], 'UTF-8')) ?>. Zonas: <?= $e($v['zones']) ?>.</span><?php endif; ?></td>
<td class="sans" style="text-align:center; font-size:8.5pt"><?= $e($i === 1 ? $v['cameras'] : '1') ?></td>
<td class="r sans" style="font-size:8.8pt"><?= $e($r['amount']) ?></td>
</tr>
<?php endforeach; endif; ?>
<tr><td colspan="2" class="r sans" style="border-bottom:1.2pt solid #1c1c1c; border-top:1.2pt solid #1c1c1c; font-weight:bold; font-size:9pt; padding:8pt 6pt">Total estimado</td><td class="r sans" style="border-bottom:1.2pt solid #1c1c1c; border-top:1.2pt solid #1c1c1c; font-weight:bold; font-size:12pt; color:#9e001f; padding:8pt 2pt"><?= $e($v['total']) ?> COP</td></tr>
</table>
<p class="small" style="margin:6pt 0 14pt 0"><strong>La instalación está incluida.</strong> Este valor es un estimado, no una oferta en firme; el precio final se confirma tras una visita técnica. <?php if (($v['priceDate'] ?? '') !== '') : ?>Precios del <?= $e($v['priceDate']) ?>. <?php endif; ?>Vigencia del estimado: <?= $e($v['validityDays']) ?> días, hasta el <?= $e($v['validUntil']) ?>.</p>

<table class="terms sans">
<tr><td class="k">Garantía</td><td class="val">Un año</td></tr>
<tr><td class="k">Forma de pago</td><td class="val">50% al iniciar y 50% al entregar</td></tr>
<tr><td class="k">Cuenta</td><td class="val"><?= $e($bank) ?></td></tr>
</table>

<div style="border-top:0.6pt solid #9a9a9a; margin-top:14pt; padding-top:5pt" class="small sans"><strong><?= $e($c->name) ?></strong> &middot; <?php if ($c->phone === $c->whatsapp) : ?>Tel. y WhatsApp <?= $e($phone($c->phone)) ?><?php else : ?>Tel. <?= $e($phone($c->phone)) ?> &middot; WhatsApp <?= $e($phone($c->whatsapp)) ?><?php endif; ?> &middot; <?= $e($c->email) ?> &middot; Cobertura: Antioquia</div>
</body></html>
