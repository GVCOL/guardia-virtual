<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Precios del día</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header>
<h1>Precios del día</h1>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<p><a href="./">Cotizaciones</a> | <a href="./?a=prices">Precios del día</a> | <a href="./?a=reviews">Reseñas</a> | <a href="./?a=prices_history">Historial de precios</a></p>
<p>Escriba el costo del proveedor, el descuento y al menos <?= $e($v['min']) ?> precios de mercado de hoy (con su fuente: enlace https o texto). Los precios se escriben en pesos, por ejemplo 1.200.000.</p>
<?php if ($v['errorCount'] > 0) { ?><p class="error" role="alert">Hay <?= $e($v['errorCount']) ?> dato(s) por corregir; están marcados abajo.</p><?php } ?>
<form method="post" action="./?a=prices">
<input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>">
<?php foreach ($v['rows'] as $r) { ?>
<fieldset>
<legend><?= $e($r['label']) ?></legend>
<label>Costo del proveedor (pesos) <input type="text" name="cost[<?= $e($r['key']) ?>]" value="<?= $e($r['cost']) ?>" maxlength="40" inputmode="numeric"></label>
<?php if ($r['costError'] !== '') { ?><p class="error"><?= $e($r['costError']) ?></p><?php } ?>
<label>Descuento sobre el promedio de mercado (%) <input type="text" name="discount[<?= $e($r['key']) ?>]" value="<?= $e($r['discount']) ?>" maxlength="2" inputmode="numeric"></label>
<?php if ($r['discountError'] !== '') { ?><p class="error"><?= $e($r['discountError']) ?></p><?php } ?>
<?php if ($r['refsError'] !== '') { ?><p class="error"><?= $e($r['refsError']) ?></p><?php } ?>
<table>
<thead><tr><th>Precio de mercado</th><th>Fuente (enlace https o texto)</th></tr></thead>
<tbody>
<?php foreach ($r['refs'] as $ref) { ?>
<tr>
<td><input type="text" name="ref[<?= $e($r['key']) ?>][<?= $e($ref['i']) ?>][price]" value="<?= $e($ref['price']) ?>" maxlength="40" inputmode="numeric" aria-label="<?= $e($r['label']) ?>, precio de referencia <?= $e($ref['i'] + 1) ?>"><?php if ($ref['priceError'] !== '') { ?><span class="error"><?= $e($ref['priceError']) ?></span><?php } ?></td>
<td><input type="text" name="ref[<?= $e($r['key']) ?>][<?= $e($ref['i']) ?>][source]" value="<?= $e($ref['source']) ?>" maxlength="300" aria-label="<?= $e($r['label']) ?>, fuente <?= $e($ref['i'] + 1) ?>"><?php if ($ref['sourceError'] !== '') { ?><span class="error"><?= $e($ref['sourceError']) ?></span><?php } ?></td>
</tr>
<?php } ?>
</tbody>
</table>
</fieldset>
<?php } ?>
<button type="submit">Ver vista previa</button>
</form>
</main>
</body>
</html>
