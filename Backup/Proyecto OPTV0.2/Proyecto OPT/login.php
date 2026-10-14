<?php

require_once __DIR__ . "/config/sesion.php";
require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/vendor/autoload.php";

use Gregwar\Captcha\CaptchaBuilder;
use Gregwar\Captcha\PhraseBuilder;

// Inicia la sesión y evita mostrar el login a una persona que ya ingresó.
iniciarSesionSegura();

if (isset($_SESSION["cedula_usuario"])) {
    header("Location: index.php");
    exit;
}

// Prepara los textos antes de colocarlos dentro del HTML.
function escaparTexto($valor)
{
    return htmlspecialchars($valor, ENT_QUOTES, "UTF-8");
}

$mensajeError = "";
$nombreUsuario = "";

// Recibe y valida los datos cuando la persona envía el formulario.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombreUsuario = trim($_POST["nombre_usuario"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";
    $captchaIngresado = trim($_POST["captcha"] ?? "");
    $captchaEsperado = $_SESSION["captcha_login"] ?? "";
    $captchaValido = $captchaIngresado !== ""
        && strtolower($captchaIngresado) === strtolower($captchaEsperado);

    unset($_SESSION["captcha_login"]);

    if ($nombreUsuario === "" || $contrasena === "") {
        $mensajeError = "Completá el usuario y la contraseña.";
    } elseif (!$captchaValido) {
        $mensajeError = "El código de seguridad no coincide con la imagen.";
    } else {
        // Busca los datos del usuario y su permiso.
        $objetoConexion = new ConexionBaseDatos();
        $conexionBaseDatos = $objetoConexion->conectar();

        $consultaBuscarUsuario = "SELECT
            l.cedula_usuario,
            l.nombre_usuario,
            l.contrasena_hash,
            u.nombre,
            u.apellido,
            e.permiso
        FROM login AS l
        INNER JOIN usuario AS u
            ON u.cedula = l.cedula_usuario
        LEFT JOIN empleado AS e
            ON e.cedula_empleado = u.cedula
        WHERE l.nombre_usuario = ?";

        $sentencia = $conexionBaseDatos->prepare($consultaBuscarUsuario);
        $sentencia->bind_param("s", $nombreUsuario);
        $sentencia->execute();
        $usuarioEncontrado = $sentencia->get_result()->fetch_assoc();

        // Compara la contraseña con el hash guardado.
        if ($usuarioEncontrado && password_verify($contrasena, $usuarioEncontrado["contrasena_hash"])) {
            $rolUsuario = "cliente";

            if ($usuarioEncontrado["permiso"] !== null && $usuarioEncontrado["permiso"] !== "") {
                $rolUsuario = $usuarioEncontrado["permiso"];
            }

            session_regenerate_id(true);

            $_SESSION["cedula_usuario"] = $usuarioEncontrado["cedula_usuario"];
            $_SESSION["nombre_usuario"] = $usuarioEncontrado["nombre_usuario"];
            $_SESSION["nombre"] = $usuarioEncontrado["nombre"];
            $_SESSION["apellido"] = $usuarioEncontrado["apellido"];
            $_SESSION["rol_usuario"] = $rolUsuario;

            $sentencia->close();
            $conexionBaseDatos->close();

            header("Location: index.php");
            exit;
        }

        $mensajeError = "El usuario o la contraseña son incorrectos.";

        $sentencia->close();
        $conexionBaseDatos->close();
    }
}

// Genera el CAPTCHA que se mostrará en el formulario.
$constructorFrase = new PhraseBuilder(5, "23456789ABCDEFGHJKLMNPQRSTUVWXYZ");
$constructorCaptcha = new CaptchaBuilder(null, $constructorFrase);
$constructorCaptcha->setMaxBehindLines(4);
$constructorCaptcha->setMaxFrontLines(3);
$constructorCaptcha->build(190, 62);

$_SESSION["captcha_login"] = $constructorCaptcha->getPhrase();
$imagenCaptcha = $constructorCaptcha->inline();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ingreso de usuarios de Clínica Veterinaria Sienra.">
    <title>Ingresar | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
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
                    <form id="formulario-login" action="login.php" method="post" class="formulario-acceso">
                        <div class="mb-3">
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
