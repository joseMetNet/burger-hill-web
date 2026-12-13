<?php
/* Panel Burger Hill — detalle de una reserva */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$sedesV = sedes_visibles($u);
$in = implode(',', array_fill(0, count($sedesV), '?'));
$id = (int)($_GET['id'] ?? 0);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $msg = aviso('La página estuvo abierta mucho tiempo. Intente de nuevo.', 'error');
    else {
        $estado = (string)($_POST['estado'] ?? '');
        $nota = mb_substr(trim((string)($_POST['nota'] ?? '')), 0, 1000);
        if (isset(estados_reserva()[$estado])) {
            db()->prepare("UPDATE reservas SET estado = ?, nota_interna = ?, actualizado = ?, actualizado_por = ? WHERE id = ? AND sede IN ($in)")
                ->execute([$estado, $nota ?: null, ahora(), $u['usuario'], $id, ...array_keys($sedesV)]);
            header('Location: reserva.php?id=' . $id . '&ok=1'); exit;
        }
    }
}
$st = db()->prepare("SELECT * FROM reservas WHERE id = ? AND sede IN ($in)");
$st->execute([$id, ...array_keys($sedesV)]); $x = $st->fetch();
if (!$x) { http_response_code(404); cabecera('Reserva no encontrada', 'reservas.php'); echo '<h1>Reserva no encontrada</h1><p><a href="reservas.php">Volver a reservas</a></p>'; pie(); exit; }
if (isset($_GET['ok'])) $msg = aviso('Reserva actualizada.');

cabecera('Reserva #' . $x['codigo'], 'reservas.php');
?>
<p class="migas"><a href="reservas.php?vista=<?= $x['fecha'] === date('Y-m-d') ? 'hoy' : ($x['fecha'] > date('Y-m-d') ? 'proximas' : 'pasadas') ?>">← Reservas</a></p>
<div class="det-head">
  <h1><?= e($x['nombre'] ?: 'Reserva sin nombre') ?></h1>
  <span class="est est-<?= e($x['estado']) ?>"><?= e(estados_reserva()[$x['estado']] ?? '') ?></span>
  <button type="button" class="btn-sec js-imprimir">Imprimir</button>
</div>
<p class="sub">Reserva #<?= e($x['codigo']) ?> · Solicitada desde la web el <?= date('d/m/Y \a \l\a\s g:i a', strtotime($x['creado'])) ?><?= $x['actualizado'] ? ' · Última actualización: ' . date('d/m/Y g:i a', strtotime($x['actualizado'])) . ' por ' . e($x['actualizado_por']) : '' ?></p>
<?= $msg ?>
<div class="det">
  <section class="caja">
    <h2>La reserva</h2>
    <dl class="datos">
      <dt>Día</dt><dd><?= e(fecha_larga($x['fecha'])) ?> de <?= date('Y', strtotime($x['fecha'])) ?></dd>
      <dt>Hora</dt><dd><?= e(hora12(substr($x['hora'], 0, 5))) ?></dd>
      <dt>Sede</dt><dd><?= e(sedes()[$x['sede']] ?? $x['sede']) ?></dd>
      <dt>Personas</dt><dd><?= (int)$x['personas'] ?></dd>
      <dt>Ocasión</dt><dd><?= e($x['ocasion'] ?: 'Sin ocasión especial') ?></dd>
      <dt>A nombre de</dt><dd><?= e($x['nombre'] ?: '(no lo escribió)') ?></dd>
    </dl>
    <p class="sub peq">El cliente envió esta reserva por WhatsApp a la sede con el código #<?= e($x['codigo']) ?>. Búsquelo en el chat para confirmarle.</p>
  </section>
  <section class="caja no-print">
    <h2>Gestionar</h2>
    <form method="post" class="form"><?= csrf_campo() ?>
      <label>Estado<select name="estado">
        <?php foreach (estados_reserva() as $k => $t): ?><option value="<?= $k ?>"<?= $x['estado'] === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
      </select></label>
      <label>Nota interna (solo la ve el equipo)<textarea name="nota" rows="4" maxlength="1000" placeholder="Ej.: pidieron mesa cerca de la pantalla"><?= e($x['nota_interna']) ?></textarea></label>
      <button class="btn" type="submit">Guardar</button>
    </form>
  </section>
</div>
<?php pie();
