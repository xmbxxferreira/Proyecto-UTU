<?php if (!defined("ACCESO_APLICACION")) exit; require __DIR__ . "/partes/encabezado_panel.php"; ?>
<section class="tarjeta-interna mb-4">
    <form method="get" class="d-flex gap-2 mb-3"><label for="busqueda" class="visually-hidden">Buscar cuenta</label><input id="busqueda" name="busqueda" class="form-control" placeholder="Cédula, nombre o usuario" value="<?= escaparPanel($busqueda) ?>"><button class="btn boton-sienra">Buscar</button></form>
    <div class="table-responsive"><table class="table align-middle"><caption>Cuentas activas y estado de su acceso</caption><thead><tr><th>Cédula</th><th>Nombre</th><th>Usuario</th><th>Acceso</th><th>Acción</th></tr></thead><tbody>
    <?php foreach ($cuentas as $cuenta): ?><tr><td><?= escaparPanel($cuenta['cedula']) ?></td><td><?= escaparPanel($cuenta['nombre'].' '.$cuenta['apellido']) ?></td><td><?= escaparPanel($cuenta['nombre_usuario'] ?? 'Sin acceso') ?></td><td><?= !empty($cuenta['acceso_activo']) ? 'Habilitado' : 'Deshabilitado' ?></td><td><a class="btn boton-borde-sienra" href="credenciales.php?cedula=<?= urlencode($cuenta['cedula']) ?>">Administrar</a></td></tr><?php endforeach; ?>
    <?php if (!$cuentas): ?><tr><td colspan="5">No hay cuentas que coincidan.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php if ($cuentaElegida): ?>
<section class="tarjeta-interna"><h2>Acceso de <?= escaparPanel($cuentaElegida['nombre'].' '.$cuentaElegida['apellido']) ?></h2>
<form method="post" data-confirmar="¿Guardar estos cambios de acceso? Se cerrarán las sesiones anteriores de la cuenta.">
    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>"><input type="hidden" name="cedula" value="<?= escaparPanel($cuentaElegida['cedula']) ?>"><input type="hidden" name="confirmar" value="si">
    <div class="row g-3"><div class="col-md-6"><label for="usuario" class="form-label">Nombre de usuario</label><input id="usuario" name="nombre_usuario" class="form-control" minlength="4" maxlength="30" required value="<?= escaparPanel($cuentaElegida['nombre_usuario'] ?? '') ?>"></div>
    <div class="col-md-6"><label for="activo" class="form-label">Estado de acceso</label><select id="activo" name="activo" class="form-select"><option value="1" <?= !empty($cuentaElegida['acceso_activo'])?'selected':'' ?>>Habilitado</option><option value="0" <?= empty($cuentaElegida['acceso_activo'])?'selected':'' ?>>Deshabilitado</option></select></div>
    <div class="col-md-6"><label for="clave" class="form-label">Nueva contraseña</label><input id="clave" name="contrasena" type="password" class="form-control" minlength="8" maxlength="72" autocomplete="new-password"><p class="form-text">Dejá vacío para conservarla. Una cuenta sin acceso necesita una contraseña inicial.</p></div>
    <div class="col-md-6"><label for="repetir" class="form-label">Repetir contraseña nueva</label><input id="repetir" name="confirmar_contrasena" type="password" class="form-control" maxlength="72" autocomplete="new-password"></div></div>
    <button class="btn boton-sienra mt-3">Guardar acceso</button>
</form></section>
<?php endif; require __DIR__ . "/partes/pie_panel.php"; ?>
