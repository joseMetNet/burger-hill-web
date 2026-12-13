<?php
/* Panel Burger Hill — dashboard de Google Analytics 4 */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
require __DIR__ . '/../privado/lib/ga4.php';
requiere_super();

$r = rango_fechas(30);
if ($r['periodo'] === 'todo') $r['desde'] = max($r['desde'], date('Y-m-d', strtotime('-14 months')));
$ga = null; $gaError = '';
if (ga4_configurado()) {
    try { $ga = ga4_tablero($r['desde'], $r['hasta']); } catch (Throwable $ex) { $gaError = $ex->getMessage(); registrar_error('GA4: ' . $gaError); }
}
function traducir(string $s): string {
    return ['Direct' => 'Directo (escriben la dirección)', 'Organic Search' => 'Google y buscadores', 'Organic Social' => 'Redes sociales', 'Referral' => 'Otros sitios',
        'Paid Search' => 'Anuncios en buscadores', 'Paid Social' => 'Anuncios en redes', 'Unassigned' => 'Sin asignar', 'Email' => 'Correo', 'Organic Video' => 'Video',
        'mobile' => 'Celular', 'desktop' => 'Computador', 'tablet' => 'Tableta', '(direct)' => 'Directo', '(not set)' => 'Sin dato',
        'l.instagram.com' => 'Instagram', 'instagram.com' => 'Instagram', 'm.facebook.com' => 'Facebook', 'l.facebook.com' => 'Facebook', 'lm.facebook.com' => 'Facebook'][$s] ?? $s;
}
$tr = fn(array $l) => array_map(fn($f) => [traducir((string)$f[0]), $f[1]], $l);
$min = fn(int $s) => floor($s / 60) . ' min ' . ($s % 60) . ' s';
$delta = function (int $act, int $ant) {
    if (!$ant) return '';
    $d = round(($act - $ant) / $ant * 100);
    return '<em class="delta ' . ($d >= 0 ? 'sube' : 'baja') . '">' . ($d >= 0 ? '▲ ' : '▼ ') . abs($d) . ' % vs periodo anterior</em>';
};

cabecera('Google Analytics', 'analytics.php');
?>
<div class="det-head"><h1>Google Analytics</h1></div>
<?= filtro_fechas($r) ?>
<?php if (!ga4_configurado()): ?>
  <section class="caja vacio">
    <h2>Falta conectar Google Analytics con el panel</h2>
    <p>Para ver aquí las visitas de la página hay que hacer dos cosas (están en la guía de instalación, paso 8):</p>
    <ol class="pasos"><li>Poner el ID de medición de Google Analytics (G-…) en <code>js/analytics.js</code> para que la página empiece a medir.</li>
    <li>Crear la cuenta de servicio de Google y completar la sección «ga4» de <code>bh-config.php</code> para que el panel pueda leer esas cifras.</li></ol>
  </section>
<?php elseif ($gaError): ?>
  <p class="aviso error">No se pudieron traer los datos de Google Analytics: <?= e($gaError) ?></p>
<?php else: $conv = $ga['sesiones'] ? (($ga['eventos']['pedir_domicilio'] ?? 0) + ($ga['eventos']['reserva_enviada'] ?? 0)) / $ga['sesiones'] * 100 : 0; ?>
  <?php if (ga4_demo()): ?><p class="aviso alerta-suave">Cifras de ejemplo para ver el tablero. Al conectar la propiedad real de Google Analytics aquí salen los datos de verdad.</p><?php endif; ?>
  <p class="sub">Del <?= date('d/m/Y', strtotime($r['desde'])) ?> al <?= date('d/m/Y', strtotime($r['hasta'])) ?> · Se compara con el periodo anterior de la misma duración.</p>
  <div class="kpis">
    <div><b><?= num($ga['usuarios']) ?></b><span>Visitantes</span><?= $delta($ga['usuarios'], $ga['ant']['usuarios']) ?></div>
    <div><b><?= num($ga['nuevos']) ?></b><span>Visitantes nuevos</span></div>
    <div><b><?= num($ga['sesiones']) ?></b><span>Visitas</span><?= $delta($ga['sesiones'], $ga['ant']['sesiones']) ?></div>
    <div><b><?= num($ga['vistas']) ?></b><span>Páginas vistas</span></div>
    <div><b><?= $ga['interaccion'] ?> %</b><span>Visitas con interacción</span></div>
    <div><b><?= $min($ga['duracion']) ?></b><span>Tiempo promedio por visita</span></div>
  </div>
  <h2>Lo que hacen en la página</h2>
  <div class="kpis">
    <?php foreach (ga4_eventos() as $k => $t): ?><div><b><?= num($ga['eventos'][$k] ?? 0) ?></b><span><?= e($t) ?></span></div><?php endforeach; ?>
    <div class="ojo-suave"><b><?= num($conv, 1) ?> %</b><span>Visitas que terminan en pedido o reserva</span></div>
  </div>
  <section class="caja"><h3>Visitantes por día</h3><?= barras_svg($ga['por_dia'], 'Visitantes por día') ?></section>
  <div class="grid2">
    <section class="caja"><h3>Días de más visitas</h3><?= barras_svg($ga['por_dia_sem'], 'Visitantes por día de la semana', 170, 'mostaza', 380) ?></section>
    <section class="caja"><h3>Horas de más visitas</h3><?= barras_svg($ga['por_hora'], 'Visitantes por hora', 170, 'mostaza', 380) ?></section>
    <section class="caja"><h3>Cómo llegan</h3><?= ranking($tr($ga['canales'])) ?></section>
    <section class="caja"><h3>Desde dónde</h3><?= ranking($tr($ga['fuentes'])) ?></section>
    <section class="caja"><h3>Ciudades</h3><?= ranking($tr($ga['ciudades'])) ?></section>
    <section class="caja"><h3>Dispositivos</h3><?= ranking($tr($ga['dispositivos'])) ?></section>
  </div>
  <p class="sub peq">Datos de Google Analytics consultados el <?= date('d/m/Y g:i a', strtotime($ga['actualizado'])) ?>. Se refrescan cada hora. Las cifras de hoy pueden tardar unas horas en aparecer completas.</p>
<?php endif; ?>
<?php pie();
