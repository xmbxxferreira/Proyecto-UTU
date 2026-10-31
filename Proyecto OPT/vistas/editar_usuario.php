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
<!-- Mensajes del formulario. -->
<?php if ($errores !== []): ?>
    <div id="mensaje-error-edicion" class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach (array_unique($errores) as $error): ?>
                <li>
                    <?= escaparEdicion($error) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

            <?php if ($mensajeInformativo !== ""): ?>
    <div id="mensaje-exito-edicion" class="alert alert-success">
        <?= escaparEdicion($mensajeInformativo) ?>
    </div>
<?php endif; ?>
<!-- Formulario para modificar al usuario. -->
<?php if ($usuarioEncontrado): ?>
    <section id="seccion-edicion-usuario" class="tarjeta-interna">
        <div class="titulo-tarjeta-interna">
            <div>
                <h2>
                    Datos del usuario
                </h2>
                <p>
                    La cédula identifica el registro y no se modifica.
                </p>
            </div>
        </div>
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form id="formulario-editar-usuario" action="editar_usuario.php" method="post" class="formulario-acceso">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

            <div class="d-flex justify-content-end mb-4 selector-tipo-cuenta">
                <input type="hidden" name="tipo_cuenta" value="<?= $datosUsuario['rol'] === 'cliente' ? 'cliente' : 'empleado' ?>">
                <div class="btn-group" aria-label="Tipo de cuenta">
                    <button type="button" class="btn" data-cuenta="cliente">Cliente</button>
                    <?php if ($rolPanel==="administrador"): ?><button type="button" class="btn" data-cuenta="empleado">Empleado</button><?php endif; ?>
                </div>
            </div>
            <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
            <input type="hidden" name="token_panel" value="<?= escaparEdicion($_SESSION["token_panel"]) ?>">
            <div class="mb-3">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                <label for="campo-cedula" class="form-label">
                    Cédula
                </label>
                <input type="text" id="campo-cedula" name="cedula" class="form-control" value="<?= escaparEdicion($datosUsuario["cedula"]) ?>" readonly>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="campo-nombre" class="form-label">
                        Nombre
                    </label>
                    <input type="text" id="campo-nombre" name="nombre" class="form-control" value="<?= escaparEdicion($datosUsuario["nombre"]) ?>" maxlength="50" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="campo-apellido" class="form-label">
                        Apellido
                    </label>
                    <input type="text" id="campo-apellido" name="apellido" class="form-control" value="<?= escaparEdicion($datosUsuario["apellido"]) ?>" maxlength="50" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-7 mb-3">
                    <label for="campo-correo" class="form-label">
                        Correo electrónico
                    </label>
                    <input type="email" id="campo-correo" name="correo" class="form-control" value="<?= escaparEdicion($datosUsuario["correo"]) ?>" maxlength="150" required>
                </div>
                <div class="col-md-5 mb-3">
                    <label for="campo-telefono" class="form-label">
                        Teléfono
                    </label>
                    <textarea id="campo-telefono" name="telefono" class="form-control" maxlength="5000" required><?= escaparEdicion($datosUsuario["telefono"]) ?></textarea>
                    <small>
                        Un teléfono por renglón. Quitar un teléfono de la lista lo elimina al guardar.
                    </small>
                </div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label" for="campo-nombre-usuario">
                        Nombre de usuario
                    </label>
                    <input id="campo-nombre-usuario" class="form-control" name="nombre_usuario" maxlength="30" value="<?= escaparEdicion($datosUsuario["nombre_usuario"]) ?>" <?= $rolPanel!=="administrador" ? 'readonly' : '' ?> required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-domicilio">
                        Domicilio
                    </label>
                    <input id="campo-domicilio" class="form-control" name="domicilio" maxlength="120" value="<?= escaparEdicion($datosUsuario["domicilio"]) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-barrio">
                        Barrio
                    </label>
                    <input id="campo-barrio" class="form-control" name="barrio" maxlength="60" value="<?= escaparEdicion($datosUsuario["barrio"]) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="selector-genero">
                        Género
                    </label>
                    <select id="selector-genero" name="genero" class="form-select">
                        <?php foreach (["femenino" => "Femenino", "masculino" => "Masculino", "otro" => "Otro", "no_especifica" => "Prefiere no especificar"] as $valor => $etiqueta): ?>
                            <option value="<?= $valor ?>" <?= $datosUsuario["genero"] === $valor ? "selected" : "" ?>>
                                <?= $etiqueta ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-cargo">
                        Cargo (para empleados)
                    </label>
                    <input list="cargos-empleado" id="campo-cargo" class="form-control" name="cargo" maxlength="50" value="<?= escaparEdicion($datosUsuario["cargo"]) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campo-horario">
                        Horario (para empleados)
                    </label>
                    <input id="campo-horario" class="form-control" name="horario" maxlength="100" value="<?= escaparEdicion($datosUsuario["horario"]) ?>">
                </div>
            </div>
            <div class="mb-4">
                <label for="selector-rol" class="form-label">
                    Rol
                </label>
                <select id="selector-rol" name="rol" class="form-select" required>
                    <?php foreach (($rolPanel==="administrador" ? $nombresRoles : ["cliente"=>"Cliente"]) as $valor => $etiqueta): ?>
                        <option value="<?= $valor ?>" <?= $datosUsuario["rol"] === $valor ? "selected" : "" ?>><?= escaparPanel($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php require __DIR__ . "/partes/calles_usuario.php"; ?>
            <div class="d-flex flex-column flex-sm-row gap-3 justify-content-end">
                <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                    Cancelar
                </a>
                <button id="boton-guardar-modificacion" type="submit" class="btn boton-sienra">
                    Guardar modificación
                </button>
            </div>
        
</fieldset></form>
    </section>
    <?php endif; ?>
<?php require __DIR__ . "/partes/opciones_cargo.php"; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>

