<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Cotización</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header>
<h1>Cotización <?= $e($v['q']['public_id']) ?></h1>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit">Salir</button></form>
</header>
<main>
<p><a href="./">Volver al listado</a></p>
<table>
<tr><th>Fecha (UTC)</th><td><?= $e($v['q']['created_at']) ?></td></tr>
<tr><th>Nombre</th><td><?= $e($v['q']['name']) ?></td></tr>
<tr><th>Correo</th><td><?= $e($v['q']['email']) ?></td></tr>
<tr><th>Teléfono</th><td><?= $e($v['q']['phone']) ?></td></tr>
<tr><th>Municipio</th><td><?= $e($v['q']['municipio']) ?></td></tr>
<tr><th>Tipo</th><td><?= $e($v['q']['kind']) ?></td></tr>
<tr><th>Tipo de lugar</th><td><?= $e($v['q']['property']) ?></td></tr>
<tr><th>Zonas</th><td><?= $e($v['q']['zones']) ?></td></tr>
<tr><th>Cámaras</th><td><?= $e($v['q']['cameras']) ?></td></tr>
<tr><th>Nivel</th><td><?= $e($v['q']['level']) ?></td></tr>
<tr><th>Total estimado</th><td><?= $e($v['q']['total']) ?></td></tr>
<tr><th>Versión de reglas</th><td><?= $e($v['q']['rules_version']) ?></td></tr>
<tr><th>Estado</th><td><?= $e($v['q']['status']) ?></td></tr>
<tr><th>Se borra después de</th><td><?= $e($v['q']['purge_after']) ?></td></tr>
</table>
</main>
</body>
</html>
