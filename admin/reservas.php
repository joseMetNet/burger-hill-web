<?php
/* Panel Burger Hill — histórico de reservas (hoy, próximas y pasadas) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$sedesV = sedes_visibles($u);
$msg = '';

// Cambio rápido de estado desde la lista
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $msg = aviso('La página estuvo abierta mucho tiempo. Intente de nuevo.', 'error');
    else {
        $id = (int)($_POST['id'] ?? 0); $estado = (string)($_POST['estado'] ?? '');
        $in = implode(',', array_fill(0, count($sedesV), '?'));
        if (isset(estados_reserva()[$estado])) {
            $st = db()->prepare("UPDATE reservas SET estado = ?, actualizado = ?, actualizado_por = ? WHERE id = ? AND sede IN ($in)");
            $st->execute([$estado, ahora(), $u['usuario'], $id, ...array_keys($sedesV)]);
            $volver = (string)($_POST['volver'] ?? '');
            header('Location: reservas.php' . (str_starts_with($volver, '?') ? $volver : '') . (str_contains($volver, '?') ? '&' : '?') . 'ok=' . $id); exit;
        }
    }
}
if (isset($_GET['ok'])) $msg = aviso('Reserva actualizada.');

$vista = (string)($_GET['vista'] ?? 'hoy');
if (!in_array($vista, ['hoy', 'proximas', 'pasadas', 'todas'], true)) $vista = 'hoy';
$hoy = date('Y-m-d');

// Filtros
$w = []; $a = [];
$sedeF = (string)($_GET['sede'] ?? '');
if (isset($sedesV[$sedeF])) { $w[] = 'sede = ?'; $a[] = $sedeF; }
else { $w[] = 'sede IN (' . implode(',', array_fill(0, count($sedesV), '?')) . ')'; array_push($a, ...array_keys($sedesV)); }
$estadoF = (string)($_GET['estado'] ?? '');
if (isset(estados_reserva()[$estadoF])) { $w[] = 'estado = ?'; $a[] = $estadoF; }
$ocF = (string)($_GET['ocasion'] ?? '');
if (in_array($ocF, ocasiones(), true)) { $w[] = 'ocasion = ?'; $a[] = $ocF; }
$q = ltrim(trim((string)($_GET['q'] ?? '')), '#');
if ($q !== '') { $l = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; $w[] = '(codigo LIKE ? OR nombre LIKE ?)'; array_push($a, $l, $l); }
$r = null;
if ($vista === 'hoy') { $w[] = 'fecha = ?'; $a[] = $hoy; $orden = 'hora ASC'; }
elseif ($vista === 'proximas') { $w[] = 'fecha > ?'; $a[] = $hoy; $orden = 'fecha ASC, hora ASC'; }
else {
    $r = rango_fechas(30);
    if ($vista === 'pasadas' && $r['hasta'] >= $hoy) $r['hasta'] = date('Y-m-d', strtotime('-1 day'));
    $campo = ($_GET['por'] ?? '') === 'solicitud' ? 'DATE(creado)' : 'fecha';
    $w[] = "$campo BETWEEN ? AND ?"; array_push($a, $r['desde'], $r['hasta']);
    $orden = 'fecha DESC, hora DESC';
}
$where = 'WHERE ' . implode(' AND ', $w);

if (($_GET['exportar'] ?? '') === '1') {
    $st = db()->prepare("SELECT * FROM reservas $where ORDER BY $orden"); $st->execute($a);
    $filas = (function () use ($st) { while ($x = $st->fetch()) yield [$x['codigo'], $x['fecha'], substr($x['hora'], 0, 5), sedes()[$x['sede']] ?? $x['sede'], $x['personas'], $x['ocasion'], $x['nombre'], estados_reserva()[$x['estado']] ?? $x['estado'], $x['creado'], $x['actualizado_por'], $x['nota_interna']]; })();
    exportar_csv('reservas-burger-hill', ['Código', 'Fecha', 'Hora', 'Sede', 'Personas', 'Ocasión', 'A nombre de', 'Estado', 'Solicitada el', 'Actualizada por', 'Nota interna'], $filas);
}

$pag = max(1, (int)($_GET['p'] ?? 1)); $porPag = 40;
$st = db()->prepare("SELECT COUNT(*), COALESCE(SUM(CASE WHEN estado <> 'cancelada' THEN personas END),0) FROM reservas $where"); $st->execute($a);
[$total, $pax] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
$st = db()->prepare("SELECT * FROM reservas $where ORDER BY $orden LIMIT $porPag OFFSET " . (($pag - 1) * $porPag));
$st->execute($a); $filas = $st->fetchAll();

// Contadores de las pestañas
$in = implode(',', array_fill(0, count($sedesV), '?'));
$st = db()->prepare("SELECT SUM(fecha = CURDATE() AND estado <> 'cancelada') hoy, SUM(fecha > CURDATE() AND estado <> 'cancelada') prox, SUM(fecha >= CURDATE() AND estado = 'pendiente') pend FROM reservas WHERE sede IN ($in)");
$st->execute(array_keys($sedesV)); $cnt = $st->fetch();

$qs = fn(array $c) => '?' . http_build_query(array_filter(array_merge($_GET, $c), fn($v) => $v !== null && $v !== ''));
$volver = $qs(['ok' => null]);
cabecera('Reservas', 'reservas.php', $vista === 'hoy');
?>
<div class="det-head"><h1>Reservas</h1>
  <?= es_super($u) ? pestanas(['reservas.php' => 'Histórico', 'reservas-dashboard.php' => 'Dashboard gerencial'], 'reservas.php') : '' ?>
</div>
<?= $msg ?>
<nav class="vistas" aria-label="Qué reservas ver">
  <a href="?vista=hoy"<?= $vista === 'hoy' ? ' class="on" aria-current="page"' : '' ?>>Hoy <b><?= (int)$cnt['hoy'] ?></b></a>
  <a href="?vista=proximas"<?= $vista === 'proximas' ? ' class="on" aria-current="page"' : '' ?>>Próximas <b><?= (int)$cnt['prox'] ?></b></a>
  <a href="?vista=pasadas"<?= $vista === 'pasadas' ? ' class="on" aria-current="page"' : '' ?>>Pasadas</a>
  <a href="?vista=todas"<?= $vista === 'todas' ? ' class="on" aria-current="page"' : '' ?>>Buscar en todo</a>
  <?php if ((int)$cnt['pend']): ?><a class="pend" href="?vista=todas&amp;estado=pendiente&amp;desde=<?= $hoy ?>&amp;hasta=<?= date('Y-m-d', strtotime('+60 days')) ?>"><?= (int)$cnt['pend'] ?> por confirmar</a><?php endif; ?>
</nav>

<?php
$extra = selector_sede($sedesV, $sedeF)
  . '<label>Estado<select name="estado"><option value="">Todos</option>' . implode('', array_map(fn($k, $t) => '<option value="' . $k . '"' . ($estadoF === $k ? ' selected' : '') . '>' . $t . '</option>', array_keys(estados_reserva()), estados_reserva())) . '</select></label>'
  . '<label>Ocasión<select name="ocasion"><option value="">Todas</option>' . implode('', array_map(fn($o) => '<option' . ($ocF === $o ? ' selected' : '') . '>' . e($o) . '</option>', ocasiones())) . '</select></label>'
  . '<label>Buscar<input type="search" name="q" value="' . e($q) . '" placeholder="Nombre o código"></label>';
if ($r) {
    $extra = '<label>Fechas de<select name="por"><option value="reserva">La reserva</option><option value="solicitud"' . (($_GET['por'] ?? '') === 'solicitud' ? ' selected' : '') . '>La solicitud</option></select></label>' . $extra;
    echo filtro_fechas($r, $extra, ['vista' => $vista]);
} else {
    echo '<form class="filtros" method="get"><input type="hidden" name="vista" value="' . e($vista) . '">' . $extra . '<button class="btn" type="submit">Filtrar</button></form>';
}
?>
<div class="resumen-lista">
  <p class="sub"><?= $vista === 'hoy' ? e(fecha_larga($hoy)) . ' · ' : '' ?><?= $total ?> reserva<?= $total === 1 ? '' : 's' ?> · <?= $pax ?> persona<?= $pax === 1 ? '' : 's' ?> (sin canceladas)</p>
  <a class="btn-sec" href="<?= e($qs(['exportar' => 1, 'p' => null, 'ok' => null])) ?>">Exportar a Excel</a>
</div>

<?php if (!$filas): ?>
  <p class="vacio"><?= $vista === 'hoy' ? 'No hay reservas para hoy.' : 'No hay reservas con estos filtros.' ?> Cuando alguien reserve desde la página, aparece aquí.</p>
<?php else: ?>
<div class="tabla-wrap"><table class="tabla resp">
  <thead><tr><?= $vista === 'hoy' ? '' : '<th>Fecha</th>' ?><th>Hora</th><th>Sede</th><th class="num">Personas</th><th>A nombre de</th><th>Ocasión</th><th>Estado</th><th><span class="vh">Acciones</span></th></tr></thead>
  <tbody>
  <?php $fechaAnt = null; foreach ($filas as $x): ?>
    <tr class="<?= $x['estado'] === 'cancelada' ? 'tachada' : '' ?>">
      <?php if ($vista !== 'hoy'): ?><td class="c-fecha"><?= date('d/m/Y', strtotime($x['fecha'])) ?><br><small><?= e(dias_semana()[(int)date('w', strtotime($x['fecha']))]) ?></small></td><?php endif; ?>
      <td class="hora"><?= e(hora12(substr($x['hora'], 0, 5))) ?></td>
      <td><?= e(sedes()[$x['sede']] ?? $x['sede']) ?></td>
      <td class="num c-pers"><b><?= (int)$x['personas'] ?></b></td>
      <td><a class="cod" href="reserva.php?id=<?= (int)$x['id'] ?>"><?= e($x['nombre'] ?: 'Sin nombre') ?></a><br><small>#<?= e($x['codigo']) ?><?= $x['nota_interna'] ? ' · 📝 nota' : '' ?></small></td>
      <td><?= $x['ocasion'] ? '<span class="tag">' . e($x['ocasion']) . '</span>' : '—' ?></td>
      <td><span class="est est-<?= e($x['estado']) ?>"><?= e(estados_reserva()[$x['estado']] ?? $x['estado']) ?></span></td>
      <td class="c-acc">
        <form method="post" class="cambio"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="volver" value="<?= e($volver) ?>">
          <label class="vh" for="e<?= (int)$x['id'] ?>">Cambiar estado</label>
          <select name="estado" id="e<?= (int)$x['id'] ?>" class="js-auto">
            <?php foreach (estados_reserva() as $k => $t): ?><option value="<?= $k ?>"<?= $x['estado'] === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
          </select>
          <button type="submit" class="btn-mini">Guardar</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php $paginas = (int)ceil($total / $porPag); if ($paginas > 1): ?>
  <nav class="pag" aria-label="Páginas">
    <?php if ($pag > 1): ?><a href="<?= e($qs(['p' => $pag - 1, 'ok' => null])) ?>">← Anteriores</a><?php endif; ?>
    <span>Página <?= $pag ?> de <?= $paginas ?></span>
    <?php if ($pag < $paginas): ?><a href="<?= e($qs(['p' => $pag + 1, 'ok' => null])) ?>">Siguientes →</a><?php endif; ?>
  </nav>
<?php endif; endif; ?>
<?php if ($vista === 'hoy'): ?><p class="sub peq">Esta vista se actualiza sola cada 2 minutos.</p><?php endif; ?>
<?php pie();
