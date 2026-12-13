<?php
/* Solo para la demostración en Vercel: atiende /admin/*.php con el runtime de PHP de Vercel */
declare(strict_types=1);
$f = preg_replace('/[^a-z-]/', '', (string)($_GET['f'] ?? 'index')) ?: 'index';
$ruta = dirname(__DIR__) . '/admin/' . $f . '.php';
if (!is_file($ruta)) { http_response_code(404); exit('No encontrado'); }
unset($_GET['f']);
require $ruta;
