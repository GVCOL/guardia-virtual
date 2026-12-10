<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Historial de precios</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header>
<h1>Historial de precios</h1>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<p><a href="./">Cotizaciones</a> | <a href="./?a=prices">Precios del día</a> | <a href="./?a=reviews">Reseñas</a> | <a href="./?a=prices_history">Historial de precios</a></p>
<table>
<thead><tr><th>Fecha (UTC)</th><th>Publicó</th><th>Nota</th><th></th></tr></thead>
<tbody>
<?php foreach ($v['rows'] as $r) { ?>
<tr><td><?= $e($r['when']) ?></td><td><?= $e($r['who']) ?></td><td><?= $e($r['note']) ?></td><td><a href="./?a=price_detail&amp;id=<?= $e($r['id']) ?>">Ver detalle</a></td></tr>
<?php } ?>
</tbody>
</table>
<?php if ($v['rows'] === []) { ?><p>Todavía no se ha publicado ningún precio.</p><?php } ?>
</main>
</body>
</html>
