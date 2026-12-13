<?php
/* Panel Burger Hill — dashboard gerencial de reservas */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
requiere_super();

$r = rango_fechas(30);
$sedeF = (string)($_GET['sede'] ?? '');
$campo = ($_GET['por'] ?? '') === 'solicitud' ? 'DATE(creado)' : 'fecha';
$base = function (string $desde, string $hasta) use ($sedeF, $campo): array {
    $w = "$campo BETWEEN ? AND ?"; $a = [$desde, $hasta];
    if (isset(sedes()[$sedeF])) { $w .= ' AND sede = ?'; $a[] = $sedeF; }
    return ['WHERE ' . $w, $a];
};
[$where, $a] = $base($r['desde'], $r['hasta']);
$dias = (int)((strtotime($r['hasta']) - strtotime($r['desde'])) / 86400) + 1;
[$whereAnt, $aAnt] = $base(date('Y-m-d', strtotime($r['desde'] . " -$dias days")), date('Y-m-d', strtotime($r['desde'] . ' -1 day')));

$kpi = function (string $w, array $a) {
    $st = db()->prepare("SELECT COUNT(*) n,
        COALESCE(SUM(CASE WHEN estado <> 'cancelada' THEN personas END),0) pax,
        SUM(estado = 'cancelada') canceladas, SUM(estado = 'cumplida') llegaron, SUM(estado = 'no_asistio') no_llegaron,
        SUM(estado IN ('confirmada','cumplida','no_asistio')) confirmadas, SUM(estado = 'pendiente') pendientes,
        AVG(CASE WHEN estado <> 'cancelada' THEN personas END) prom_pax,
        AVG(DATEDIFF(fecha, DATE(creado))) anticipacion
      FROM reservas $w");
    $st->execute($a); return $st->fetch();
};
$k = $kpi($where, $a); $ka = $kpi($whereAnt, $aAnt);
$n = (int)$k['n'];
$pct = fn($x, $t) => $t ? round($x / $t * 100) : 0;
$delta = function ($act, $ant) {
    if (!$ant) return '';
    $d = round(($act - $ant) / $ant * 100);
    return '<em class="delta ' . ($d >= 0 ? 'sube' : 'baja') . '">' . ($d >= 0 ? '▲ ' : '▼ ') . abs($d) . ' % vs periodo anterior</em>';
};
$asistencia = (int)$k['llegaron'] + (int)$k['no_llegaron'];

$grupo = function (string $expr, string $orden = 'n DESC') use ($where, $a) {
    $st = db()->prepare("SELECT $expr g, COUNT(*) n, COALESCE(SUM(personas),0) pax FROM reservas $where AND estado <> 'cancelada' GROUP BY g ORDER BY $orden");
    $st->execute($a); return $st->fetchAll();
};

// Serie de tiempo: por día, o por semana/mes si el rango es largo
if ($dias <= 62) {
    $st = db()->prepare("SELECT $campo d, COUNT(*) n FROM reservas $where AND estado <> 'cancelada' GROUP BY d"); $st->execute($a);
    $m = array_column($st->fetchAll(), 'n', 'd'); $serie = [];
    for ($t = strtotime($r['desde']); $t <= strtotime($r['hasta']); $t += 86400) $serie[date('d/m', $t)] = (int)($m[date('Y-m-d', $t)] ?? 0);
    $serieTit = 'Reservas por día';
} elseif ($dias <= 200) {
    $st = db()->prepare("SELECT $campo d, COUNT(*) n FROM reservas $where AND estado <> 'cancelada' GROUP BY d ORDER BY d"); $st->execute($a);
    $serie = [];
    foreach ($st->fetchAll() as $f) { $lunes = date('d/m', strtotime($f['d'] . ' -' . ((int)date('N', strtotime($f['d'])) - 1) . ' days')); $serie[$lunes] = ($serie[$lunes] ?? 0) + (int)$f['n']; }
    $serieTit = 'Reservas por semana (inicia lunes)';
} else {
    $st = db()->prepare("SELECT DATE_FORMAT($campo, '%Y-%m') d, COUNT(*) n FROM reservas $where AND estado <> 'cancelada' GROUP BY d ORDER BY d"); $st->execute($a);
    $mes = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    $serie = []; foreach ($st->fetchAll() as $f) $serie[$mes[(int)substr($f['d'], 5)] . ' ' . substr($f['d'], 2, 2)] = (int)$f['n'];
    $serieTit = 'Reservas por mes';
}

$porDiaSem = array_fill_keys(['Dom', 'Lun', 'Mar', 'Mié', 'Jue'], 0);
foreach ($grupo('DAYOFWEEK(fecha)') as $f) { $c = ['', 'Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'][(int)$f['g']]; $porDiaSem[$c] = (int)$f['n']; }
$porHora = [];
foreach ($grupo('HOUR(hora)', 'g') as $f) { $h = (int)$f['g']; $porHora[($h % 12 ?: 12) . ($h >= 12 ? 'pm' : 'am')] = (int)$f['n']; }
$enlace = fn(array $extra) => 'reservas.php?' . http_build_query(array_filter(array_merge(['vista' => 'todas', 'desde' => $r['desde'], 'hasta' => $r['hasta'], 'por' => $campo === 'fecha' ? 'reserva' : 'solicitud', 'sede' => $sedeF], $extra), fn($v) => $v !== '' && $v !== null));
$porSede = array_map(fn($f) => [sedes()[$f['g']] ?? $f['g'], (int)$f['n'], $enlace(['sede' => $f['g']])], $grupo('sede'));
$paxSede = array_map(fn($f) => [sedes()[$f['g']] ?? $f['g'], (int)$f['pax']], $grupo('sede'));
$porOcasion = array_map(fn($f) => [$f['g'] ?: 'Sin ocasión especial', (int)$f['n'], $f['g'] ? $enlace(['ocasion' => $f['g']]) : ''], $grupo('ocasion'));
$tam = [];
foreach ($grupo("CASE WHEN personas <= 2 THEN '1 a 2 personas' WHEN personas <= 4 THEN '3 a 4 personas' WHEN personas <= 8 THEN '5 a 8 personas' ELSE '9 o más' END", 'MIN(personas)') as $f) $tam[] = [$f['g'], (int)$f['n']];
$st = db()->prepare("SELECT estado g, COUNT(*) n FROM reservas $where GROUP BY estado ORDER BY n DESC"); $st->execute($a);
$porEstado = array_map(fn($f) => [estados_reserva()[$f['g']] ?? $f['g'], (int)$f['n'], $enlace(['estado' => $f['g']])], $st->fetchAll());

$st = db()->prepare("SELECT * FROM reservas $where ORDER BY fecha DESC, hora DESC LIMIT 500"); $st->execute($a); $detalle = $st->fetchAll();

$extra = selector_sede(sedes(), $sedeF) . '<label>Fechas de<select name="por"><option value="reserva">La reserva</option><option value="solicitud"' . ($campo !== 'fecha' ? ' selected' : '') . '>La solicitud</option></select></label>';
cabecera('Dashboard de reservas', 'reservas.php');
?>
<div class="det-head"><h1>Reservas</h1><?= pestanas(['reservas.php' => 'Histórico', 'reservas-dashboard.php' => 'Dashboard gerencial'], 'reservas-dashboard.php') ?></div>
<?= filtro_fechas($r, $extra) ?>
<p class="sub">Del <?= date('d/m/Y', strtotime($r['desde'])) ?> al <?= date('d/m/Y', strtotime($r['hasta'])) ?><?= isset(sedes()[$sedeF]) ? ' · ' . e(sedes()[$sedeF]) : ' · Ambas sedes' ?> · Se compara con los <?= $dias ?> días anteriores.</p>

<div class="kpis">
  <div><b><?= num($n) ?></b><span>Reservas recibidas</span><?= $delta($n, (int)$ka['n']) ?></div>
  <div><b><?= num((int)$k['pax']) ?></b><span>Personas (sin canceladas)</span><?= $delta((int)$k['pax'], (int)$ka['pax']) ?></div>
  <div><b><?= $k['prom_pax'] ? num((float)$k['prom_pax'], 1) : '—' ?></b><span>Personas por mesa</span></div>
  <div><b><?= $pct((int)$k['confirmadas'], $n) ?> %</b><span>Confirmadas</span></div>
  <div><b><?= $asistencia ? $pct((int)$k['llegaron'], $asistencia) . ' %' : '—' ?></b><span>Llegaron (de las marcadas)</span></div>
  <div><b><?= num((int)$k['canceladas']) ?></b><span>Canceladas</span></div>
  <div><b><?= $k['anticipacion'] !== null ? num((float)$k['anticipacion'], 1) : '—' ?></b><span>Días de anticipación</span></div>
  <div<?= (int)$k['pendientes'] ? ' class="ojo"' : '' ?>><b><?= num((int)$k['pendientes']) ?></b><span>Siguen por confirmar</span></div>
</div>

<section class="caja"><h3><?= $serieTit ?></h3><?= barras_svg($serie, $serieTit) ?></section>
<div class="grid2">
  <section class="caja"><h3>Días más pedidos</h3><?= barras_svg($porDiaSem, 'Reservas por día de la semana', 170, 'mostaza', 380) ?><p class="sub peq">Viernes y sábados no se reciben reservas.</p></section>
  <section class="caja"><h3>Horas más pedidas</h3><?= barras_svg($porHora, 'Reservas por hora', 170, 'mostaza', 380) ?></section>
  <section class="caja"><h3>Reservas por sede <small>(sin canceladas)</small></h3><?= ranking($porSede) ?><h3 class="mt">Personas por sede</h3><?= ranking($paxSede) ?></section>
  <section class="caja"><h3>Ocasión <small>(sin canceladas)</small></h3><?= ranking($porOcasion) ?></section>
  <section class="caja"><h3>Tamaño de los grupos <small>(sin canceladas)</small></h3><?= ranking($tam) ?></section>
  <section class="caja"><h3>Estado de las reservas</h3><?= ranking($porEstado) ?></section>
</div>

<details class="caja detalle"<?= isset($_GET['detalle']) ? ' open' : '' ?>>
  <summary><h3>Ver el detalle de las <?= num(count($detalle)) ?> reservas<?= count($detalle) === 500 ? ' (primeras 500)' : '' ?></h3></summary>
  <?php if (!$detalle): ?><p class="vacio">Sin reservas en este periodo.</p><?php else: ?>
  <div class="tabla-wrap"><table class="tabla">
    <thead><tr><th>Fecha</th><th>Hora</th><th>Sede</th><th class="num">Personas</th><th>A nombre de</th><th>Ocasión</th><th>Estado</th><th>Solicitada</th></tr></thead>
    <tbody><?php foreach ($detalle as $x): ?><tr>
      <td><?= date('d/m/Y', strtotime($x['fecha'])) ?></td><td><?= e(hora12(substr($x['hora'], 0, 5))) ?></td><td><?= e(sedes()[$x['sede']] ?? '') ?></td>
      <td class="num"><?= (int)$x['personas'] ?></td><td><a href="reserva.php?id=<?= (int)$x['id'] ?>"><?= e($x['nombre'] ?: 'Sin nombre') ?></a></td>
      <td><?= e($x['ocasion'] ?: '—') ?></td><td><span class="est est-<?= e($x['estado']) ?>"><?= e(estados_reserva()[$x['estado']] ?? '') ?></span></td>
      <td><small><?= date('d/m/Y g:i a', strtotime($x['creado'])) ?></small></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
  <p><a class="btn-sec" href="<?= e($enlace(['exportar' => 1])) ?>">Exportar este detalle a Excel</a></p>
  <?php endif; ?>
</details>
<?php pie();
