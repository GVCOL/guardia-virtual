<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Estadísticas</title><link rel="stylesheet" href="admin.css"></head>
<body>
<?php $active = 'stats'; $title = 'Estadísticas'; require __DIR__ . '/_header.php'; ?>
<nav class="ranges" aria-label="Rango de fechas">
<?php foreach ($v['ranges'] as $r) { ?><a href="./?a=stats&amp;d=<?= $e($r) ?>"<?php if ($r === $v['range']) { ?> aria-current="page" class="on"<?php } ?>>Últimos <?= $e($r) ?> días</a>
<?php } ?><span class="muted"><?= $e($v['from']) ?> a <?= $e($v['to']) ?> (hora de Colombia)</span>
</nav>
<section class="kpis">
<?php foreach ($v['kpis'] as [$label, $value]) { ?><div class="kpi"><span class="kpi-label"><?= $e($label) ?></span><strong><?= $e($value) ?></strong></div>
<?php } ?>
</section>
<?php if (!$v['hasHits']) { ?><p class="notice">Todavía no hay visitas registradas en este rango. Las visitas aparecen cuando el sitio publicado envía el contador (ver la guía de despliegue).</p><?php } ?>

<section class="panel">
<h2>Visitas y páginas vistas por día</h2>
<?php $c = $v['visitsChart']; ?>
<svg class="chart" viewBox="0 0 800 240" role="img" aria-label="Visitas y páginas vistas por día, máximo <?= $e($c['max']) ?>">
<?php foreach ($c['yTicks'] as $t) { ?><line class="grid" x1="48" x2="788" y1="<?= $e($t['y']) ?>" y2="<?= $e($t['y']) ?>"/><text class="tick" x="42" y="<?= $e($t['y'] + 4) ?>" text-anchor="end"><?= $e($t['label']) ?></text>
<?php } ?>
<?php foreach ($c['xTicks'] as $t) { ?><text class="tick" x="<?= $e($t['x']) ?>" y="232" text-anchor="middle"><?= $e($t['label']) ?></text>
<?php } ?>
<?php foreach ($c['lines'] as $i => $l) { ?><polyline class="line line-<?= $e($i) ?>" fill="none" points="<?= $e($l['points']) ?>"/><circle class="dot dot-<?= $e($i) ?>" r="3.5" cx="<?= $e($l['last']['x']) ?>" cy="<?= $e($l['last']['y']) ?>"/>
<?php } ?>
</svg>
<p class="legend"><?php foreach ($c['lines'] as $i => $l) { ?><span class="key key-<?= $e($i) ?>"><?= $e($l['name']) ?></span> <?php } ?></p>
</section>

<section class="panel">
<h2>Cotizaciones por día</h2>
<?php $c = $v['quotesChart']; ?>
<svg class="chart" viewBox="0 0 800 240" role="img" aria-label="Cotizaciones enviadas por día, máximo <?= $e($c['max']) ?>">
<?php foreach ($c['yTicks'] as $t) { ?><line class="grid" x1="48" x2="788" y1="<?= $e($t['y']) ?>" y2="<?= $e($t['y']) ?>"/><text class="tick" x="42" y="<?= $e($t['y'] + 4) ?>" text-anchor="end"><?= $e($t['label']) ?></text>
<?php } ?>
<?php foreach ($c['xTicks'] as $t) { ?><text class="tick" x="<?= $e($t['x']) ?>" y="232" text-anchor="middle"><?= $e($t['label']) ?></text>
<?php } ?>
<?php foreach ($c['cols'] as $col) { ?><rect class="col" x="<?= $e($col['x']) ?>" y="<?= $e($col['y']) ?>" width="<?= $e($col['w']) ?>" height="<?= $e($col['h']) ?>"><title><?= $e($col['label']) ?></title></rect>
<?php } ?>
</svg>
</section>

<div class="grid2">
<section class="panel">
<h2>Embudo de conversión</h2>
<?php foreach ($v['funnel'] as $f) { ?>
<div class="bar-row"><span class="bar-label"><?= $e($f['label']) ?></span><svg class="bar" viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="<?= $e($f['label']) ?>: <?= $e($f['value']) ?>"><rect class="bar-bg" width="100" height="10"/><rect class="bar-fill" width="<?= $e($f['pct']) ?>" height="10"/></svg><span class="bar-value"><?= $e(number_format($f['value'], 0, ',', '.')) ?><?php if ($f['ofPrev'] !== '') { ?> <small>(<?= $e($f['ofPrev']) ?>)</small><?php } ?></span></div>
<?php } ?>
<p class="muted">Las visitas se cuentan por visitante y día: quien vuelve otro día cuenta otra vez. Entre paréntesis, el porcentaje del paso anterior. No se cuenta a quien activa &quot;No rastrear&quot; ni a los bloqueadores, así que las cifras son una cota inferior.</p>
</section>
<section class="panel">
<h2>Páginas más vistas</h2>
<?php foreach ($v['pages'] as $b) { ?>
<div class="bar-row"><span class="bar-label"><?= $e($b['label']) ?></span><svg class="bar" viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="<?= $e($b['label']) ?>: <?= $e($b['value']) ?>"><rect class="bar-bg" width="100" height="10"/><rect class="bar-fill" width="<?= $e($b['pct']) ?>" height="10"/></svg><span class="bar-value"><?= $e(number_format($b['value'], 0, ',', '.')) ?></span></div>
<?php } ?>
<?php if ($v['pages'] === []) { ?><p class="muted">Sin datos.</p><?php } ?>
</section>
<section class="panel">
<h2>De dónde llegan</h2>
<?php foreach ($v['referrers'] as $b) { ?>
<div class="bar-row"><span class="bar-label"><?= $e($b['label']) ?></span><svg class="bar" viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="<?= $e($b['label']) ?>: <?= $e($b['value']) ?>"><rect class="bar-bg" width="100" height="10"/><rect class="bar-fill" width="<?= $e($b['pct']) ?>" height="10"/></svg><span class="bar-value"><?= $e(number_format($b['value'], 0, ',', '.')) ?></span></div>
<?php } ?>
<?php if ($v['referrers'] === []) { ?><p class="muted">Sin visitas desde otros sitios (las directas no se listan).</p><?php } ?>
</section>
<section class="panel">
<h2>Cotizaciones por municipio</h2>
<?php foreach ($v['municipios'] as $b) { ?>
<div class="bar-row"><span class="bar-label"><?= $e($b['label']) ?></span><svg class="bar" viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="<?= $e($b['label']) ?>: <?= $e($b['value']) ?>"><rect class="bar-bg" width="100" height="10"/><rect class="bar-fill" width="<?= $e($b['pct']) ?>" height="10"/></svg><span class="bar-value"><?= $e(number_format($b['value'], 0, ',', '.')) ?></span></div>
<?php } ?>
<?php if ($v['municipios'] === []) { ?><p class="muted">Sin cotizaciones en este rango.</p><?php } ?>
</section>
<section class="panel">
<h2>Cotizaciones por nivel</h2>
<?php foreach ($v['levels'] as $b) { ?>
<div class="bar-row"><span class="bar-label"><?= $e($b['label']) ?></span><svg class="bar" viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="<?= $e($b['label']) ?>: <?= $e($b['value']) ?>"><rect class="bar-bg" width="100" height="10"/><rect class="bar-fill" width="<?= $e($b['pct']) ?>" height="10"/></svg><span class="bar-value"><?= $e(number_format($b['value'], 0, ',', '.')) ?></span></div>
<?php } ?>
<?php if ($v['levels'] === []) { ?><p class="muted">Sin cotizaciones en este rango.</p><?php } ?>
</section>
</div>
</main>
</body>
</html>
