<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php require __DIR__ . "/partes/encabezado_panel.php"; ?>
<section class="tarjeta-interna">
    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
    <form id="formulario-agregar-usuario" method="post" action="agregar_usuario.php">
        <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
        <div class="d-flex justify-content-end mb-4 selector-tipo-cuenta" data-tipo="<?= $datos['rol'] === 'cliente' ? 'cliente' : 'empleado' ?>">
            <input type="hidden" name="tipo_cuenta" value="<?= $datos['rol'] === 'cliente' ? 'cliente' : 'empleado' ?>">
            <div class="btn-group" aria-label="Tipo de cuenta">
                <button type="button" class="btn" data-cuenta="cliente">Cliente</button>
                <?php if ($rolPanel==="administrador"): ?><button type="button" class="btn" data-cuenta="empleado">Empleado</button><?php endif; ?>
            </div>
        </div>
        <div class="row g-3">
            <?php foreach (['cedula' => ['Cédula sin puntos ni guion', 8], 'nombre' => ['Nombre', 50], 'apellido' => ['Apellido', 50], 'correo' => ['Correo', 150], 'domicilio' => ['Domicilio', 120], 'barrio' => ['Barrio', 60], 'nombre_usuario' => ['Nombre de usuario', 30]] as $campo => $opciones): ?>
                <div class="col-md-6">
                    <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                    <label for="campo-<?= $campo ?>" class="form-label">
                        <?= $opciones[0] ?>
                    </label>
                    <input id="campo-<?= $campo ?>" name="<?= $campo ?>" class="form-control" type="<?= $campo === 'correo' ? 'email' : 'text' ?>" maxlength="<?= $opciones[1] ?>" value="<?= escaparPanel($datos[$campo]) ?>" required>
                </div>
            <?php endforeach; ?>
            <div class="col-md-6">
                <label for="selector-genero" class="form-label">
                    Género
                </label>
                <select id="selector-genero" name="genero" class="form-select">
                    <?php foreach (['femenino' => 'Femenino', 'masculino' => 'Masculino', 'otro' => 'Otro', 'no_especifica' => 'Prefiere no especificar'] as $valor => $etiqueta): ?>
                        <option value="<?= $valor ?>" <?= $datos['genero'] === $valor ? 'selected' : '' ?>>
                            <?= $etiqueta ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="campo-telefonos" class="form-label">
                    Teléfonos (uno por renglón)
                </label>
                <textarea id="campo-telefonos" name="telefono" class="form-control" maxlength="5000" required><?= escaparPanel($datos['telefono']) ?></textarea>
            </div>
            <div class="col-md-6">
                <label for="selector-rol" class="form-label">
                    Rol
                </label>
                <select id="selector-rol" name="rol" class="form-select">
                    <?php foreach (($rolPanel==="administrador" ? $nombresRoles : ["cliente"=>"Cliente"]) as $valor => $etiqueta): ?>
                        <option value="<?= $valor ?>" <?= $datos['rol'] === $valor ? 'selected' : '' ?>>
                            <?= $etiqueta ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="campo-cargo" class="form-label">
                    Cargo (para empleados)
                </label>
                <input list="cargos-empleado" id="campo-cargo" name="cargo" class="form-control" maxlength="50" value="<?= escaparPanel($datos['cargo']) ?>">
            </div>
            <div class="col-md-6">
                <label for="campo-horario" class="form-label">
                    Horario (para empleados)
                </label>
                <input id="campo-horario" name="horario" class="form-control" maxlength="100" value="<?= escaparPanel($datos['horario']) ?>">
            </div>
            <div class="col-md-6">
                <label for="campo-contrasena" class="form-label">
                    Contraseña
                </label>
                <input id="campo-contrasena" name="contrasena" class="form-control" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <div class="col-md-6">
                <label for="campo-confirmar-contrasena" class="form-label">
                    Repetir contraseña
                </label>
                <input id="campo-confirmar-contrasena" name="confirmar_contrasena" class="form-control" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
        </div>
        <div class="mt-3"><button type="button" class="btn btn-outline-secondary" id="generar-contrasena">Crear contraseña automáticamente</button><output id="contrasena-generada" class="d-block mt-2" aria-live="polite"></output></div>
        <?php require __DIR__ . "/partes/calles_usuario.php"; ?>
        <div class="d-flex gap-3 justify-content-end mt-4">
            <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                Cancelar
            </a>
            <button id="boton-guardar-usuario" class="btn boton-sienra" type="submit">
                Crear usuario
            </button>
        </div>
    </form>
</section>
<?php require __DIR__ . "/partes/opciones_cargo.php"; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>

