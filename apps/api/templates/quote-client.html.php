<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Tu cotización de cámaras de seguridad</title></head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif;color:#222222;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;"><tr><td align="center" style="padding:16px;">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;padding:24px;">
<tr><td style="font-size:16px;line-height:24px;">
<p style="margin:0 0 12px;">Hola <?= $e($v['firstName']) ?>,</p>
<p style="margin:0 0 12px;">Gracias por cotizar con <?= $e($v['company']) ?>. Este es el resumen de tu cotización de cámaras de seguridad.</p>
<ul style="margin:0 0 16px;padding-left:20px;">
<li>Tipo de lugar: <?= $e($v['property']) ?> en <?= $e($v['municipio']) ?></li>
<li>Zonas: <?= $e($v['zones']) ?></li>
<li>Cantidad de cámaras: <?= $e($v['cameras']) ?></li>
<li>Nivel: <?= $e($v['level']) ?></li>
</ul>
<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;margin:0 0 12px;">
<?php foreach ($v['rows'] as $row): ?>
<tr><td style="border-bottom:1px solid #dddddd;"><?= $e($row['label']) ?></td><td align="right" style="border-bottom:1px solid #dddddd;"><?= $e($row['amount']) ?></td></tr>
<?php endforeach; ?>
<tr><td style="font-weight:bold;">Total estimado</td><td align="right" style="font-weight:bold;"><?= $e($v['total']) ?></td></tr>
</table>
<?php if ($v['hasPdf']): ?>
<p style="margin:0 0 8px;">Adjuntamos tu cotización en PDF.</p>
<?php endif; ?>
<p style="margin:0 0 8px;">La instalación está incluida. Este valor es un estimado en pesos colombianos (COP).</p>
<?php if ($v['validUntil'] !== ''): ?>
<p style="margin:0 0 8px;"><?php if ($v['priceDate'] !== ''): ?>Precios del <?= $e($v['priceDate']) ?>. <?php endif; ?>Válida hasta <?= $e($v['validUntil']) ?>.</p>
<?php endif; ?>
<p style="margin:0 0 12px;">Los precios finales se confirman tras la visita.</p>
<p style="margin:0 0 12px;">Si quieres avanzar o tienes preguntas, responde a este correo y te contactamos.</p>
<p style="margin:0 0 12px;">Más información en <a href="<?= $e($v['site']) ?>"><?= $e($v['site']) ?></a></p>
<p style="margin:16px 0 0;font-size:12px;line-height:18px;color:#666666;">Responsable del tratamiento de tus datos: <?= $e($v['company']) ?>. Usamos tus datos solo para atender esta cotización.<?php if ($v['privacyEmail'] !== null): ?> Para ejercer tus derechos escribe a <?= $e($v['privacyEmail']) ?>.<?php endif; ?></p>
</td></tr></table></td></tr></table>
</body>
</html>
