<?php
/* Burger Hill — filtros y cálculos de reseñas (se usan en el histórico, el dashboard y al exportar) */
declare(strict_types=1);

function tipo_nps(int $n): string { return $n >= 9 ? 'promotor' : ($n >= 7 ? 'pasivo' : 'detractor'); }
function tipos_nps(): array { return ['promotor' => 'Promotores (9-10)', 'pasivo' => 'Pasivos (7-8)', 'detractor' => 'Detractores (0-6)']; }

/* Devuelve [WHERE, args, rango] según los filtros de la URL */
function filtros_resenas(int|string $defecto = 'todo', bool $conExtras = true): array {
    $r = rango_fechas($defecto);
    $w = ['DATE(creado) BETWEEN ? AND ?']; $a = [$r['desde'], $r['hasta']];
    $sede = (string)($_GET['sede'] ?? '');
    if (isset(sedes()[$sede])) { $w[] = 'sede = ?'; $a[] = $sede; }
    if ($conExtras) {
        $est = (int)($_GET['estrellas'] ?? 0);
        if ($est >= 1 && $est <= 5) { $w[] = 'estrellas = ?'; $a[] = $est; }
        if (($_GET['bajas'] ?? '') === '1') $w[] = 'estrellas <= 3';
        $t = (string)($_GET['nps'] ?? '');
        if ($t === 'promotor') $w[] = 'nps >= 9'; elseif ($t === 'pasivo') $w[] = 'nps BETWEEN 7 AND 8'; elseif ($t === 'detractor') $w[] = 'nps <= 6';
        if (($_GET['comentario'] ?? '') === '1') $w[] = "comentario IS NOT NULL AND comentario <> ''";
        $at = (string)($_GET['atendida'] ?? '');
        if ($at === '0' || $at === '1') { $w[] = 'atendida = ?'; $a[] = (int)$at; }
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') { $l = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; $w[] = '(comentario LIKE ? OR nombre LIKE ? OR contacto LIKE ? OR nota_interna LIKE ?)'; array_push($a, $l, $l, $l, $l); }
    }
    return ['WHERE ' . implode(' AND ', $w), $a, $r];
}

/* Tarjeta de una reseña (histórico y detalle del dashboard) */
function tarjeta_resena(array $x, bool $acciones = true, string $volver = ''): string {
    $tipo = tipo_nps((int)$x['nps']);
    $wa = wa_link($x['contacto'], 'Hola' . ($x['nombre'] ? ' ' . $x['nombre'] : '') . ', te escribimos de Burger Hill ' . (sedes()[$x['sede']] ?? '') . ' por la opinión que nos dejaste en la página. ¡Gracias por contarnos!');
    $mail = filter_var((string)$x['contacto'], FILTER_VALIDATE_EMAIL) ? 'mailto:' . $x['contacto'] : '';
    $h = '<article class="resena r' . (int)$x['estrellas'] . ($x['atendida'] ? ' atendida' : '') . '" id="r' . (int)$x['id'] . '">'
        . '<header>' . estrellas_html((int)$x['estrellas']) . '<span class="nps nps-' . $tipo . '" title="¿Nos recomendaría? (0 a 10)">Recomienda: <b>' . (int)$x['nps'] . '</b>/10</span>'
        . '<span class="tag">' . e(sedes()[$x['sede']] ?? $x['sede']) . '</span><time datetime="' . e($x['creado']) . '">' . date('d/m/Y g:i a', strtotime($x['creado'])) . '</time></header>'
        . '<p class="txt">' . ($x['comentario'] ? nl2br(e($x['comentario'])) : '<em>Sin comentario</em>') . '</p>'
        . '<footer><span>' . e($x['nombre'] ?: 'Anónimo') . ($x['contacto'] ? ' · ' . e($x['contacto']) : '') . '</span>';
    if ($wa) $h .= '<a class="btn-mini" href="' . e($wa) . '" target="_blank" rel="noopener">Responder por WhatsApp</a>';
    elseif ($mail) $h .= '<a class="btn-mini" href="' . e($mail) . '">Responder por correo</a>';
    if ($acciones) {
        $h .= '<form method="post" action="resenas.php" class="atender">' . csrf_campo() . '<input type="hidden" name="id" value="' . (int)$x['id'] . '"><input type="hidden" name="volver" value="' . e($volver) . '">'
            . '<input type="hidden" name="atendida" value="' . ($x['atendida'] ? 0 : 1) . '"><button class="btn-mini ' . ($x['atendida'] ? 'hecho' : '') . '" type="submit">' . ($x['atendida'] ? '✓ Atendida' : 'Marcar atendida') . '</button></form>';
    }
    $h .= '</footer>';
    if ($acciones) {
        $h .= '<details class="nota"' . ($x['nota_interna'] ? ' open' : '') . '><summary>' . ($x['nota_interna'] ? 'Nota interna' : 'Agregar nota interna') . '</summary>'
            . '<form method="post" action="resenas.php">' . csrf_campo() . '<input type="hidden" name="id" value="' . (int)$x['id'] . '"><input type="hidden" name="volver" value="' . e($volver) . '">'
            . '<textarea name="nota" rows="2" maxlength="1000" aria-label="Nota interna">' . e($x['nota_interna']) . '</textarea><button class="btn-mini" type="submit">Guardar nota</button></form>'
            . ($x['actualizado_por'] ? '<small>Última gestión: ' . e($x['actualizado_por']) . ', ' . date('d/m/Y g:i a', strtotime($x['actualizado'])) . '</small>' : '') . '</details>';
    }
    return $h . '</article>';
}
