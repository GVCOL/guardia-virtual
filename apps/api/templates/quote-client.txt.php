Hola <?= $t($v['firstName']) ?>,

Gracias por cotizar con <?= $t($v['company']) ?>. Este es el resumen de tu cotización de cámaras de seguridad.

Tipo de lugar: <?= $t($v['property']) ?> en <?= $t($v['municipio']) ?>

Zonas: <?= $t($v['zones']) ?>

Cantidad de cámaras: <?= $t($v['cameras']) ?>

Nivel: <?= $t($v['level']) ?>


<?php foreach ($v['rows'] as $row): ?>
- <?= $t($row['label']) ?>: <?= $t($row['amount']) ?>

<?php endforeach; ?>
Total estimado: <?= $t($v['total']) ?>


<?php if ($v['hasPdf']): ?>
Adjuntamos tu cotización en PDF.

<?php endif; ?>
La instalación está incluida. Este valor es un estimado en pesos colombianos (COP).
<?php if ($v['validUntil'] !== ''): ?>
<?php if ($v['priceDate'] !== ''): ?>Precios del <?= $t($v['priceDate']) ?>. <?php endif; ?>Válida hasta <?= $t($v['validUntil']) ?>.
<?php endif; ?>
Los precios finales se confirman tras la visita.

Si quieres avanzar o tienes preguntas, responde a este correo y te contactamos.
Más información: <?= $t($v['site']) ?>


Responsable del tratamiento de tus datos: <?= $t($v['company']) ?>. Usamos tus datos solo para atender esta cotización.<?php if ($v['privacyEmail'] !== null): ?> Para ejercer tus derechos escribe a <?= $t($v['privacyEmail']) ?>.<?php endif; ?>

