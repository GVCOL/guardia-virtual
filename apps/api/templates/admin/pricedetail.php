<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Detalle de precios</title><link rel="stylesheet" href="admin.css"></head>
<body>
<?php $active = 'history'; $title = 'Detalle de precios'; require __DIR__ . '/_header.php'; ?>
<p>Publicado el <?= $e($v['when']) ?> (UTC) por <?= $e($v['who']) ?>.<?php if ($v['note'] !== '') { ?> Nota: <?= $e($v['note']) ?><?php } ?></p>
<?php foreach ($v['items'] as $it) { ?>
<h2><?= $e($it['label']) ?></h2>
<p>Costo proveedor <?= $e($it['cost']) ?> | Descuento <?= $e($it['discount']) ?> % | Promedio de mercado <?= $e($it['reference']) ?> | Precio al cliente <?= $e($it['unit']) ?><?php if ($it['floor']) { ?> (se aplicó el piso)<?php } ?></p>
<ul>
<?php foreach ($it['refs'] as $r) { ?><li><?= $e($r['price']) ?> - <?= $e($r['source']) ?></li>
<?php } ?>
</ul>
<?php } ?>
</main>
</body>
</html>
