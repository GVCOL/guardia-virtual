<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Historial de precios</title><link rel="stylesheet" href="admin.css"></head>
<body>
<?php $active = 'history'; $title = 'Historial de precios'; require __DIR__ . '/_header.php'; ?>
<div class="scroll"><table>
<thead><tr><th>Fecha (UTC)</th><th>Publicó</th><th>Nota</th><th></th></tr></thead>
<tbody>
<?php foreach ($v['rows'] as $r) { ?>
<tr><td><?= $e($r['when']) ?></td><td><?= $e($r['who']) ?></td><td><?= $e($r['note']) ?></td><td><a href="./?a=price_detail&amp;id=<?= $e($r['id']) ?>">Ver detalle</a></td></tr>
<?php } ?>
</tbody>
</table></div>
<?php if ($v['rows'] === []) { ?><p>Todavía no se ha publicado ningún precio.</p><?php } ?>
</main>
</body>
</html>
