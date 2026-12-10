<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Vista previa de precios</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header>
<h1>Vista previa de precios</h1>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<p><a href="./">Cotizaciones</a> | <a href="./?a=prices">Precios del día</a> | <a href="./?a=reviews">Reseñas</a> | <a href="./?a=prices_history">Historial de precios</a></p>
<p>Revise antes de publicar. Todavía no se ha guardado nada.</p>
<?php if ($v['warnings'] !== []) { ?>
<div class="error" role="alert"><p>Advertencias:</p><ul>
<?php foreach ($v['warnings'] as $w) { ?><li><?= $e($w) ?></li><?php } ?>
</ul></div>
<?php } ?>
<table>
<thead><tr><th>Partida</th><th>Referencias</th><th>Promedio de mercado</th><th>Descuento</th><th>Costo proveedor</th><th>Precio al cliente</th></tr></thead>
<tbody>
<?php foreach ($v['rows'] as $r) { ?>
<tr><td><?= $e($r['label']) ?></td><td><?= $e($r['count']) ?></td><td><?= $e($r['reference']) ?></td><td><?= $e($r['discount']) ?> %</td><td><?= $e($r['cost']) ?></td><td><?= $e($r['unit']) ?><?php if ($r['floor']) { ?> (se aplicó el piso de costo más margen)<?php } ?></td></tr>
<?php } ?>
</tbody>
</table>
<form method="post" action="./?a=prices_publish">
<input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>">
<?php foreach ($v['hidden'] as $h) { ?><input type="hidden" name="<?= $e($h['name']) ?>" value="<?= $e($h['value']) ?>">
<?php } ?>
<?php if ($v['needConfirm']) { ?><label><input type="checkbox" name="confirm" value="1"> Entiendo las advertencias y quiero publicar</label>
<?php } ?>
<button type="submit">Publicar precios</button>
</form>
<p><a href="./?a=prices">Volver a corregir</a></p>
</main>
</body>
</html>
