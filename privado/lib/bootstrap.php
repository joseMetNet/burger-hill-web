<?php
/* Burger Hill — arranque común: configuración, base de datos y utilidades */
declare(strict_types=1);

if (!defined('BH')) define('BH', true);
ini_set('display_errors', '0');   // los errores van al registro del servidor, nunca a la pantalla
ini_set('log_errors', '1');

function bh_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $candidatos = array_filter([
        getenv('BH_CONFIG') ?: null,
        dirname(__DIR__, 3) . '/bh-config.php',   // /home/USUARIO/bh-config.php (recomendado, fuera de public_html)
        dirname(__DIR__) . '/config.php',          // public_html/privado/config.php (protegido por .htaccess)
    ]);
    foreach ($candidatos as $ruta) {
        if (is_file($ruta)) { $cfg = require $ruta; break; }
    }
    if (!is_array($cfg)) {
        http_response_code(500);
        exit('Falta el archivo de configuración bh-config.php. Revise la guía de instalación.');
    }
    date_default_timezone_set($cfg['zona_horaria'] ?? 'America/Bogota');
    return $cfg;
}

function es_sqlite(): bool { return (bh_config()['db']['driver'] ?? 'mysql') === 'sqlite'; }
function es_demo(): bool { return !empty(bh_config()['demo']); }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = bh_config()['db'];
    if (es_sqlite()) {   // solo para el ambiente de demostración
        require_once __DIR__ . '/sqlite.php';
        return $pdo = bh_sqlite($c['ruta']);
    }
    $pdo = new PDO(
        'mysql:host=' . $c['host'] . ';dbname=' . $c['nombre'] . ';charset=utf8mb4',
        $c['usuario'], $c['clave'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "'");
    bh_migrar($pdo);
    return $pdo;
}

/* Crea las tablas si no existen (no hace falta importar nada en phpMyAdmin) */
function bh_migrar(PDO $pdo): void {
    $o = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS reservas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(10) NOT NULL UNIQUE,
        creado DATETIME NOT NULL,
        actualizado DATETIME NULL,
        actualizado_por VARCHAR(60) NULL,
        sede VARCHAR(8) NOT NULL,
        fecha DATE NOT NULL,
        hora TIME NOT NULL,
        personas TINYINT UNSIGNED NOT NULL,
        ocasion VARCHAR(40) NULL,
        nombre VARCHAR(120) NULL,
        estado VARCHAR(12) NOT NULL DEFAULT 'pendiente',
        nota_interna VARCHAR(1000) NULL,
        ip_hash CHAR(64) NULL,
        INDEX (fecha), INDEX (creado), INDEX (estado), INDEX (sede)
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS resenas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(10) NOT NULL UNIQUE,
        creado DATETIME NOT NULL,
        sede VARCHAR(8) NOT NULL,
        estrellas TINYINT UNSIGNED NOT NULL,
        nps TINYINT UNSIGNED NOT NULL,
        comentario VARCHAR(2000) NULL,
        nombre VARCHAR(120) NULL,
        contacto VARCHAR(160) NULL,
        atendida TINYINT(1) NOT NULL DEFAULT 0,
        nota_interna VARCHAR(1000) NULL,
        actualizado DATETIME NULL,
        actualizado_por VARCHAR(60) NULL,
        ip_hash CHAR(64) NULL,
        INDEX (creado), INDEX (sede), INDEX (estrellas)
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(60) NOT NULL UNIQUE,
        nombre VARCHAR(120) NULL,
        rol VARCHAR(10) NOT NULL DEFAULT 'operario',
        sede VARCHAR(8) NOT NULL DEFAULT 'todas',
        activo TINYINT(1) NOT NULL DEFAULT 1,
        clave_hash VARCHAR(255) NOT NULL,
        sesion_version INT UNSIGNED NOT NULL DEFAULT 1,
        creado DATETIME NOT NULL,
        ultimo_acceso DATETIME NULL
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS accesos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        creado DATETIME NOT NULL,
        usuario VARCHAR(60) NOT NULL,
        exito TINYINT(1) NOT NULL,
        ip_hash CHAR(64) NOT NULL,
        navegador VARCHAR(160) NULL,
        INDEX (creado), INDEX (usuario)
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS intentos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tipo VARCHAR(20) NOT NULL,
        clave CHAR(64) NOT NULL,
        creado DATETIME NOT NULL,
        INDEX (tipo, clave, creado)
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS cache (
        clave VARCHAR(120) PRIMARY KEY,
        valor MEDIUMTEXT NOT NULL,
        expira DATETIME NOT NULL
    )$o");
}

/* ---------- catálogos ---------- */
function sedes(): array { return ['palo' => 'Palogrande', 'flo' => 'La Florida']; }
function ocasiones(): array { return ['Cumpleaños', 'Partido', 'Aniversario', 'Solo panas']; }
function estados_reserva(): array {
    return ['pendiente' => 'Por confirmar', 'confirmada' => 'Confirmada', 'cumplida' => 'Llegaron', 'no_asistio' => 'No llegaron', 'cancelada' => 'Cancelada'];
}
function roles(): array { return ['super' => 'Super administrador', 'operario' => 'Operario de tienda']; }
function dias_semana(): array { return ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']; }

/* ---------- utilidades ---------- */
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function num(int|float $v, int $dec = 0): string { return number_format((float)$v, $dec, ',', '.'); }
function ahora(): string { return date('Y-m-d H:i:s'); }
function ip_hash(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash('sha256', $ip . '|' . (bh_config()['clave_instalacion'] ?? 'bh'));
}
function codigo_nuevo(string $letra): string { return $letra . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)); }
function hora12(string $hhmm): string {
    [$h, $m] = array_map('intval', explode(':', $hhmm));
    return ($h % 12 ?: 12) . ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ($h >= 12 ? ' p. m.' : ' a. m.');
}
function fecha_larga(string $ymd): string {
    $t = strtotime($ymd);
    $m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    return dias_semana()[(int)date('w', $t)] . ' ' . date('j', $t) . ' de ' . $m[(int)date('n', $t) - 1];
}

/* Límite de intentos: true si aún se permite */
function limite_ok(string $tipo, int $max, int $segundos, ?string $clave = null): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM intentos WHERE tipo = ? AND clave = ? AND creado > ?');
    $st->execute([$tipo, $clave ?? ip_hash(), date('Y-m-d H:i:s', time() - $segundos)]);
    return (int)$st->fetchColumn() < $max;
}
function limite_registrar(string $tipo, ?string $clave = null): void {
    db()->prepare('INSERT INTO intentos (tipo, clave, creado) VALUES (?, ?, ?)')->execute([$tipo, $clave ?? ip_hash(), ahora()]);
    if (random_int(1, 50) === 1) db()->prepare('DELETE FROM intentos WHERE creado < ?')->execute([date('Y-m-d H:i:s', time() - 2 * 86400)]);
}

/* Caché simple en la base de datos */
function cache_get(string $clave): mixed {
    $st = db()->prepare('SELECT valor FROM cache WHERE clave = ? AND expira > ?');
    $st->execute([$clave, ahora()]);
    $v = $st->fetchColumn();
    return $v === false ? null : json_decode($v, true);
}
function cache_set(string $clave, mixed $valor, int $segundos): void {
    db()->prepare('REPLACE INTO cache (clave, valor, expira) VALUES (?, ?, ?)')
        ->execute([$clave, json_encode($valor, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s', time() + $segundos)]);
}

function registrar_error(string $msg): void { @error_log('[BurgerHill] ' . $msg); }

/* ---------- API pública (formularios de la web) ---------- */
function api_responder(int $codigo, array $datos): never {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/* Responde al navegador y deja seguir el script (para enviar el correo sin demorar al cliente) */
function api_responder_y_seguir(array $datos): void {
    ignore_user_abort(true);
    $j = json_encode($datos, JSON_UNESCAPED_UNICODE);
    http_response_code(200);
    header('Content-Length: ' . strlen($j));
    header('Connection: close');
    echo $j;
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); else { @ob_end_flush(); flush(); }
}

/* Valida método, origen y tamaño; devuelve el JSON recibido */
function api_entrada(): array {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') api_responder(405, ['ok' => false, 'error' => 'Método no permitido']);
    $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origen !== '') {
        $o = parse_url($origen);
        $hostOrigen = strtolower(($o['host'] ?? '') . (isset($o['port']) ? ':' . $o['port'] : ''));
        if ($hostOrigen !== strtolower($_SERVER['HTTP_HOST'] ?? '')) api_responder(403, ['ok' => false, 'error' => 'Origen no permitido']);
    }
    $d = json_decode((string)file_get_contents('php://input', false, null, 0, 12000), true);
    if (!is_array($d)) api_responder(400, ['ok' => false, 'error' => 'Datos no válidos']);
    return $d;
}

function texto_limpio(array $d, string $k, int $max): ?string {
    $v = isset($d[$k]) && is_scalar($d[$k]) ? trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$d[$k]) ?? '') : '';
    $v = mb_substr($v, 0, $max);
    return $v === '' ? null : $v;
}
