<?php
/* Burger Hill — guarda la opinión del «Buzón del parche».
   La llama index.html cuando el cliente toca «Enviar mi opinión». */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/bootstrap.php';
require __DIR__ . '/../privado/lib/correo.php';

$d = api_entrada();
if (!empty($d['web'])) api_responder(200, ['ok' => true]);   // trampa para robots

try {
    if (!limite_ok('opinion', 10, 3600)) api_responder(429, ['ok' => false, 'error' => 'Demasiadas opiniones seguidas. Intenta más tarde.']);
} catch (Throwable $ex) {
    registrar_error('BD: ' . $ex->getMessage());
    api_responder(503, ['ok' => false, 'error' => 'Servicio no disponible']);
}

$sede = (string)($d['sede'] ?? '');
$est = (int)($d['estrellas'] ?? 0);
$nps = isset($d['nps']) && is_numeric($d['nps']) ? (int)$d['nps'] : -1;
$codigo = strtoupper((string)($d['codigo'] ?? ''));
if (!isset(sedes()[$sede]) || $est < 1 || $est > 5 || $nps < 0 || $nps > 10) api_responder(422, ['ok' => false, 'error' => 'Datos incompletos']);
if (!preg_match('/^O[0-9A-Z]{6}$/', $codigo)) $codigo = codigo_nuevo('O');

try {
    $st = db()->prepare('SELECT id FROM resenas WHERE codigo = ?');
    $st->execute([$codigo]);
    $campos = [$sede, $est, $nps, texto_limpio($d, 'comentario', 2000), texto_limpio($d, 'nombre', 120), texto_limpio($d, 'contacto', 160)];
    if ($id = $st->fetchColumn()) {
        // El cliente corrigió algo y volvió a enviar: se actualiza la misma opinión
        db()->prepare('UPDATE resenas SET sede = ?, estrellas = ?, nps = ?, comentario = ?, nombre = ?, contacto = ? WHERE id = ?')->execute([...$campos, $id]);
        api_responder(200, ['ok' => true, 'codigo' => $codigo, 'repetido' => true]);
    }
    db()->prepare('INSERT INTO resenas (codigo, creado, sede, estrellas, nps, comentario, nombre, contacto, ip_hash) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$codigo, ahora(), ...$campos, ip_hash()]);
    limite_registrar('opinion');
} catch (Throwable $ex) {
    registrar_error('Guardar opinión: ' . $ex->getMessage());
    api_responder(503, ['ok' => false, 'error' => 'No se pudo guardar la opinión']);
}
// Responder primero y avisar por correo después
api_responder_y_seguir(['ok' => true, 'codigo' => $codigo]);
aviso_opinion(['sede' => $sede, 'estrellas' => $est, 'nps' => $nps, 'comentario' => $campos[3], 'nombre' => $campos[4], 'contacto' => $campos[5]]);
