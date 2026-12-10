<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Detalle de precios</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header>
<h1>Detalle de precios</h1>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<p><a href="./">Cotizaciones</a> | <a href="./?a=prices">Precios del día</a> | <a href="./?a=reviews">Reseñas</a> | <a href="./?a=prices_history">Historial de precios</a></p>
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
