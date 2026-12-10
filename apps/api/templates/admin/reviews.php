<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Reseñas</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header>
<h1>Reseñas</h1>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<p><a href="./">Cotizaciones</a> | <a href="./?a=prices">Precios del día</a> | <a href="./?a=reviews">Reseñas</a> | <a href="./?a=prices_history">Historial de precios</a></p>
<h2>Pendientes</h2>
<?php foreach ($v['pending'] as $r) { ?>
<article>
<p><strong><?= $e($r['author']) ?></strong><?php if ($r['detail'] !== null) { ?> - <?= $e($r['detail']) ?><?php } ?> | <?= $e($r['category']) ?> | <?= $e($r['rating']) ?>/5 | <?= $e($r['created_at']) ?> UTC</p>
<pre><?= $e($r['body']) ?></pre>
<form method="post" action="./?a=review_set">
<input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><input type="hidden" name="id" value="<?= $e($r['public_id']) ?>">
<button type="submit" name="to" value="publish">Aprobar</button> <button type="submit" name="to" value="reject">Rechazar</button>
</form>
</article>
<?php } ?>
<?php if ($v['pending'] === []) { ?><p>No hay reseñas pendientes.</p><?php } ?>
<h2>Aprobadas</h2>
<p>El JSON no incluye el nombre del autor: el sitio no lo muestra. Para mostrar la reseña, guarde el JSON como <code>apps/web/content/reviews/&lt;slug&gt;.json</code> y vuelva a publicar el sitio.</p>
<?php foreach ($v['published'] as $r) { ?>
<article>
<p><strong><?= $e($r['author']) ?></strong> | <?= $e($r['rating']) ?>/5 | <?= $e($r['created_at']) ?> UTC</p>
<pre><?= $e($r['json']) ?></pre>
</article>
<?php } ?>
<?php if ($v['published'] === []) { ?><p>Todavía no hay reseñas aprobadas.</p><?php } ?>
</main>
</body>
</html>
