<?php
/* Panel Burger Hill — histórico de reseñas (Buzón del parche) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
require __DIR__ . '/../privado/lib/resenas.php';
$u = requiere_super();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $msg = aviso('La página estuvo abierta mucho tiempo. Intente de nuevo.', 'error');
    else {
        $id = (int)($_POST['id'] ?? 0);
        if (isset($_POST['atendida'])) db()->prepare('UPDATE resenas SET atendida = ?, actualizado = ?, actualizado_por = ? WHERE id = ?')->execute([(int)$_POST['atendida'] ? 1 : 0, ahora(), $u['usuario'], $id]);
        if (isset($_POST['nota'])) db()->prepare('UPDATE resenas SET nota_interna = ?, actualizado = ?, actualizado_por = ? WHERE id = ?')->execute([mb_substr(trim((string)$_POST['nota']), 0, 1000) ?: null, ahora(), $u['usuario'], $id]);
        $volver = (string)($_POST['volver'] ?? '');
        $destino = preg_match('#^(resenas|resenas-dashboard)\.php(\?[^\r\n]*)?$#', $volver) ? $volver : 'resenas.php';
        header('Location: ' . $destino . '#r' . $id); exit;
    }
}

[$where, $a, $r] = filtros_resenas('todo');

if (($_GET['exportar'] ?? '') === '1') {
    $st = db()->prepare("SELECT * FROM resenas $where ORDER BY creado DESC"); $st->execute($a);
    $filas = (function () use ($st) { while ($x = $st->fetch()) yield [$x['codigo'], $x['creado'], sedes()[$x['sede']] ?? $x['sede'], $x['estrellas'], $x['nps'], tipos_nps()[tipo_nps((int)$x['nps'])], $x['comentario'], $x['nombre'], $x['contacto'], $x['atendida'] ? 'Sí' : 'No', $x['nota_interna']]; })();
    exportar_csv('resenas-burger-hill', ['Código', 'Fecha', 'Sede', 'Estrellas', 'Recomendaría (0-10)', 'Tipo', 'Comentario', 'Nombre', 'Contacto', 'Atendida', 'Nota interna'], $filas);
}

$pag = max(1, (int)($_GET['p'] ?? 1)); $porPag = 30;
$st = db()->prepare("SELECT COUNT(*) n, AVG(estrellas) prom FROM resenas $where"); $st->execute($a); $tot = $st->fetch(); $total = (int)$tot['n'];
$st = db()->prepare("SELECT * FROM resenas $where ORDER BY creado DESC LIMIT $porPag OFFSET " . (($pag - 1) * $porPag)); $st->execute($a); $filas = $st->fetchAll();
$sinAtender = (int)db()->query('SELECT COUNT(*) FROM resenas WHERE atendida = 0 AND estrellas <= 3')->fetchColumn();

$qs = fn(array $c) => '?' . http_build_query(array_filter(array_merge($_GET, $c), fn($v) => $v !== null && $v !== ''));
$sel = fn(string $name, array $ops, string $tit) => '<label>' . $tit . '<select name="' . $name . '"><option value="">Todas</option>' . implode('', array_map(fn($k, $t) => '<option value="' . e((string)$k) . '"' . ((string)($_GET[$name] ?? '') === (string)$k ? ' selected' : '') . '>' . e($t) . '</option>', array_keys($ops), $ops)) . '</select></label>';
$extra = selector_sede(sedes(), (string)($_GET['sede'] ?? ''))
    . $sel('estrellas', [5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'], 'Estrellas')
    . $sel('nps', tipos_nps(), 'Recomendación')
    . $sel('atendida', ['0' => 'Sin atender', '1' => 'Atendidas'], 'Gestión')
    . '<label class="check"><input type="checkbox" name="comentario" value="1"' . (($_GET['comentario'] ?? '') === '1' ? ' checked' : '') . '> Solo con comentario</label>'
    . '<label>Buscar<input type="search" name="q" value="' . e($_GET['q'] ?? '') . '" placeholder="Palabra, nombre o contacto"></label>';

cabecera('Reseñas', 'resenas.php');
?>
<div class="det-head"><h1>Reseñas</h1><?= pestanas(['resenas.php' => 'Histórico', 'resenas-dashboard.php' => 'Dashboard gerencial'], 'resenas.php') ?></div>
<?= $msg ?>
<?php if ($sinAtender): ?><p class="aviso alerta-suave"><a href="?atendida=0&amp;bajas=1&amp;periodo=todo">Hay <?= $sinAtender ?> reseña<?= $sinAtender === 1 ? '' : 's' ?> de 3 estrellas o menos sin atender →</a></p><?php endif; ?>
<?= filtro_fechas($r, $extra) ?>
<div class="resumen-lista">
  <p class="sub"><?= num($total) ?> reseña<?= $total === 1 ? '' : 's' ?><?= $total ? ' · Promedio ' . num((float)$tot['prom'], 1) . ' ★' : '' ?> · Del <?= date('d/m/Y', strtotime($r['desde'])) ?> al <?= date('d/m/Y', strtotime($r['hasta'])) ?></p>
  <a class="btn-sec" href="<?= e($qs(['exportar' => 1, 'p' => null])) ?>">Exportar a Excel</a>
</div>
<?php if (!$filas): ?>
  <p class="vacio">No hay reseñas con estos filtros. Cuando alguien califique su visita en el «Buzón del parche» de la página, aparece aquí.</p>
<?php else: ?>
  <div class="resenas"><?php foreach ($filas as $x) echo tarjeta_resena($x, true, 'resenas.php' . $qs([])); ?></div>
  <?php $paginas = (int)ceil($total / $porPag); if ($paginas > 1): ?>
  <nav class="pag" aria-label="Páginas">
    <?php if ($pag > 1): ?><a href="<?= e($qs(['p' => $pag - 1])) ?>">← Más recientes</a><?php endif; ?>
    <span>Página <?= $pag ?> de <?= $paginas ?></span>
    <?php if ($pag < $paginas): ?><a href="<?= e($qs(['p' => $pag + 1])) ?>">Más antiguas →</a><?php endif; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
<?php pie();
