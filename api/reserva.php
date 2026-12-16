<?php
/* Burger Hill — guarda la reserva armada en la web.
   La llama index.html justo cuando el cliente toca «Reservar por WhatsApp». */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/bootstrap.php';
require __DIR__ . '/../privado/lib/correo.php';

$d = api_entrada();
if (!empty($d['web'])) api_responder(200, ['ok' => true]);   // trampa para robots

try {
    if (!limite_ok('reserva', 15, 3600)) api_responder(429, ['ok' => false, 'error' => 'Demasiadas reservas seguidas. Intenta más tarde.']);
} catch (Throwable $ex) {
    registrar_error('BD: ' . $ex->getMessage());
    api_responder(503, ['ok' => false, 'error' => 'Servicio no disponible']);
}

$sede = (string)($d['sede'] ?? '');
$fecha = (string)($d['fecha'] ?? '');
$min = (int)($d['hora'] ?? -1);
$pax = (int)($d['personas'] ?? 0);
$ocasion = texto_limpio($d, 'ocasion', 40);
$codigo = strtoupper((string)($d['codigo'] ?? ''));

$err = null;
if (!isset(sedes()[$sede])) $err = 'Sede no válida';
elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !checkdate((int)substr($fecha, 5, 2), (int)substr($fecha, 8, 2), (int)substr($fecha, 0, 4))) $err = 'Fecha no válida';
elseif ($fecha < date('Y-m-d', strtotime('-1 day')) || $fecha > date('Y-m-d', strtotime('+31 days'))) $err = 'Fecha fuera de rango';
elseif (in_array((int)date('w', strtotime($fecha)), [5, 6], true)) $err = 'Viernes y sábados no se reciben reservas';
elseif ($min < 0 || $min > 1439) $err = 'Hora no válida';
elseif ($pax < 1 || $pax > 20) $err = 'Número de personas no válido';
elseif ($ocasion !== null && !in_array($ocasion, ocasiones(), true)) $ocasion = null;
if ($err) api_responder(422, ['ok' => false, 'error' => $err]);
if (!preg_match('/^R[0-9A-Z]{6}$/', $codigo)) $codigo = codigo_nuevo('R');

try {
    $st = db()->prepare('SELECT id FROM reservas WHERE codigo = ?');
    $st->execute([$codigo]);
    if ($st->fetchColumn()) api_responder(200, ['ok' => true, 'codigo' => $codigo, 'repetido' => true]);
    $reg = ['codigo' => $codigo, 'sede' => $sede, 'fecha' => $fecha, 'hora' => sprintf('%02d:%02d:00', intdiv($min, 60), $min % 60),
            'personas' => $pax, 'ocasion' => $ocasion, 'nombre' => texto_limpio($d, 'nombre', 120)];
    db()->prepare('INSERT INTO reservas (codigo, creado, sede, fecha, hora, personas, ocasion, nombre, ip_hash) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$codigo, ahora(), $sede, $fecha, $reg['hora'], $pax, $ocasion, $reg['nombre'], ip_hash()]);
    $reg['id'] = (int)db()->lastInsertId();
    limite_registrar('reserva');
} catch (Throwable $ex) {
    registrar_error('Guardar reserva: ' . $ex->getMessage());
    api_responder(503, ['ok' => false, 'error' => 'No se pudo guardar la reserva']);
}
// Responder primero y avisar por correo después
api_responder_y_seguir(['ok' => true, 'codigo' => $codigo]);
aviso_reserva($reg);
