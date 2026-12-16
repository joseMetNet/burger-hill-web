<?php
/* Burger Hill — correo de aviso cuando llega una reserva o una opinión desde la web.
   Envío por SMTP autenticado con el buzón de cPanel (sin librerías externas). */
declare(strict_types=1);

function bh_sitio(): string { return rtrim((string)(bh_config()['sitio'] ?? 'https://burger-hill.com'), '/'); }

final class SmtpBH {
    private $s;
    private string $log = '';
    private bool $ocultar = false;

    public function __construct(private array $c) {}

    private function leer(): string {
        $r = '';
        while (($l = fgets($this->s, 515)) !== false) {
            $r .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') break;
        }
        $this->log .= 'S: ' . $r;
        return $r;
    }
    private function cmd(string $c, array $ok): string {
        fwrite($this->s, $c . "\r\n");
        $this->log .= 'C: ' . (str_starts_with($c, 'AUTH') || $this->ocultar ? '***' : $c) . "\n";
        $this->ocultar = false;
        $r = $this->leer();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException('SMTP respondió: ' . trim($r));
        return $r;
    }

    public function enviar(array $para, string $asunto, string $html, string $texto): void {
        $c = $this->c;
        $host = $c['host']; $puerto = (int)$c['puerto'];
        $seg = $c['seguridad'] ?? 'ssl';   // 'ssl', 'tls' o 'ninguna' (solo pruebas locales)
        $ssl = $seg === 'ssl';
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $this->s = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $puerto, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->s) throw new RuntimeException("No se pudo conectar a $host:$puerto ($errstr)");
        stream_set_timeout($this->s, 20);
        $this->leer();
        $yo = parse_url(bh_sitio(), PHP_URL_HOST) ?: 'localhost';
        $this->cmd('EHLO ' . $yo, [250]);
        if ($seg === 'tls') {
            $this->cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($this->s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT))
                throw new RuntimeException('No se pudo iniciar TLS');
            $this->cmd('EHLO ' . $yo, [250]);
        }
        $this->cmd('AUTH LOGIN', [334]);
        $this->ocultar = true; $this->cmd(base64_encode($c['usuario']), [334]);
        $this->ocultar = true; $this->cmd(base64_encode($c['clave']), [235]);
        $this->cmd('MAIL FROM:<' . $c['usuario'] . '>', [250]);
        foreach ($para as $p) $this->cmd('RCPT TO:<' . $p . '>', [250, 251]);
        $this->cmd('DATA', [354]);

        $limite = '=_bh_' . bin2hex(random_bytes(8));
        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $cab = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $enc($c['de_nombre'] ?? 'Burger Hill') . ' <' . $c['usuario'] . '>',
            'To: ' . implode(', ', $para),
            'Subject: ' . $enc($asunto),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $yo . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $limite . '"',
        ];
        $cuerpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto))
            . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . "--$limite--\r\n";
        fwrite($this->s, implode("\r\n", $cab) . "\r\n\r\n" . $cuerpo . "\r\n.\r\n");
        $r = $this->leer();
        if ((int)substr($r, 0, 3) !== 250) throw new RuntimeException('El servidor no aceptó el mensaje: ' . trim($r));
        $this->cmd('QUIT', [221]);
        fclose($this->s);
    }
    public function log(): string { return $this->log; }
}

/* Destinatarios: los generales más los de la sede, sin repetir */
function bh_destinatarios(string $sede): array {
    $c = bh_config()['correo'] ?? [];
    $todos = array_merge((array)($c['para'] ?? []), (array)($c['para_sede'][$sede] ?? []));
    $ok = [];
    foreach ($todos as $p) { $p = trim((string)$p); if (filter_var($p, FILTER_VALIDATE_EMAIL)) $ok[strtolower($p)] = $p; }
    return array_values($ok);
}

function bh_enviar_aviso(string $sede, string $asunto, string $titulo, string $grande, array $datos, string $url, string $boton): bool {
    $c = bh_config()['correo'] ?? [];
    if (empty($c['activo']) || es_demo()) return false;
    $para = bh_destinatarios($sede);
    if (!$para) return false;
    $filas = ''; $txt = '';
    foreach ($datos as $k => $v) {
        $filas .= '<tr><td style="padding:7px 14px 7px 0;color:#6b6259;vertical-align:top;white-space:nowrap">' . e($k) . '</td><td style="padding:7px 0">' . nl2br(e((string)$v)) . '</td></tr>';
        $txt .= $k . ': ' . $v . "\n";
    }
    $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#1d1a17">'
        . '<div style="background:#14110f;color:#fff;padding:18px 22px;border-radius:12px 12px 0 0;border-bottom:4px solid #f2b705">'
        . '<div style="font-size:12px;letter-spacing:.14em;color:#f2b705">' . e($titulo) . '</div>'
        . '<div style="font-size:24px;font-weight:bold;margin-top:4px">' . e($grande) . '</div></div>'
        . '<div style="border:1px solid #e2d9cc;border-top:0;padding:18px 22px;border-radius:0 0 12px 12px">'
        . '<table style="width:100%;border-collapse:collapse;font-size:15px">' . $filas . '</table>'
        . '<p style="margin:20px 0 0"><a href="' . e($url) . '" style="background:#f2b705;color:#14110f;font-weight:bold;padding:12px 20px;border-radius:999px;text-decoration:none;display:inline-block">' . e($boton) . '</a></p>'
        . '<p style="font-size:12px;color:#6b6259;margin-top:16px">Aviso automático de la página burger-hill.com. Ingrese al panel para gestionarlo.</p>'
        . '</div></div>';
    $texto = "$titulo\n$grande\n\n$txt\n$boton: $url\n";
    try {
        (new SmtpBH($c))->enviar($para, $asunto, $html, $texto);
        return true;
    } catch (Throwable $ex) {
        registrar_error('Correo de aviso: ' . $ex->getMessage());
        return false;
    }
}

function aviso_reserva(array $r): bool {
    $sede = sedes()[$r['sede']] ?? $r['sede'];
    $datos = [
        'Código' => '#' . $r['codigo'],
        'Sede' => $sede,
        'Fecha' => fecha_larga($r['fecha']),
        'Hora' => hora12(substr($r['hora'], 0, 5)),
        'Personas' => (string)$r['personas'],
        'Ocasión' => $r['ocasion'] ?: 'Sin especificar',
        'Nombre' => $r['nombre'] ?: 'No lo escribió',
    ];
    return bh_enviar_aviso($r['sede'], 'Nueva reserva web #' . $r['codigo'] . ' · ' . $sede . ' · ' . $r['personas'] . ' personas',
        'NUEVA RESERVA DESDE LA WEB', $sede . ' · ' . fecha_larga($r['fecha']) . ', ' . hora12(substr($r['hora'], 0, 5)),
        $datos + ['Nota' => 'El cliente también la envía por WhatsApp con el mismo código.'],
        bh_sitio() . '/admin/reserva.php?id=' . (int)$r['id'], 'Gestionar la reserva');
}

function aviso_opinion(array $o): bool {
    $sede = sedes()[$o['sede']] ?? $o['sede'];
    $est = str_repeat('★', (int)$o['estrellas']) . str_repeat('☆', 5 - (int)$o['estrellas']);
    $datos = [
        'Sede' => $sede,
        'Calificación' => $est . ' (' . (int)$o['estrellas'] . ' de 5)',
        '¿Nos recomendaría? (0 a 10)' => (string)$o['nps'],
        'Comentario' => $o['comentario'] ?: 'Sin comentario',
        'Nombre' => $o['nombre'] ?: 'Anónimo',
        'Contacto' => $o['contacto'] ?: 'No lo dejó',
    ];
    return bh_enviar_aviso($o['sede'], 'Nueva opinión ' . (int)$o['estrellas'] . '★ · ' . $sede . ((int)$o['estrellas'] <= 2 ? ' · revisar pronto' : ''),
        'NUEVA OPINIÓN EN EL BUZÓN DEL PARCHE', $est . ' · ' . $sede, $datos,
        bh_sitio() . '/admin/resenas.php', 'Ver en el panel');
}
