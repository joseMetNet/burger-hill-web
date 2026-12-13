<?php
/* Panel Burger Hill — inicio: las opciones según el rol */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
require __DIR__ . '/../privado/lib/ga4.php';
$u = requiere_login();
$super = es_super($u);
$sedes = array_keys(sedes_visibles($u));
$in = implode(',', array_fill(0, count($sedes), '?'));

$st = db()->prepare("SELECT COUNT(*) n, COALESCE(SUM(personas),0) pax, SUM(estado = 'pendiente') pend FROM reservas WHERE fecha = CURDATE() AND estado <> 'cancelada' AND sede IN ($in)");
$st->execute($sedes); $hoy = $st->fetch();
$st = db()->prepare("SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente' AND fecha >= CURDATE() AND sede IN ($in)");
$st->execute($sedes); $porConfirmar = (int)$st->fetchColumn();

if ($super) {
    $r = db()->query("SELECT COUNT(*) n, AVG(estrellas) prom, SUM(atendida = 0 AND estrellas <= 3) alerta FROM resenas WHERE DATE(creado) >= '" . date('Y-m-d', strtotime('-29 days')) . "'")->fetch();
    $sinAtender = (int)db()->query('SELECT COUNT(*) FROM resenas WHERE atendida = 0 AND estrellas <= 3')->fetchColumn();
    $ga = null;
    if (ga4_configurado()) { try { $ga = ga4_tablero(date('Y-m-d', strtotime('-29 days')), date('Y-m-d')); } catch (Throwable $ex) { registrar_error('GA4: ' . $ex->getMessage()); } }
}
$hora = (int)date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

cabecera('Inicio', 'index.php');
?>
<h1 class="hola"><?= $saludo ?>, <?= e($u['nombre'] ?: $u['usuario']) ?></h1>
<p class="sub"><?= e(fecha_larga(date('Y-m-d'))) ?> · <?= $super ? 'Elija una opción.' : 'Desde aquí gestiona las reservas' . (count($sedes) === 1 ? ' de ' . e(sedes()[$sedes[0]]) : '') . '.' ?></p>

<div class="opciones<?= $super ? '' : ' una' ?>">
  <?php if ($super): ?>
  <a class="opcion op-resenas" href="resenas-dashboard.php">
    <span class="op-ico" aria-hidden="true">★</span>
    <h2>Reseñas</h2>
    <p>Histórico de todas las opiniones del Buzón del parche y dashboard gerencial.</p>
    <dl>
      <div><dt>Últimos 30 días</dt><dd><?= (int)$r['n'] ?></dd></div>
      <div><dt>Promedio</dt><dd><?= $r['n'] ? num((float)$r['prom'], 1) . ' ★' : '—' ?></dd></div>
      <div<?= $sinAtender ? ' class="alerta-num"' : '' ?>><dt>Bajas sin atender</dt><dd><?= $sinAtender ?></dd></div>
    </dl>
    <span class="op-ir">Entrar →</span>
  </a>
  <?php endif; ?>
  <a class="opcion op-reservas" href="reservas.php">
    <span class="op-ico" aria-hidden="true">◷</span>
    <h2>Reservas</h2>
    <p>Las reservas de hoy, las que vienen y el histórico<?= $super ? ', con su dashboard gerencial' : '' ?>.</p>
    <dl>
      <div><dt>Mesas hoy</dt><dd><?= (int)$hoy['n'] ?></dd></div>
      <div><dt>Personas hoy</dt><dd><?= (int)$hoy['pax'] ?></dd></div>
      <div<?= $porConfirmar ? ' class="alerta-num"' : '' ?>><dt>Por confirmar</dt><dd><?= $porConfirmar ?></dd></div>
    </dl>
    <span class="op-ir">Entrar →</span>
  </a>
  <?php if ($super): ?>
  <a class="opcion op-ga" href="analytics.php">
    <span class="op-ico" aria-hidden="true">↗</span>
    <h2>Google Analytics</h2>
    <p>Visitas de la página, de dónde llegan y qué hacen: pedir, reservar, opinar.</p>
    <dl>
      <?php if (!empty($ga)): ?>
      <div><dt>Visitantes 30 días</dt><dd><?= num($ga['usuarios']) ?></dd></div>
      <div><dt>Clics en «Pedir»</dt><dd><?= num($ga['eventos']['pedir_domicilio'] ?? 0) ?></dd></div>
      <div><dt>Reservas enviadas</dt><dd><?= num($ga['eventos']['reserva_enviada'] ?? 0) ?></dd></div>
      <?php else: ?>
      <div class="ancho"><dt>Estado</dt><dd class="peq"><?= ga4_configurado() ? 'Sin respuesta de Google' : 'Falta conectar' ?></dd></div>
      <?php endif; ?>
    </dl>
    <span class="op-ir">Entrar →</span>
  </a>
  <?php endif; ?>
</div>
<?php pie();
