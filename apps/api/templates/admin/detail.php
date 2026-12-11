<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Cotización</title><link rel="stylesheet" href="admin.css"></head>
<body>
<?php $active = 'list'; $title = 'Cotización ' . $v['q']['public_id']; require __DIR__ . '/_header.php'; ?>
<p><a href="./">&larr; Volver al listado</a></p>
<table>
<tr><th>Fecha (UTC)</th><td><?= $e($v['q']['created_at']) ?></td></tr>
<tr><th>Nombre</th><td><?= $e($v['q']['name']) ?></td></tr>
<tr><th>Correo</th><td><a href="mailto:<?= $e(rawurlencode((string) $v['q']['email'])) ?>"><?= $e($v['q']['email']) ?></a></td></tr>
<tr><th>Teléfono</th><td><a href="tel:<?= $e(preg_replace('/[^0-9+]/', '', (string) $v['q']['phone'])) ?>"><?= $e($v['q']['phone']) ?></a> | <a href="https://wa.me/<?= $e(preg_replace('/\D/', '', (string) $v['q']['phone'])) ?>" rel="noopener noreferrer" target="_blank">WhatsApp</a></td></tr>
<tr><th>Municipio</th><td><?= $e($v['q']['municipio']) ?></td></tr>
<tr><th>Tipo</th><td><?= $e($v['q']['kind']) ?></td></tr>
<tr><th>Tipo de lugar</th><td><?= $e($v['q']['property']) ?></td></tr>
<tr><th>Zonas</th><td><?= $e($v['q']['zones']) ?></td></tr>
<tr><th>Cámaras</th><td><?= $e($v['q']['cameras']) ?></td></tr>
<tr><th>Nivel</th><td><?= $e($v['q']['level']) ?></td></tr>
<tr><th>Total estimado</th><td><?= $e($v['q']['total']) ?></td></tr>
<tr><th>Versión de reglas</th><td><?= $e($v['q']['rules_version']) ?></td></tr>
<tr><th>Correo enviado</th><td><?= $e(['received' => 'Recibida', 'mail_failed' => 'Falló el correo', 'notified' => 'Notificada'][$v['q']['status']] ?? $v['q']['status']) ?></td></tr>
<tr><th>Se borra después de</th><td><?= $e($v['q']['purge_after']) ?></td></tr>
</table>
<?php if ($v['canEdit']) { ?>
<h2>Seguimiento</h2>
<?php if ($v['saved']) { ?><p class="ok" role="status">Cambios guardados.</p><?php } ?>
<form method="post" action="./?a=quote_update" class="followup">
<input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><input type="hidden" name="id" value="<?= $e($v['q']['public_id']) ?>">
<label>Estado <select name="follow_up">
<?php foreach (['new' => 'Por contactar', 'contacted' => 'Contactado', 'closed' => 'Cerrado'] as $k => $label) { ?><option value="<?= $e($k) ?>"<?php if ($k === $v['q']['follow_up']) { ?> selected<?php } ?>><?= $e($label) ?></option>
<?php } ?></select></label>
<label>Nota interna (máximo 500 caracteres) <textarea name="note" rows="4" maxlength="500"><?= $e($v['q']['admin_note']) ?></textarea></label>
<button type="submit">Guardar</button>
</form>
<?php } ?>
</main>
</body>
</html>
