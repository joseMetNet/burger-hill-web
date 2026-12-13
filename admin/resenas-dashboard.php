<?php
/* Panel Burger Hill — dashboard gerencial de reseñas */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
require __DIR__ . '/../privado/lib/resenas.php';
requiere_super();

[$where, $a, $r] = filtros_resenas('30', false);
$sedeF = (string)($_GET['sede'] ?? '');
$dias = (int)((strtotime($r['hasta']) - strtotime($r['desde'])) / 86400) + 1;
$antW = 'WHERE DATE(creado) BETWEEN ? AND ?' . (isset(sedes()[$sedeF]) ? ' AND sede = ?' : '');
$antA = [date('Y-m-d', strtotime($r['desde'] . " -$dias days")), date('Y-m-d', strtotime($r['desde'] . ' -1 day'))];
if (isset(sedes()[$sedeF])) $antA[] = $sedeF;

$kpi = function (string $w, array $a) {
    $st = db()->prepare("SELECT COUNT(*) n, AVG(estrellas) prom, SUM(nps >= 9) prom9, SUM(nps <= 6) det, SUM(comentario IS NOT NULL AND comentario <> '') com,
        SUM(estrellas <= 3 AND atendida = 0) sin_atender, SUM(contacto IS NOT NULL AND contacto <> '') contacto FROM resenas $w");
    $st->execute($a); return $st->fetch();
};
$k = $kpi($where, $a); $ka = $kpi($antW, $antA);
$n = (int)$k['n'];
$npsScore = fn($x) => (int)$x['n'] ? (int)round(((int)$x['prom9'] - (int)$x['det']) / (int)$x['n'] * 100) : null;
$nps = $npsScore($k); $npsAnt = $npsScore($ka);
$pct = fn($x, $t) => $t ? round($x / $t * 100) : 0;
$dif = function ($act, $ant, int $dec = 0, string $suf = '') {
    if ($act === null || $ant === null) return '';
    $d = round($act - $ant, $dec);
    if ($d == 0) return '<em class="delta">= igual que el periodo anterior</em>';
    return '<em class="delta ' . ($d >= 0 ? 'sube' : 'baja') . '">' . ($d >= 0 ? '▲ ' : '▼ ') . num(abs($d), $dec) . $suf . ' vs periodo anterior</em>';
};

// Enlaces al detalle (histórico con los mismos filtros)
$enlace = fn(array $extra = []) => 'resenas.php?' . http_build_query(array_filter(array_merge(['desde' => $r['desde'], 'hasta' => $r['hasta'], 'sede' => $sedeF], $extra), fn($v) => $v !== '' && $v !== null));

// Serie de tiempo
if ($dias <= 62) {
    $st = db()->prepare("SELECT DATE(creado) d, COUNT(*) n FROM resenas $where GROUP BY d"); $st->execute($a);
    $m = array_column($st->fetchAll(), 'n', 'd'); $serie = [];
    for ($t = strtotime($r['desde']); $t <= strtotime($r['hasta']); $t += 86400) $serie[date('d/m', $t)] = (int)($m[date('Y-m-d', $t)] ?? 0);
    $serieTit = 'Reseñas por día';
} else {
    $st = db()->prepare("SELECT DATE_FORMAT(creado, '%Y-%m') d, COUNT(*) n FROM resenas $where GROUP BY d ORDER BY d"); $st->execute($a);
    $mes = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    $serie = []; foreach ($st->fetchAll() as $f) $serie[$mes[(int)substr($f['d'], 5)] . ' ' . substr($f['d'], 2, 2)] = (int)$f['n'];
    $serieTit = 'Reseñas por mes';
}
// Promedio de estrellas por mes (tendencia)
$st = db()->prepare("SELECT DATE_FORMAT(creado, '%Y-%m') d, AVG(estrellas) p, COUNT(*) n FROM resenas $where GROUP BY d ORDER BY d DESC LIMIT 12"); $st->execute($a);
$mesL = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$tendencia = array_map(fn($f) => [ucfirst($mesL[(int)substr($f['d'], 5)]) . ' ' . substr($f['d'], 0, 4) . ' (' . $f['n'] . ')', (float)$f['p']], $st->fetchAll());

$st = db()->prepare("SELECT estrellas g, COUNT(*) n FROM resenas $where GROUP BY g"); $st->execute($a);
$m = array_column($st->fetchAll(), 'n', 'g'); $distEst = [];
for ($i = 5; $i >= 1; $i--) $distEst[] = [str_repeat('★', $i) . ($i === 1 ? ' (1 estrella)' : " ($i estrellas)"), (int)($m[$i] ?? 0), $enlace(['estrellas' => $i])];
$distNps = [
    ['Promotores (9-10)', (int)$k['prom9'], $enlace(['nps' => 'promotor'])],
    ['Pasivos (7-8)', $n - (int)$k['prom9'] - (int)$k['det'], $enlace(['nps' => 'pasivo'])],
    ['Detractores (0-6)', (int)$k['det'], $enlace(['nps' => 'detractor'])],
];

$st = db()->prepare("SELECT sede, COUNT(*) n, AVG(estrellas) p, SUM(nps >= 9) prom9, SUM(nps <= 6) det FROM resenas $where GROUP BY sede ORDER BY n DESC"); $st->execute($a);
$porSede = $st->fetchAll();

$st = db()->prepare("SELECT DAYOFWEEK(creado) g, AVG(estrellas) p, COUNT(*) n FROM resenas $where GROUP BY g ORDER BY g"); $st->execute($a);
$porDiaSem = array_map(fn($f) => [dias_semana()[(int)$f['g'] - 1] . ' (' . $f['n'] . ')', (float)$f['p']], $st->fetchAll());

// Palabras que más se repiten en los comentarios
$st = db()->prepare("SELECT comentario, estrellas FROM resenas $where AND comentario IS NOT NULL AND comentario <> ''"); $st->execute($a);
$vacias = array_flip(explode(' ', 'a al algo algun alguna ante antes aqui asi aun bien bueno buena buenas buenos cada casi como con contra cual cuando de del desde donde dos el ella ellas ellos en entre era es esa ese eso esta estaba estan estar este esto estos fue fueron ha habia hace hacer hay hasta la las le les lo los mas me mi mis mucho muy nada ni no nos nuestra nuestro nunca o otra otro para pero poco por porque que quien se ser si sin sobre solo son su sus tambien tan tanto te tiene todo todos tu un una uno unos y ya yo burger hill les pa vez fui llego podia estuvo siempre mucha muchas muchos'));
$pal = ['buenas' => [], 'malas' => []];
foreach ($st->fetchAll() as $f) {
    $txt = strtr(mb_strtolower($f['comentario']), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    $grupo = (int)$f['estrellas'] >= 4 ? 'buenas' : 'malas';
    foreach (array_unique(preg_split('/[^a-zñ]+/u', $txt, -1, PREG_SPLIT_NO_EMPTY)) as $w)
        if (mb_strlen($w) > 3 && !isset($vacias[$w])) $pal[$grupo][$w] = ($pal[$grupo][$w] ?? 0) + 1;
}
foreach ($pal as &$g) { arsort($g); $g = array_slice(array_filter($g, fn($v) => $v > 1), 0, 8, true); } unset($g);
$palLista = fn(array $g) => array_map(fn($w, $c) => [$w, $c, $enlace(['q' => $w])], array_keys($g), $g);

$st = db()->prepare("SELECT * FROM resenas $where AND estrellas <= 2 ORDER BY creado DESC LIMIT 4"); $st->execute($a); $criticas = $st->fetchAll();
$st = db()->prepare("SELECT * FROM resenas $where ORDER BY creado DESC LIMIT 200"); $st->execute($a); $detalle = $st->fetchAll();

cabecera('Dashboard de reseñas', 'resenas.php');
?>
<div class="det-head"><h1>Reseñas</h1><?= pestanas(['resenas.php' => 'Histórico', 'resenas-dashboard.php' => 'Dashboard gerencial'], 'resenas-dashboard.php') ?></div>
<?= filtro_fechas($r, selector_sede(sedes(), $sedeF)) ?>
<p class="sub">Del <?= date('d/m/Y', strtotime($r['desde'])) ?> al <?= date('d/m/Y', strtotime($r['hasta'])) ?><?= isset(sedes()[$sedeF]) ? ' · ' . e(sedes()[$sedeF]) : ' · Ambas sedes' ?> · Se compara con los <?= $dias ?> días anteriores. Toque cualquier cifra o barra para ver el detalle.</p>

<div class="kpis">
  <a href="<?= e($enlace()) ?>"><b><?= num($n) ?></b><span>Reseñas recibidas</span><?= (int)$ka['n'] ? $dif((float)$n, (float)$ka['n']) : '' ?></a>
  <a href="<?= e($enlace()) ?>"><b><?= $n ? num((float)$k['prom'], 1) . ' <small>★</small>' : '—' ?></b><span>Calificación promedio (de 5)</span><?= $n && (int)$ka['n'] ? $dif(round((float)$k['prom'], 1), round((float)$ka['prom'], 1), 1) : '' ?></a>
  <a href="<?= e($enlace(['nps' => 'promotor'])) ?>" title="% promotores menos % detractores"><b class="<?= $nps === null ? '' : ($nps >= 50 ? 'verde' : ($nps >= 0 ? '' : 'rojo')) ?>"><?= $nps === null ? '—' : ($nps > 0 ? '+' : '') . $nps ?></b><span>NPS (-100 a +100)</span><?= $nps !== null && $npsAnt !== null ? $dif((float)$nps, (float)$npsAnt) : '' ?></a>
  <a href="<?= e($enlace(['nps' => 'promotor'])) ?>"><b><?= $pct((int)$k['prom9'], $n) ?> %</b><span>Nos recomendarían (9-10)</span></a>
  <a href="<?= e($enlace(['comentario' => 1])) ?>"><b><?= $pct((int)$k['com'], $n) ?> %</b><span>Dejaron comentario</span></a>
  <a href="<?= e($enlace(['atendida' => '0', 'bajas' => 1])) ?>"<?= (int)$k['sin_atender'] ? ' class="ojo"' : '' ?>><b><?= num((int)$k['sin_atender']) ?></b><span>De 3★ o menos sin atender</span></a>
</div>

<section class="caja"><h3><?= $serieTit ?></h3><?= barras_svg($serie, $serieTit) ?></section>
<div class="grid2">
  <section class="caja"><h3>Cómo nos califican</h3><?= ranking($distEst) ?></section>
  <section class="caja"><h3>¿Nos recomendarían?</h3><?= ranking($distNps) ?>
    <p class="sub peq">NPS = % de promotores menos % de detractores. Arriba de +50 es excelente.</p></section>
  <section class="caja"><h3>Por sede</h3>
    <?php if (!$porSede): ?><p class="vacio">Sin datos en este periodo.</p><?php else: ?>
    <table class="tabla simple sedes-t"><thead><tr><th>Sede</th><th class="num">Reseñas</th><th class="num">Promedio</th><th class="num">NPS</th></tr></thead><tbody>
    <?php foreach ($porSede as $s): $ns = (int)round(((int)$s['prom9'] - (int)$s['det']) / max(1, (int)$s['n']) * 100); ?>
      <tr><td><a href="<?= e($enlace(['sede' => $s['sede']])) ?>"><?= e(sedes()[$s['sede']] ?? $s['sede']) ?></a></td><td class="num"><?= (int)$s['n'] ?></td><td class="num"><?= num((float)$s['p'], 1) ?> ★</td><td class="num"><?= ($ns > 0 ? '+' : '') . $ns ?></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
  <section class="caja"><h3>Promedio por mes</h3><?= ranking($tendencia, 'Sin datos en este periodo.', 1, ' ★', 5) ?></section>
  <section class="caja"><h3>Promedio según el día en que opinaron</h3><?= ranking($porDiaSem, 'Sin datos en este periodo.', 1, ' ★', 5) ?></section>
  <section class="caja"><h3>Lo que más mencionan</h3>
    <div class="dos-col"><div><h4>En reseñas de 4 y 5 ★</h4><?= ranking($palLista($pal['buenas']), 'Aún no hay palabras repetidas.') ?></div>
    <div><h4>En reseñas de 1 a 3 ★</h4><?= ranking($palLista($pal['malas']), 'Aún no hay palabras repetidas.') ?></div></div>
  </section>
</div>

<?php if ($criticas): ?>
<h2>Últimas reseñas críticas (1 y 2 ★)</h2>
<div class="resenas"><?php foreach ($criticas as $x) echo tarjeta_resena($x, true, 'resenas-dashboard.php?' . http_build_query($_GET)); ?></div>
<?php endif; ?>

<details class="caja detalle"<?= isset($_GET['detalle']) ? ' open' : '' ?>>
  <summary><h3>Ver el detalle de las <?= num(count($detalle)) ?> reseñas<?= count($detalle) === 200 ? ' (últimas 200)' : '' ?></h3></summary>
  <?php if (!$detalle): ?><p class="vacio">Sin reseñas en este periodo.</p><?php else: ?>
  <div class="resenas"><?php foreach ($detalle as $x) echo tarjeta_resena($x, false); ?></div>
  <p><a class="btn-sec" href="<?= e($enlace()) ?>">Abrir en el histórico para gestionarlas</a> <a class="btn-sec" href="<?= e($enlace(['exportar' => 1])) ?>">Exportar a Excel</a></p>
  <?php endif; ?>
</details>
<?php pie();
