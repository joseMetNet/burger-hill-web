<?php
/* Panel Burger Hill — usuarios y roles (solo super administrador) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_super();
$msg = '';
$supersActivos = fn() => (int)db()->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'super' AND activo = 1")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = (string)($_POST['accion'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $rol = isset(roles()[$_POST['rol'] ?? '']) ? (string)$_POST['rol'] : 'operario';
    $sede = isset(sedes()[$_POST['sede'] ?? '']) ? (string)$_POST['sede'] : 'todas';
    if ($rol === 'super') $sede = 'todas';
    if (!csrf_ok()) $msg = aviso('La página estuvo abierta mucho tiempo. Intente de nuevo.', 'error');
    elseif ($acc === 'crear') {
        $nu = trim((string)($_POST['usuario'] ?? '')); $c = (string)($_POST['clave'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $nu)) $msg = aviso('El usuario debe tener entre 3 y 60 letras, números, punto o guion (sin espacios).', 'error');
        elseif ($m = clave_debil($c, $nu)) $msg = aviso($m, 'error');
        else {
            try {
                db()->prepare('INSERT INTO usuarios (usuario, nombre, rol, sede, clave_hash, creado) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$nu, mb_substr(trim((string)($_POST['nombre'] ?? '')), 0, 120) ?: null, $rol, $sede, password_hash($c, PASSWORD_DEFAULT), ahora()]);
                $msg = aviso('Usuario «' . $nu . '» creado como ' . roles()[$rol] . '.');
            } catch (PDOException $ex) { $msg = aviso('Ese nombre de usuario ya existe.', 'error'); }
        }
    } elseif ($acc === 'editar') {
        $st = db()->prepare('SELECT * FROM usuarios WHERE id = ?'); $st->execute([$id]); $x = $st->fetch();
        $activo = !empty($_POST['activo']) ? 1 : 0;
        if (!$x) $msg = aviso('Usuario no encontrado.', 'error');
        elseif ($id === (int)$u['id'] && ($rol !== 'super' || !$activo)) $msg = aviso('No puede quitarse a sí mismo el rol de super administrador ni desactivarse.', 'error');
        elseif ($x['rol'] === 'super' && $x['activo'] && ($rol !== 'super' || !$activo) && $supersActivos() < 2) $msg = aviso('Debe quedar al menos un super administrador activo.', 'error');
        else {
            $nueva = (string)($_POST['clave'] ?? '');
            if ($nueva !== '' && ($m = clave_debil($nueva, $x['usuario']))) $msg = aviso($m, 'error');
            else {
                // Si cambia el rol, la sede, se desactiva o se cambia la contraseña, se cierran sus sesiones abiertas
                $cerrar = $nueva !== '' || $rol !== $x['rol'] || $sede !== $x['sede'] || !$activo;
                db()->prepare('UPDATE usuarios SET nombre = ?, rol = ?, sede = ?, activo = ?' . ($nueva !== '' ? ', clave_hash = ?' : '') . ($cerrar ? ', sesion_version = sesion_version + 1' : '') . ' WHERE id = ?')
                    ->execute(array_merge([mb_substr(trim((string)($_POST['nombre'] ?? '')), 0, 120) ?: null, $rol, $sede, $activo], $nueva !== '' ? [password_hash($nueva, PASSWORD_DEFAULT)] : [], [$id]));
                if ($id === (int)$u['id']) { $v = db()->prepare('SELECT sesion_version FROM usuarios WHERE id = ?'); $v->execute([$id]); $_SESSION['ver'] = (int)$v->fetchColumn(); session_regenerate_id(true); }
                $msg = aviso('Cambios guardados para «' . $x['usuario'] . '».' . ($cerrar && $id !== (int)$u['id'] ? ' Si tenía una sesión abierta, deberá ingresar de nuevo.' : ''));
            }
        }
    } elseif ($acc === 'borrar') {
        $st = db()->prepare('SELECT rol, activo FROM usuarios WHERE id = ?'); $st->execute([$id]); $x = $st->fetch();
        if ($id === (int)$u['id']) $msg = aviso('No puede eliminar su propio usuario.', 'error');
        elseif ($x && $x['rol'] === 'super' && $x['activo'] && $supersActivos() < 2) $msg = aviso('Debe quedar al menos un super administrador activo.', 'error');
        else { db()->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]); $msg = aviso('Usuario eliminado.'); }
    }
}
$usuarios = db()->query("SELECT * FROM usuarios ORDER BY rol = 'super' DESC, usuario")->fetchAll();
$accesos = db()->query('SELECT * FROM accesos ORDER BY id DESC LIMIT 25')->fetchAll();
$fallidos = (int)db()->query("SELECT COUNT(*) FROM accesos WHERE exito = 0 AND creado >= '" . date('Y-m-d H:i:s', time() - 86400) . "'")->fetchColumn();
$selRol = fn(string $act) => '<select name="rol">' . implode('', array_map(fn($k, $t) => '<option value="' . $k . '"' . ($act === $k ? ' selected' : '') . '>' . $t . '</option>', array_keys(roles()), roles())) . '</select>';
$selSede = fn(string $act) => '<select name="sede"><option value="todas">Ambas sedes</option>' . implode('', array_map(fn($k, $t) => '<option value="' . $k . '"' . ($act === $k ? ' selected' : '') . '>' . $t . '</option>', array_keys(sedes()), sedes())) . '</select>';

cabecera('Usuarios', 'usuarios.php');
?>
<h1>Usuarios y permisos</h1>
<?= $msg ?>
<div class="roles-info">
  <div><b>Super administrador</b><span>Ve todo: reseñas, reservas, dashboards, Google Analytics y usuarios.</span></div>
  <div><b>Operario de tienda</b><span>Solo ve y gestiona las reservas (hoy, próximas y pasadas). Puede limitarse a una sede.</span></div>
</div>

<div class="usuarios">
<?php foreach ($usuarios as $x): $yo = (int)$x['id'] === (int)$u['id']; ?>
  <details class="caja usuario<?= $x['activo'] ? '' : ' inactivo' ?>">
    <summary>
      <span class="av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($x['nombre'] ?: $x['usuario'], 0, 1))) ?></span>
      <span class="nom"><b><?= e($x['nombre'] ?: $x['usuario']) ?></b><small>@<?= e($x['usuario']) ?><?= $yo ? ' · usted' : '' ?></small></span>
      <span class="tag rol-<?= e($x['rol']) ?>"><?= e(roles()[$x['rol']] ?? $x['rol']) ?></span>
      <span class="tag"><?= $x['sede'] === 'todas' ? 'Ambas sedes' : e(sedes()[$x['sede']] ?? $x['sede']) ?></span>
      <?= $x['activo'] ? '' : '<span class="tag apagado">Desactivado</span>' ?>
      <small class="acceso">Último acceso: <?= $x['ultimo_acceso'] ? date('d/m/Y g:i a', strtotime($x['ultimo_acceso'])) : 'nunca' ?></small>
    </summary>
    <form method="post" class="form fila-form"><?= csrf_campo() ?><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
      <label>Nombre<input type="text" name="nombre" value="<?= e($x['nombre']) ?>" maxlength="120"></label>
      <label>Rol<?= $selRol($x['rol']) ?></label>
      <label>Sede (operario)<?= $selSede($x['sede']) ?></label>
      <label>Nueva contraseña<input type="password" name="clave" minlength="10" autocomplete="new-password" placeholder="Dejar vacío para no cambiarla"></label>
      <label class="check"><input type="checkbox" name="activo" value="1"<?= $x['activo'] ? ' checked' : '' ?>> Activo</label>
      <button class="btn" type="submit">Guardar</button>
    </form>
    <?php if (!$yo): ?><form method="post" class="js-confirmar borrar" data-confirmar="¿Eliminar el usuario <?= e($x['usuario']) ?>? Esta acción no se puede deshacer."><?= csrf_campo() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn-sec peligro" type="submit">Eliminar usuario</button></form><?php endif; ?>
  </details>
<?php endforeach; ?>
</div>

<section class="caja">
  <h2>Crear usuario</h2>
  <form method="post" class="form fila-form"><?= csrf_campo() ?><input type="hidden" name="accion" value="crear">
    <label>Nombre<input type="text" name="nombre" maxlength="120" placeholder="Ej.: Laura (Palogrande)"></label>
    <label>Usuario<input type="text" name="usuario" required autocomplete="off" autocapitalize="none" placeholder="sin espacios"></label>
    <label>Rol<?= $selRol('operario') ?></label>
    <label>Sede (operario)<?= $selSede('todas') ?></label>
    <label>Contraseña<input type="password" name="clave" required minlength="10" autocomplete="new-password" placeholder="Mínimo 10, letras y números"></label>
    <button class="btn" type="submit">Crear usuario</button>
  </form>
</section>

<section class="caja">
  <h2>Últimos ingresos al panel</h2>
  <?php if ($fallidos >= 5): ?><p class="aviso error">Hubo <?= $fallidos ?> intentos fallidos en las últimas 24 horas. Si no fueron ustedes, cambien las contraseñas.</p><?php endif; ?>
  <div class="tabla-wrap"><table class="tabla">
    <thead><tr><th>Fecha</th><th>Usuario escrito</th><th>Resultado</th><th>Navegador</th></tr></thead>
    <tbody><?php foreach ($accesos as $x): ?><tr><td><?= date('d/m/Y g:i a', strtotime($x['creado'])) ?></td><td><?= e($x['usuario']) ?></td>
      <td><span class="est <?= $x['exito'] ? 'est-cumplida' : 'est-cancelada' ?>"><?= $x['exito'] ? 'Ingresó' : 'Falló' ?></span></td><td><small><?= e(mb_substr((string)$x['navegador'], 0, 70)) ?></small></td></tr><?php endforeach; ?></tbody>
  </table></div>
</section>
<?php pie();
