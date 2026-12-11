<?php
// Shared page header + navigation. Expects $title (string) and $active (list|prices|reviews|history) from the including template.
$items = ['list' => ['./', 'Cotizaciones'], 'stats' => ['./?a=stats', 'Estadísticas'], 'prices' => ['./?a=prices', 'Precios del día'], 'history' => ['./?a=prices_history', 'Historial de precios'], 'reviews' => ['./?a=reviews', 'Reseñas']];
?>
<header class="top">
<a class="brand" href="./"><img src="logo.png" alt="Guardia Virtual" width="140" height="41"><small>Administración</small></a>
<nav class="menu" aria-label="Secciones">
<?php foreach ($items as $k => [$href, $label]) { ?><a href="<?= $e($href) ?>"<?php if ($k === $active) { ?> aria-current="page" class="on"<?php } ?>><?= $e($label) ?></a>
<?php } ?>
</nav>
<form method="post" action="./?a=logout"><input type="hidden" name="csrf" value="<?= $e($v['csrf']) ?>"><button type="submit" class="ghost">Salir</button></form>
</header>
<main>
<h1><?= $e($title) ?></h1>
