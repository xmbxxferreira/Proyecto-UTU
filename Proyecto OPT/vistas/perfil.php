<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
    <?php require __DIR__ . "/partes/meta_actividad.php"; ?>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            Mi perfil | Clínica Veterinaria Sienra
        </title>
        <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
        <link href="assets/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/styles.css">
    </head>
    <body class="pagina-interna">
        <header>
            <!-- Navegación del perfil. -->
            <nav class="navbar navbar-dark fixed-top barra-navegacion-sienra barra-interna navegacion-perfil">
                <div class="container d-flex flex-wrap gap-3">
                    <?php require __DIR__ . "/partes/marca_y_panel.php"; ?>
                    <div class="d-flex flex-wrap gap-2 ms-auto align-items-center">
                        <?php $contextoCuenta="perfil"; require __DIR__ . "/partes/acciones_cuenta.php"; ?>
                    </div>
                </div>
            </nav>
        </header>
        <main class="contenido-interno">


            <div class="container">
                <div class="encabezado-interno">
                    <span class="subtitulo-seccion">
                        Cuenta personal
                    </span>
                    <h1>
                        Mi perfil
                    </h1>
                    <p>
                        Desde aquí podrás mantener actualizados tus datos personales.
                    </p>
                </div>
                <!-- Mensajes del formulario. -->
                <?php if ($errores !== []): ?>
                    <div id="mensaje-error-perfil" class="alert alert-danger">
                        <strong>
                            Revisá la información:
                        </strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach (array_unique($errores) as $error): ?>
                                <li>
                                    <?= escaparPerfil($error) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

            <?php if ($mensajeInformativo !== ""): ?>
                    <div id="mensaje-exito-perfil" class="alert alert-success">
                        <?= escaparPerfil($mensajeInformativo) ?>
                    </div>
                <?php endif; ?>
                <!-- Formulario del perfil. -->
                <section id="seccion-datos-personales" class="tarjeta-interna">
                    <div class="titulo-tarjeta-interna">
                        <div>
                            <h2>
                                Datos personales
                            </h2>
                            <p>
                                La cédula identifica la cuenta y no puede modificarse.
                            </p>
                        </div>
                        <span class="insignia-rol">
                            <?= escaparPerfil(ucfirst($rolSesion)) ?>
                        </span>
                    </div>
                    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
                    <form id="formulario-perfil" action="perfil.php" method="post" class="formulario-acceso">
                        <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                        <input type="hidden" name="token_perfil" value="<?= escaparPerfil($_SESSION['token_perfil']) ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                                <label for="campo-cedula" class="form-label">
                                    Cédula
                                </label>
                                <input type="text" id="campo-cedula" class="form-control" value="<?= escaparPerfil($datosPerfil["cedula"]) ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-nombre-usuario" class="form-label">
                                    Nombre de usuario
                                </label>
                                <input type="text" id="campo-nombre-usuario" name="nombre_usuario" class="form-control" value="<?= escaparPerfil($datosPerfil["nombre_usuario"]) ?>" maxlength="30" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-nombre" class="form-label">
                                    Nombre
                                </label>
                                <input type="text" id="campo-nombre" name="nombre" class="form-control" value="<?= escaparPerfil($datosPerfil["nombre"]) ?>" maxlength="50" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-apellido" class="form-label">
                                    Apellido
                                </label>
                                <input type="text" id="campo-apellido" name="apellido" class="form-control" value="<?= escaparPerfil($datosPerfil["apellido"]) ?>" maxlength="50" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label for="campo-correo" class="form-label">
                                    Correo electrónico
                                </label>
                                <input type="email" id="campo-correo" name="correo" class="form-control" value="<?= escaparPerfil($datosPerfil["correo"]) ?>" maxlength="150" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="campo-telefono" class="form-label">
                                    Teléfono
                                </label>
                                <input type="tel" id="campo-telefono" name="telefono" class="form-control" value="<?= escaparPerfil($datosPerfil["telefono"]) ?>" maxlength="20" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label for="campo-domicilio" class="form-label">
                                    Domicilio
                                </label>
                                <input type="text" id="campo-domicilio" name="domicilio" class="form-control" value="<?= escaparPerfil($datosPerfil["domicilio"]) ?>" maxlength="120" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="campo-barrio" class="form-label">
                                    Barrio
                                </label>
                                <input type="text" id="campo-barrio" name="barrio" class="form-control" value="<?= escaparPerfil($datosPerfil["barrio"]) ?>" maxlength="60" required>
                            </div>
                        </div>
                        <?php require __DIR__ . "/partes/calles_usuario.php"; ?>
                        <div class="mb-4">
                            <label for="selector-genero" class="form-label">
                                Género
                            </label>
                            <select id="selector-genero" name="genero" class="form-select" required>
                                <option value="">
                                    Seleccionar
                                </option>
                                <option value="femenino" <?= $datosPerfil["genero"] === "femenino" ? "selected" : "" ?>>
                                    Femenino
                                </option>
                                <option value="masculino" <?= $datosPerfil["genero"] === "masculino" ? "selected" : "" ?>>
                                    Masculino
                                </option>
                                <option value="otro" <?= $datosPerfil["genero"] === "otro" ? "selected" : "" ?>>
                                    Otro
                                </option>
                                <option value="no_especifica" <?= $datosPerfil["genero"] === "no_especifica" ? "selected" : "" ?>>
                                    Prefiero no especificarlo
                                </option>
                            </select>
                        </div>
                        <!-- Cambio opcional de contraseña. -->
                        <div class="separador-formulario">
                            <h3>
                                Modificar contraseña
                            </h3>
                            <p>
                                Dejá estos campos vacíos para conservar la contraseña actual.
                            </p>
                        </div>
                        <div class="mb-3">
                            <label for="campo-contrasena-actual" class="form-label">
                                Contraseña actual
                            </label>
                            <input type="password" id="campo-contrasena-actual" name="contrasena_actual" class="form-control">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-contrasena-nueva" class="form-label">
                                    Contraseña nueva
                                </label>
                                <input type="password" id="campo-contrasena-nueva" name="contrasena_nueva" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-confirmar-contrasena" class="form-label">
                                    Confirmar contraseña nueva
                                </label>
                                <input type="password" id="campo-confirmar-contrasena" name="confirmar_contrasena" class="form-control">
                            </div>
                        </div>
        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-end">
                            <a class="btn boton-borde-sienra" href="index.php">
                                Cancelar
                            </a>
                            <button id="boton-guardar-cambios" type="submit" class="btn boton-sienra">
                                Guardar cambios
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </main>
        <footer class="pie-pagina">
            <div class="container text-center">
                <small>
                    &copy; Clínica Veterinaria Sienra.
                </small>
            </div>
        </footer>
    <?php if (isset($_SESSION["cedula_usuario"])): ?><script src="assets/js/avisos.js" defer></script><?php endif; ?>
</body>
</html>
