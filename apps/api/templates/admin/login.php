<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Ingreso - Cotizaciones</title><link rel="stylesheet" href="admin.css"></head>
<body>
<main class="narrow card">
<p class="brand"><img src="logo.png" alt="Guardia Virtual" width="200" height="58"></p>
<h1>Ingreso</h1>
<?php if ($v['error'] !== '') { ?><p class="error" role="alert"><?= $e($v['error']) ?></p><?php } ?>
<form method="post" action="./?a=login">
<input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>">
<label>Correo <input type="email" name="email" autocomplete="username" required maxlength="190"></label>
<label>Contraseña <input type="password" name="password" autocomplete="current-password" required></label>
<button type="submit">Ingresar</button>
</form>
</main>
</body>
</html>
