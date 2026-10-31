<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: ingreso con nombre de usuario, contraseña y CAPTCHA.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_login.php";

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/config/conexion.php";
require_once dirname(__DIR__) . "/vendor/autoload.php";
require_once __DIR__ . "/auditoria.php";

use Gregwar\Captcha\CaptchaBuilder;
use Gregwar\Captcha\PhraseBuilder;

// Inicia la sesión y evita mostrar el login a una persona que ya ingresó.
iniciarSesionSegura();

if (isset($_SESSION["cedula_usuario"])) {
    // La redirección envía al navegador a la página de destino.
    // Cuando se completa una acción, exit impide seguir ejecutando el archivo.
    header("Location: index.php");
    exit;
}

// Prepara los textos antes de colocarlos dentro del HTML.
function escaparTexto($valor)
{
    return htmlspecialchars($valor, ENT_QUOTES, "UTF-8");
}

$mensajeError = $_SESSION["mensaje_sesion"] ?? "";
unset($_SESSION["mensaje_sesion"]);
$nombreUsuario = "";

// Recibe y valida los datos cuando la persona envía el formulario.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // trim quita espacios alrededor del usuario; no se aplica a la contraseña.
    // Un espacio escrito en la contraseña forma parte de lo que se debe verificar.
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

        $sentencia = DatosLogin::buscarUsuarioPorNombre($conexionBaseDatos, $nombreUsuario);

        $usuarioEncontrado = $sentencia->get_result()->fetch_assoc();

        // Compara la contraseña con el hash guardado.
        // password_verify compara la entrada con el hash, no con texto sin protección.
        // La cuenta debe existir y la contraseña debe ser válida para crear la sesión.
        if ($usuarioEncontrado && password_verify($contrasena, $usuarioEncontrado["contrasena_hash"])) {
            $rolUsuario = "cliente";

            if ($usuarioEncontrado["permiso"] !== null && $usuarioEncontrado["permiso"] !== "") {
                $rolUsuario = isset($nombresRoles[$usuarioEncontrado["permiso"]]) ? $usuarioEncontrado["permiso"] : "cliente";
            }

            // Después de autenticar se reemplaza el identificador de la sesión.
            // Esto evita conservar el mismo identificador anónimo con el que se abrió el login.
            session_regenerate_id(true);

            $_SESSION["cedula_usuario"] = $usuarioEncontrado["cedula_usuario"];
            $_SESSION["nombre_usuario"] = $usuarioEncontrado["nombre_usuario"];
            $_SESSION["nombre"] = $usuarioEncontrado["nombre"];
            $_SESSION["apellido"] = $usuarioEncontrado["apellido"];
            $_SESSION["rol_usuario"] = $rolUsuario;
            $_SESSION["version_sesion"] = (int) $usuarioEncontrado["version_sesion"];
            $_SESSION["ultima_actividad"] = time();
            registrarAuditoria($conexionBaseDatos, "inicio_sesion", "Ingreso correcto al sistema.");

            $sentencia->close();
            $conexionBaseDatos->close();

            header("Location: index.php");
            exit;
        }

        $mensajeError = "El usuario o la contraseña son incorrectos.";
        registrarAuditoria($conexionBaseDatos, "ingreso_rechazado", "Credenciales rechazadas.", "login", "", null);

        $sentencia->close();
        $conexionBaseDatos->close();
    }
}

// Genera el CAPTCHA que se mostrará en el formulario.
// La biblioteca crea un desafío nuevo y la sesión conserva su respuesta.
// La imagen se envía a la vista sin mostrar la respuesta como texto del formulario.
require_once __DIR__ . "/captcha.php";
$constructorCaptcha = crearCaptchaLegible();

$_SESSION["captcha_login"] = $constructorCaptcha->getPhrase();
$imagenCaptcha = $constructorCaptcha->inline();

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/login.php";
