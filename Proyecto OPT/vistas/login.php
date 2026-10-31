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
    <meta name="description" content="Ingreso de usuarios de Clínica Veterinaria Sienra.">
    <title>Ingresar | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">

    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-acceso">
    <header>
        <!-- Navegación de la página de ingreso. -->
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
                    <a class="btn boton-sienra" href="registro.php">Registrarse</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="contenido-acceso">
        <div class="container">
            <div class="row g-0 caja-acceso align-items-stretch">
                <section id="seccion-login" class="col-lg-6 columna-formulario">
                    <span class="subtitulo-seccion">Acceso personal</span>
                    <h1 id="titulo-login">Bienvenido nuevamente</h1>
                    <p class="introduccion-acceso">Ingresá con el usuario y la contraseña que elegiste durante el registro.</p>

                    <?php if (($_GET["registro"] ?? "") === "ok"): ?>
                        <div id="mensaje-exito-login" class="alert alert-success" role="status">
                            El registro se completó correctamente. Ya podés iniciar sesión.
                        </div>
                    <?php endif; ?>

                    <?php if ($mensajeError !== ""): ?>
                        <div id="mensaje-error-login" class="alert alert-danger" role="alert">
                            <?= escaparTexto($mensajeError) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Formulario para iniciar sesión. -->
                    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
                    <form id="formulario-login" action="login.php" method="post" class="formulario-acceso">
                        <div class="mb-3">
                            <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                            <label for="campo-nombre-usuario" class="form-label">Usuario</label>
                            <input
                                type="text"
                                id="campo-nombre-usuario"
                                name="nombre_usuario"
                                class="form-control form-control-lg"
                                value="<?= escaparTexto($nombreUsuario) ?>"
                                autocomplete="username"
                                maxlength="30"
                                required
                                autofocus
                            >
                        </div>

                        <div class="mb-4">
                            <label for="campo-contrasena" class="form-label">Contraseña</label>
                            <input
                                type="password"
                                id="campo-contrasena"
                                name="contrasena"
                                class="form-control form-control-lg"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <fieldset class="grupo-captcha mb-4">
                            <legend>Comprobación de seguridad</legend>
                            <div class="contenido-captcha">
                                <img
                                    src="<?= escaparTexto($imagenCaptcha) ?>"
                                    alt="Código de seguridad de cinco caracteres"
                                    id="imagen-captcha"
                                    class="imagen-captcha"
                                >
                                <div class="flex-grow-1">
                                    <label for="campo-captcha" class="form-label">Escribí el código de la imagen</label>
                                    <input
                                        type="text"
                                        id="campo-captcha"
                                        name="captcha"
                                        class="form-control text-uppercase"
                                        maxlength="5"
                                        autocomplete="off"
                                        required
                                    >
                                </div>
                            </div>
                            <a class="renovar-captcha" href="login.php">Generar otro código</a>
                        </fieldset>

                        <button id="boton-ingresar" type="submit" class="btn boton-sienra btn-lg w-100">Ingresar</button>
                    </form>
                    <p class="mt-3"><a href="recuperar_clave.php">Olvidé mi contraseña</a></p>

                    <p class="cambio-acceso mb-0">
                        ¿Todavía no tenés una cuenta? <a href="registro.php">Registrate</a>.
                    </p>
                </section>

                <aside class="col-lg-6 panel-marca-acceso">
                    <div class="contenido-marca-acceso">
                        <img
                            src="assets/img/logo-sienra-provisional.png"
                            class="logo-acceso"
                            alt="Logo de Clínica Veterinaria Sienra"
                        >
                        <h2>Un acceso seguro y sencillo</h2>
                        <p>La cuenta permitirá vincular futuras gestiones con la información registrada en la clínica.</p>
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

