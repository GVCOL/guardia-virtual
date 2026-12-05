<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Nueva cotización</title></head>
<body style="margin:0;padding:16px;font-family:Arial,Helvetica,sans-serif;color:#222222;font-size:15px;line-height:22px;">
<p style="margin:0 0 12px;"><strong>Nueva cotización de cámaras</strong> (<?= $e($v['publicId']) ?>, <?= $e($v['created']) ?>)</p>
<table role="presentation" cellpadding="4" cellspacing="0">
<tr><td>Nombre</td><td><?= $e($v['name']) ?></td></tr>
<tr><td>Correo</td><td><?= $e($v['email']) ?></td></tr>
<tr><td>Teléfono</td><td><?= $e($v['phone']) ?></td></tr>
<tr><td>Municipio</td><td><?= $e($v['municipio']) ?></td></tr>
<tr><td>Tipo de lugar</td><td><?= $e($v['property']) ?></td></tr>
<tr><td>Zonas</td><td><?= $e($v['zones']) ?></td></tr>
<tr><td>Cámaras</td><td><?= $e($v['cameras']) ?></td></tr>
<tr><td>Nivel</td><td><?= $e($v['level']) ?></td></tr>
<tr><td>Total estimado</td><td><?= $e($v['total']) ?></td></tr>
</table>
<p style="margin:12px 0 0;"><a href="<?= $e($v['wa']) ?>">Escribir por WhatsApp</a></p>
</body>
</html>
