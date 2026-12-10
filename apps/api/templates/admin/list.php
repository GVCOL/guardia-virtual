<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Cotizaciones</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header>
<h1>Cotizaciones</h1>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<form method="get" action="./" class="search">
<label>Buscar por correo, nombre o municipio <input type="search" name="q" value="<?= $e($v['search']) ?>" maxlength="100"></label>
<button type="submit">Buscar</button>
<a href="<?= $e($v['export']) ?>">Exportar CSV</a>
<a href="./?a=prices">Precios del día</a> | <a href="./?a=reviews">Reseñas</a>
</form>
<p><?= $e($v['total']) ?> resultado(s). Página <?= $e($v['page']) ?> de <?= $e($v['pages']) ?>.</p>
<table>
<thead><tr><th>Fecha (UTC)</th><th>ID</th><th>Nombre</th><th>Correo</th><th>Municipio</th><th>Cámaras</th><th>Total estimado</th><th>Estado</th></tr></thead>
<tbody>
<?php foreach ($v['rows'] as $r) { ?>
<tr><td><?= $e($r['created_at']) ?></td><td><a href="./?a=detail&amp;id=<?= $e(rawurlencode((string) $r['public_id'])) ?>"><?= $e($r['public_id']) ?></a></td><td><?= $e($r['name']) ?></td><td><?= $e($r['email']) ?></td><td><?= $e($r['municipio']) ?></td><td><?= $e($r['cameras']) ?></td><td><?= $e($r['total']) ?></td><td><?= $e($r['status']) ?></td></tr>
<?php } ?>
</tbody>
</table>
<nav class="pager">
<?php if ($v['prev'] !== '') { ?><a href="<?= $e($v['prev']) ?>">Anterior</a><?php } ?>
<?php if ($v['next'] !== '') { ?><a href="<?= $e($v['next']) ?>">Siguiente</a><?php } ?>
</nav>
</main>
</body>
</html>
