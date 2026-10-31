<?php
require_once __DIR__ . "/operaciones.php";
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: validación del registro y creación de la cuenta como cliente.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_registro.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";
require_once __DIR__ . "/auditoria.php";

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/config/conexion.php";
require_once dirname(__DIR__) . "/vendor/autoload.php";

use Gregwar\Captcha\CaptchaBuilder;
use Gregwar\Captcha\PhraseBuilder;

// Inicia la sesión y evita registrar nuevamente a una persona que ya ingresó.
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

// Guarda los errores y los datos escritos en el formulario.
$errores = [];
$datosRegistro = [
    "nombre" => "",
    "apellido" => "",
    "telefono" => "",
    "cedula" => "",
    "domicilio" => "",
    "barrio" => "",
    "genero" => "",
    "correo" => "",
    "nombre_usuario" => "", "calle1" => "", "calle2" => "",
];

// Recibe y valida los datos cuando la persona envía el formulario.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach (array_keys($datosRegistro) as $campo) {
        $datosRegistro[$campo] = trim($_POST[$campo] ?? "");
    }

    $contrasena = $_POST["contrasena"] ?? "";
    $confirmarContrasena = $_POST["confirmar_contrasena"] ?? "";
    $captchaIngresado = trim($_POST["captcha"] ?? "");
    // La respuesta correcta se conserva en la sesión, no en un campo oculto del HTML.
    // La comparación comprueba que la respuesta recibida corresponde a esa imagen.
    $captchaEsperado = $_SESSION["captcha_registro"] ?? "";
    $captchaValido = $captchaIngresado !== ""
        && strtolower($captchaIngresado) === strtolower($captchaEsperado);

    // Se descarta la respuesta usada para no aceptar el mismo desafío indefinidamente.
    // Al terminar la petición se genera otra imagen para el siguiente intento.
    unset($_SESSION["captcha_registro"]);

    // La cédula se mantiene como una cadena, aunque contenga números.
    // Se quitan separadores para comparar siempre el mismo formato en la base.
    $datosRegistro["cedula"] = preg_replace("/\D+/", "", $datosRegistro["cedula"]);

    if (!$captchaValido) {
        $errores[] = "El código de seguridad no coincide con la imagen.";
    }

    foreach (["nombre", "apellido", "telefono", "cedula", "domicilio", "barrio", "genero", "correo", "nombre_usuario"] as $campo) {
        if ($datosRegistro[$campo] === "") {
            $errores[] = "Todos los campos son obligatorios.";
            break;
        }
    }

    if (!filter_var($datosRegistro["correo"], FILTER_VALIDATE_EMAIL)) {
        $errores[] = "Ingresá un correo electrónico válido.";
    }

    if (!preg_match("/^\d{7,8}$/", $datosRegistro["cedula"])) {
        $errores[] = "La cédula debe contener siete u ocho números.";
    }

    if (!preg_match("/^[0-9+() .-]{8,20}$/", $datosRegistro["telefono"])) {
        $errores[] = "Ingresá un número de teléfono válido.";
    }

    if (!preg_match("/^[A-Za-z0-9._]{4,30}$/", $datosRegistro["nombre_usuario"])) {
        $errores[] = "El usuario debe tener entre 4 y 30 caracteres y usar solamente letras, números, punto o guion bajo.";
    }

    if (strlen($datosRegistro["nombre"]) > 50 || strlen($datosRegistro["apellido"]) > 50) {
        $errores[] = "El nombre y el apellido pueden tener hasta 50 caracteres.";
    }

    if (strlen($datosRegistro["domicilio"]) > 120 || strlen($datosRegistro["barrio"]) > 60) {
        $errores[] = "El domicilio o el barrio superan el tamaño permitido.";
    }

    $generosPermitidos = ["femenino", "masculino", "otro", "no_especifica"];
    if (!in_array($datosRegistro["genero"], $generosPermitidos, true)) {
        $errores[] = "Seleccioná una opción de género válida.";
    }

    if (strlen($contrasena) < 8 || strlen($contrasena)>72) {
        $errores[] = "La contraseña debe contener al menos ocho caracteres.";
    }

    // La comparación estricta comprueba las dos entradas antes de guardar la cuenta.
    // Si no coinciden, se informa un error en lugar de guardar una contraseña diferente.
    if ($contrasena !== $confirmarContrasena) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    foreach (["calle1","calle2"] as $calle) if (mb_strlen($datosRegistro[$calle])>120) $errores[]="Cada calle admite hasta 120 caracteres.";
    if ($errores === []) {
        $conexionBaseDatos=(new ConexionBaseDatos())->conectar();
        if (!bloquearCambios($conexionBaseDatos)) $errores[]="Hay otra operación en curso. Intentá nuevamente.";
        else {
            $conexionBaseDatos->begin_transaction();
            try {
                $sentencia=DatosRegistro::buscarDatosRepetidos($conexionBaseDatos,$datosRegistro);
                $duplicado=$sentencia->get_result()->num_rows>0;$sentencia->close();
                if ($duplicado) throw new RuntimeException("La cédula, el correo o el nombre de usuario ya se encuentran registrados.");
                $sentencia=DatosRegistro::agregarDatosPersonales($conexionBaseDatos,$datosRegistro);$sentencia->close();
                $sentencia=DatosRegistro::agregarCliente($conexionBaseDatos,$datosRegistro);$sentencia->close();
                $sentencia=DatosRegistro::agregarTelefono($conexionBaseDatos,$datosRegistro);$sentencia->close();
                $hash=password_hash($contrasena,PASSWORD_DEFAULT);
                $sentencia=DatosRegistro::agregarLogin($conexionBaseDatos,$datosRegistro,$hash);$sentencia->close();
                DatosCamposDocumento::guardarCalles($conexionBaseDatos,$datosRegistro["cedula"],$datosRegistro["calle1"],$datosRegistro["calle2"]);
                registrarAuditoria($conexionBaseDatos,"registrar_cliente","Alta desde el formulario público.","usuario",$datosRegistro["cedula"],$datosRegistro["cedula"]);
                $conexionBaseDatos->commit();header("Location: login.php?registro=ok");exit;
            } catch (mysqli_sql_exception $error) {$conexionBaseDatos->rollback();$errores[]="No se creó la cuenta. Revisá que la cédula, el correo y el usuario no estén repetidos.";}
            catch (RuntimeException $error) {$conexionBaseDatos->rollback();$errores[]=$error->getMessage();}
        }
        $conexionBaseDatos->close();
    }
}

// Genera el CAPTCHA que se mostrará en el formulario.
require_once __DIR__ . "/captcha.php";
$constructorCaptcha = crearCaptchaLegible();

$_SESSION["captcha_registro"] = $constructorCaptcha->getPhrase();
$imagenCaptcha = $constructorCaptcha->inline();

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
$callesFormulario=["calle1"=>$datosRegistro["calle1"],"calle2"=>$datosRegistro["calle2"]];
require dirname(__DIR__) . "/vistas/registro.php";
