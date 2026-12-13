<?php
/* Burger Hill — base SQLite SOLO para el ambiente de demostración (Vercel).
   En BanaHosting se usa MySQL; este archivo no se carga allí. */
declare(strict_types=1);

function bh_sqlite(string $ruta): PDO {
    $nueva = !is_file($ruta);
    $op = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    $pdo = class_exists('Pdo\\Sqlite') ? PDO::connect('sqlite:' . $ruta, null, null, $op) : new PDO('sqlite:' . $ruta, null, null, $op);
    $pdo->exec('PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 3000');
    // Funciones de MySQL que usa el panel
    $f = [
        'CURDATE' => [fn() => date('Y-m-d'), 0],
        'NOW' => [fn() => date('Y-m-d H:i:s'), 0],
        'DATE_FORMAT' => [fn($d, $fmt) => $d === null ? null : date(strtr($fmt, ['%Y' => 'Y', '%m' => 'm', '%d' => 'd']), strtotime($d)), 2],
        'DAYOFWEEK' => [fn($d) => $d === null ? null : (int)date('w', strtotime($d)) + 1, 1],
        'HOUR' => [fn($t) => $t === null ? null : (int)substr($t, 0, 2), 1],
        'DATEDIFF' => [fn($a, $b) => ($a === null || $b === null) ? null : (int)round((strtotime(substr($a, 0, 10)) - strtotime(substr($b, 0, 10))) / 86400), 2],
    ];
    foreach ($f as $n => [$fn, $args]) method_exists($pdo, 'createFunction') ? $pdo->createFunction($n, $fn, $args) : $pdo->sqliteCreateFunction($n, $fn, $args);
    $pdo->exec("CREATE TABLE IF NOT EXISTS reservas (id INTEGER PRIMARY KEY AUTOINCREMENT, codigo TEXT NOT NULL UNIQUE, creado TEXT NOT NULL, actualizado TEXT, actualizado_por TEXT,
        sede TEXT NOT NULL, fecha TEXT NOT NULL, hora TEXT NOT NULL, personas INTEGER NOT NULL, ocasion TEXT, nombre TEXT, estado TEXT NOT NULL DEFAULT 'pendiente', nota_interna TEXT, ip_hash TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS resenas (id INTEGER PRIMARY KEY AUTOINCREMENT, codigo TEXT NOT NULL UNIQUE, creado TEXT NOT NULL, sede TEXT NOT NULL, estrellas INTEGER NOT NULL,
        nps INTEGER NOT NULL, comentario TEXT, nombre TEXT, contacto TEXT, atendida INTEGER NOT NULL DEFAULT 0, nota_interna TEXT, actualizado TEXT, actualizado_por TEXT, ip_hash TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario TEXT NOT NULL UNIQUE COLLATE NOCASE, nombre TEXT, rol TEXT NOT NULL DEFAULT 'operario',
        sede TEXT NOT NULL DEFAULT 'todas', activo INTEGER NOT NULL DEFAULT 1, clave_hash TEXT NOT NULL, sesion_version INTEGER NOT NULL DEFAULT 1, creado TEXT NOT NULL, ultimo_acceso TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS accesos (id INTEGER PRIMARY KEY AUTOINCREMENT, creado TEXT NOT NULL, usuario TEXT NOT NULL, exito INTEGER NOT NULL, ip_hash TEXT NOT NULL, navegador TEXT)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS intentos (id INTEGER PRIMARY KEY AUTOINCREMENT, tipo TEXT NOT NULL, clave TEXT NOT NULL, creado TEXT NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS cache (clave TEXT PRIMARY KEY, valor TEXT NOT NULL, expira TEXT NOT NULL)");
    if ($nueva || !(int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()) bh_demo_semilla($pdo);
    return $pdo;
}

/* Datos inventados para mostrar el panel funcionando */
function bh_demo_semilla(PDO $db): void {
    $cfg = bh_config();
    $db->beginTransaction();
    $u = $db->prepare('INSERT OR IGNORE INTO usuarios (usuario, nombre, rol, sede, clave_hash, creado) VALUES (?,?,?,?,?,?)');
    foreach ($cfg['demo_usuarios'] ?? [] as $x) $u->execute([$x[0], $x[1], $x[2], $x[3], password_hash($x[4], PASSWORD_DEFAULT), ahora()]);
    mt_srand(7);
    $nombres = ['Camilo', 'Valentina', 'Santiago', 'Laura', 'Andrés', 'Juliana', 'Mateo', 'Daniela', 'Felipe', 'Sara', 'Juan Pablo', 'Mariana', 'Sebastián', 'Isabella', 'David', 'Paula'];
    $ocas = [null, null, 'Cumpleaños', 'Partido', 'Aniversario', 'Solo panas', 'Partido'];
    $st = $db->prepare('INSERT OR IGNORE INTO reservas (codigo, creado, sede, fecha, hora, personas, ocasion, nombre, estado, ip_hash) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $hoy = strtotime(date('Y-m-d 12:00:00'));
    for ($i = 0; $i < 300; $i++) {
        $off = mt_rand(-95, 14); $t = $hoy + $off * 86400; $w = (int)date('w', $t);
        if ($w === 5 || $w === 6) continue;
        $sede = mt_rand(0, 100) < 60 ? 'palo' : 'flo';
        $ini = ($sede === 'palo' ? ($w >= 1 && $w <= 4) : ($w === 1 || $w === 2)) ? 16 : 12;
        $h = ($w === 3 || $w === 4) ? mt_rand(18, 20) : mt_rand($ini, 20); $m = mt_rand(0, 1) * 30;
        $creado = date('Y-m-d H:i:s', min(time() - mt_rand(600, 30000), $t - mt_rand(0, 6) * 86400 - mt_rand(3600, 40000)));
        $pax = [2, 2, 2, 3, 4, 4, 4, 5, 6, 6, 8, 10, 12][mt_rand(0, 12)];
        if ($off < 0) { $r = mt_rand(0, 100); $est = $r < 72 ? 'cumplida' : ($r < 84 ? 'no_asistio' : ($r < 94 ? 'cancelada' : 'confirmada')); }
        elseif ($off === 0) $est = mt_rand(0, 100) < 60 ? 'confirmada' : 'pendiente';
        else $est = mt_rand(0, 100) < 45 ? 'confirmada' : 'pendiente';
        $st->execute(['R' . strtoupper(substr(md5('r' . $i), 0, 6)), $creado, $sede, date('Y-m-d', $t), sprintf('%02d:%02d:00', $h, $m), $pax, $ocas[mt_rand(0, 6)], $nombres[mt_rand(0, 15)] . ' ' . chr(65 + mt_rand(0, 20)) . '.', $est, 'demo']);
    }
    $buenos = ['La smash hot american es brutal, volveremos con los panas', 'Excelente atención, la pola BBC bien fría', 'Muy buen ambiente para ver el partido, las papas deliciosas', 'La burger buenísima y el servicio rápido', 'Los niños felices con el futbolito y el menú infantil', 'Brutal el tinto de verano, el parche perfecto', 'Todo muy rico, la salsa de tocineta una chimba', null, null, 'Excelente música y buen ambiente'];
    $malos = ['La burger llegó fría y demoraron mucho', 'Mucho ruido, no se podía hablar, el servicio lento', 'Demoraron mucho con la cuenta', 'Las papas llegaron frías', 'El partido sin sonido y la atención lenta', null];
    $st = $db->prepare('INSERT OR IGNORE INTO resenas (codigo, creado, sede, estrellas, nps, comentario, nombre, contacto, atendida, ip_hash) VALUES (?,?,?,?,?,?,?,?,?,?)');
    for ($i = 0; $i < 150; $i++) {
        $t = time() - mt_rand(3600, 100 * 86400);
        $est = [5, 5, 5, 5, 5, 4, 4, 4, 4, 3, 3, 2, 1][mt_rand(0, 12)];
        $nps = $est >= 5 ? mt_rand(9, 10) : ($est === 4 ? mt_rand(7, 10) : ($est === 3 ? mt_rand(5, 8) : mt_rand(0, 5)));
        $com = $est >= 4 ? $buenos[mt_rand(0, 9)] : $malos[mt_rand(0, 5)];
        $tiene = mt_rand(0, 100) < 45;
        $st->execute(['O' . strtoupper(substr(md5('o' . $i), 0, 6)), date('Y-m-d H:i:s', $t), mt_rand(0, 100) < 58 ? 'palo' : 'flo', $est, $nps, $com, mt_rand(0, 100) < 60 ? $nombres[mt_rand(0, 15)] : null,
            $tiene ? (mt_rand(0, 1) ? '300' . mt_rand(1000000, 9999999) : 'cliente' . mt_rand(1, 99) . '@ejemplo.com') : null, $est <= 3 && $t < time() - 10 * 86400 ? 1 : 0, 'demo']);
    }
    $db->commit();
}

/* Cifras inventadas de Google Analytics para mostrar el tablero en la demostración */
function bh_demo_ga(string $desde, string $hasta): array {
    mt_srand(crc32($desde . $hasta));
    $dias = (int)((strtotime($hasta) - strtotime($desde)) / 86400) + 1;
    $porDia = []; $tot = 0;
    for ($t = strtotime($desde); $t <= strtotime($hasta); $t += 86400) {
        $w = (int)date('w', $t); $v = mt_rand(35, 70) + ($w >= 4 || $w === 0 ? mt_rand(30, 60) : 0);
        $porDia[date('d/m', $t)] = $v; $tot += $v;
    }
    $horas = array_fill_keys(array_map(fn($h) => ($h % 12 ?: 12) . ($h >= 12 ? 'pm' : 'am'), range(0, 23)), 0);
    foreach ($horas as $k => $_) { $h = (int)$k % 12 + (str_ends_with($k, 'pm') ? 12 : 0); $horas[$k] = (int)round($tot * [0,0,0,0,0,0,0,1,1,2,3,4,6,6,5,4,5,7,10,12,11,8,5,2][$h] / 100); }
    $sem = []; foreach (['Dom' => 17, 'Lun' => 10, 'Mar' => 10, 'Mié' => 11, 'Jue' => 14, 'Vie' => 19, 'Sáb' => 19] as $k => $p) $sem[$k] = (int)round($tot * $p / 100);
    $s = (int)round($tot * 1.25);
    return [
        'usuarios' => $tot, 'nuevos' => (int)round($tot * .78), 'sesiones' => $s, 'vistas' => (int)round($s * 1.6), 'interaccion' => 63, 'duracion' => 104,
        'ant' => ['usuarios' => (int)round($tot * .86), 'sesiones' => (int)round($s * .88), 'vistas' => (int)round($s * 1.5)],
        'eventos' => ['pedir_domicilio' => (int)round($s * .09), 'reserva_enviada' => (int)round($s * .035), 'opinion_enviada' => (int)round($s * .012), 'contact' => (int)round($s * .04),
            'click_instagram' => (int)round($s * .05), 'como_llegar' => (int)round($s * .02), 'patrocinador' => max(1, (int)round($s * .002)), 'video_play' => (int)round($s * .3)],
        'por_dia' => $porDia, 'por_hora' => $horas, 'por_dia_sem' => $sem,
        'canales' => [['Organic Social', (int)round($s * .46)], ['Direct', (int)round($s * .24)], ['Organic Search', (int)round($s * .21)], ['Referral', (int)round($s * .06)], ['Unassigned', (int)round($s * .03)]],
        'fuentes' => [['l.instagram.com', (int)round($s * .38)], ['(direct)', (int)round($s * .24)], ['google', (int)round($s * .21)], ['m.facebook.com', (int)round($s * .08)], ['burgerhill.bibisoft.co', (int)round($s * .05)]],
        'ciudades' => [['Manizales', (int)round($tot * .71)], ['Villamaría', (int)round($tot * .09)], ['Bogotá', (int)round($tot * .07)], ['Pereira', (int)round($tot * .05)], ['Medellín', (int)round($tot * .03)]],
        'dispositivos' => [['mobile', (int)round($tot * .84)], ['desktop', (int)round($tot * .14)], ['tablet', (int)round($tot * .02)]],
        'actualizado' => ahora(),
    ];
}
