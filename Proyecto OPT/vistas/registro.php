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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Registro de usuarios de Clínica Veterinaria Sienra.">
    <title>Registrarse | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">

    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-acceso">
    <header>
        <!-- Navegación de la página de registro. -->
        <nav class="navbar navbar-dark fixed-top barra-navegacion-sienra barra-acceso">
            <div class="container">
                <a class="navbar-brand marca-sienra" href="index.php">
                    <span class="logo-marca">
                        <img src="assets/img/logo-sienra-provisional.png" alt="">
                    </span>
                    <span class="texto-marca">
                        <span>Clínica Veterinaria</span>
                        <strong>Sienra</strong>
                    </span>
                </a>

                <div class="d-flex gap-2">
                    <a class="btn boton-borde-sienra" href="index.php">Inicio</a>
                    <a class="btn boton-sienra" href="login.php">Ingresar</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="contenido-acceso contenido-registro">
        <div class="container">
            <div class="row g-0 caja-acceso align-items-stretch">
                <section id="seccion-registro" class="col-lg-7 columna-formulario">
                    <span class="subtitulo-seccion">Nuevo cliente</span>
                    <h1 id="titulo-registro">Crear una cuenta</h1>
                    <p class="introduccion-acceso">Los datos permitirán identificarte y vincular futuras gestiones con la clínica.</p>

                    <?php if ($errores !== []): ?>
                        <div id="mensaje-error-registro" class="alert alert-danger" role="alert">
                            <strong>Revisá la información:</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach (array_unique($errores) as $error): ?>
                                    <li><?= escaparTexto($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Formulario para crear una cuenta. -->
                    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
                    <form id="formulario-registro" action="registro.php" method="post" class="formulario-acceso">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                                <label for="campo-nombre" class="form-label">Nombre</label>
                                <input type="text" id="campo-nombre" name="nombre" class="form-control" value="<?= escaparTexto($datosRegistro["nombre"]) ?>" autocomplete="given-name" maxlength="50" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-apellido" class="form-label">Apellido</label>
                                <input type="text" id="campo-apellido" name="apellido" class="form-control" value="<?= escaparTexto($datosRegistro["apellido"]) ?>" autocomplete="family-name" maxlength="50" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-cedula" class="form-label">Cédula</label>
                                <input type="text" id="campo-cedula" name="cedula" class="form-control" value="<?= escaparTexto($datosRegistro["cedula"]) ?>" inputmode="numeric" maxlength="10" placeholder="Sin puntos ni guiones" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-telefono" class="form-label">Teléfono</label>
                                <input type="tel" id="campo-telefono" name="telefono" class="form-control" value="<?= escaparTexto($datosRegistro["telefono"]) ?>" autocomplete="tel" maxlength="20" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="campo-correo" class="form-label">Correo electrónico</label>
                            <input type="email" id="campo-correo" name="correo" class="form-control" value="<?= escaparTexto($datosRegistro["correo"]) ?>" autocomplete="email" maxlength="150" required>
                        </div>

                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label for="campo-domicilio" class="form-label">Domicilio</label>
                                <input type="text" id="campo-domicilio" name="domicilio" class="form-control" value="<?= escaparTexto($datosRegistro["domicilio"]) ?>" autocomplete="street-address" maxlength="120" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="campo-barrio" class="form-label">Barrio</label>
                                <input type="text" id="campo-barrio" name="barrio" class="form-control" value="<?= escaparTexto($datosRegistro["barrio"]) ?>" maxlength="60" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="selector-genero" class="form-label">Género</label>
                            <select id="selector-genero" name="genero" class="form-select" required>
                                <option value="">Seleccionar</option>
                                <option value="femenino" <?= $datosRegistro["genero"] === "femenino" ? "selected" : "" ?>>Femenino</option>
                                <option value="masculino" <?= $datosRegistro["genero"] === "masculino" ? "selected" : "" ?>>Masculino</option>
                                <option value="otro" <?= $datosRegistro["genero"] === "otro" ? "selected" : "" ?>>Otro</option>
                                <option value="no_especifica" <?= $datosRegistro["genero"] === "no_especifica" ? "selected" : "" ?>>Prefiero no especificarlo</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="campo-nombre-usuario" class="form-label">Nombre de usuario</label>
                            <input type="text" id="campo-nombre-usuario" name="nombre_usuario" class="form-control" value="<?= escaparTexto($datosRegistro["nombre_usuario"]) ?>" autocomplete="username" minlength="4" maxlength="30" pattern="[A-Za-z0-9._]+" required>
                            <div class="form-text">Entre 4 y 30 caracteres: letras, números, punto o guion bajo.</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-contrasena" class="form-label">Contraseña</label>
                                <input type="password" id="campo-contrasena" name="contrasena" class="form-control" autocomplete="new-password" minlength="8" required>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="campo-confirmar-contrasena" class="form-label">Confirmar contraseña</label>
                                <input type="password" id="campo-confirmar-contrasena" name="confirmar_contrasena" class="form-control" autocomplete="new-password" minlength="8" required>
                            </div>
                        </div>

                        <fieldset class="grupo-captcha mb-4">
                            <legend>Comprobación de seguridad</legend>
                            <div class="contenido-captcha">
                                <img id="imagen-captcha" src="<?= escaparTexto($imagenCaptcha) ?>" alt="Código de seguridad de cinco caracteres" class="imagen-captcha">
                                <div class="flex-grow-1">
                                    <label for="campo-captcha" class="form-label">Escribí el código de la imagen</label>
                                    <input type="text" id="campo-captcha" name="captcha" class="form-control text-uppercase" maxlength="5" autocomplete="off" required>
                                </div>
                            </div>
                            <a class="renovar-captcha" href="registro.php">Generar otro código</a>
                        </fieldset>

                        <button id="boton-registrar" type="submit" class="btn boton-sienra btn-lg w-100">Crear cuenta</button>
                    <?php require __DIR__ . "/partes/calles_usuario.php"; ?>
                    </form>

                    <p class="cambio-acceso mb-0">
                        ¿Ya tenés una cuenta? <a href="login.php">Ingresá</a>.
                    </p>
                </section>

                <aside class="col-lg-5 panel-marca-acceso panel-marca-registro">
                    <div class="contenido-marca-acceso">
                        <img src="assets/img/logo-sienra-provisional.png" class="logo-acceso" alt="Logo de Clínica Veterinaria Sienra">
                        <h2>Información organizada desde el comienzo</h2>
                        <p>El registro separa los datos personales, el acceso, el teléfono y el rol de cliente de acuerdo con el modelo de datos.</p>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <footer class="pie-pagina">
        <div class="container text-center">
            <small>&copy; Clínica Veterinaria Sienra.</small>
        </div>
    </footer>
</body>
</html>
