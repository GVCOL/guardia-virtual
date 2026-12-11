<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Cotizaciones</title><link rel="stylesheet" href="admin.css"></head>
<body>
<?php $active = 'list'; $title = 'Cotizaciones'; require __DIR__ . '/_header.php'; ?>
<form method="get" action="./" class="search">
<label>Buscar por correo, nombre o municipio <input type="search" name="q" value="<?= $e($v['search']) ?>" maxlength="100"></label>
<label>Seguimiento <select name="f">
<?php foreach (['' => 'Todos', 'new' => 'Por contactar', 'contacted' => 'Contactado', 'closed' => 'Cerrado'] as $k => $label) { ?><option value="<?= $e($k) ?>"<?php if ($k === $v['filter']) { ?> selected<?php } ?>><?= $e($label) ?></option>
<?php } ?></select></label>
<button type="submit">Buscar</button>
<a class="btn" href="<?= $e($v['export']) ?>">Exportar CSV</a>
</form>
<p><?= $e($v['total']) ?> resultado(s). Página <?= $e($v['page']) ?> de <?= $e($v['pages']) ?>.</p>
<div class="scroll">
<table>
<thead><tr><th>Fecha (UTC)</th><th>ID</th><th>Nombre</th><th>Correo</th><th>Municipio</th><th>Cámaras</th><th>Total estimado</th><th>Correo enviado</th><th>Seguimiento</th></tr></thead>
<tbody>
<?php foreach ($v['rows'] as $r) { ?>
<tr><td><?= $e($r['created_at']) ?></td><td><a href="./?a=detail&amp;id=<?= $e(rawurlencode((string) $r['public_id'])) ?>"><?= $e($r['public_id']) ?></a></td><td><?= $e($r['name']) ?></td><td><?= $e($r['email']) ?></td><td><?= $e($r['municipio']) ?></td><td><?= $e($r['cameras']) ?></td><td><?= $e($r['total']) ?></td><td><span class="tag tag-<?= $e($r['status']) ?>"><?= $e(['received' => 'Recibida', 'mail_failed' => 'Falló el correo', 'notified' => 'Notificada'][$r['status']] ?? $r['status']) ?></span></td><td><span class="tag tag-<?= $e($r['follow_up']) ?>"><?= $e(['new' => 'Por contactar', 'contacted' => 'Contactado', 'closed' => 'Cerrado'][$r['follow_up']] ?? $r['follow_up']) ?></span></td></tr>
<?php } ?>
</tbody>
</table>
</div>
<nav class="pager">
<?php if ($v['prev'] !== '') { ?><a href="<?= $e($v['prev']) ?>">Anterior</a><?php } ?>
<?php if ($v['next'] !== '') { ?><a href="<?= $e($v['next']) ?>">Siguiente</a><?php } ?>
</nav>
</main>
</body>
</html>
