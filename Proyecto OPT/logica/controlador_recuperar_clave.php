<?php
require_once __DIR__ . "/operaciones.php";
// El formulario público usa CAPTCHA; el restablecimiento exige el enlace y el token de sesión.
if (!defined("ACCESO_APLICACION")) exit;
require dirname(__DIR__) . "/config/sesion.php";
require dirname(__DIR__) . "/datos/conexion.php";
require dirname(__DIR__) . "/datos/datos_recuperacion.php";
require_once __DIR__ . "/correo.php";require_once __DIR__ . "/auditoria.php";
require dirname(__DIR__) . "/vendor/autoload.php";
iniciarSesionSegura();header("Cache-Control: no-store");header("Referrer-Policy: no-referrer");
$tokenEnlace=$_POST["token_enlace"] ?? $_GET["token"] ?? "";
$restablecer=$tokenEnlace!=="";$error="";$mensaje="";$correo=trim($_POST["correo"] ?? "");
if (empty($_SESSION["token_recuperacion"])) $_SESSION["token_recuperacion"]=bin2hex(random_bytes(32));
if ($_SERVER["REQUEST_METHOD"]==="POST") {
    if (!hash_equals($_SESSION["token_recuperacion"],$_POST["token_formulario"] ?? "")) $error="El formulario venció. Volvé a abrirlo.";
    elseif ($restablecer) {
        $clave=$_POST["contrasena"] ?? "";
        if (!preg_match('/^[a-f0-9]{64}$/',$tokenEnlace) || strlen($clave)<8 || strlen($clave)>72 || $clave!==($_POST["confirmar_contrasena"] ?? "")) $error="Revisá el enlace y escribí dos veces una contraseña de entre 8 y 72 caracteres.";
        else {
            $conexion=(new ConexionBaseDatos())->conectar();
if (($_SERVER["REQUEST_METHOD"] ?? "")==="POST" && !bloquearCambios($conexion)) {http_response_code(409);exit("Hay otra operación en curso. Volvé a intentarlo en un momento.");}$conexion->begin_transaction();
            try {
                $cedula=DatosRecuperacion::consumir($conexion,$tokenEnlace,password_hash($clave,PASSWORD_DEFAULT));
                registrarAuditoria($conexion,"recuperar_clave","Contraseña restablecida por un enlace temporal.","login",$cedula,$cedula);
                $conexion->commit();vaciarSesionActual("La contraseña se cambió. Ingresá con la nueva clave.");
                header("Location: login.php");exit;
            } catch (mysqli_sql_exception $fallo) {$conexion->rollback();$error="No se pudo actualizar la contraseña. Solicitá otro enlace.";}
            catch (RuntimeException $fallo) {$conexion->rollback();$error=$fallo->getMessage();}
            $conexion->close();
        }
    } else {
        $captcha=$_SESSION["captcha_recuperacion"] ?? "";unset($_SESSION["captcha_recuperacion"]);
        if (!filter_var($correo,FILTER_VALIDATE_EMAIL) || strlen($correo)>150) $error="Ingresá un correo válido.";
        elseif ($captcha==="" || strcasecmp($captcha,trim($_POST["captcha"] ?? ""))!==0) $error="El código de seguridad no coincide con la imagen.";
        elseif ($configuracionApp["correo_host"]==="" || $configuracionApp["correo_remitente"]==="") $error="La recuperación por correo todavía no fue configurada. Contactá al administrador de la clínica.";
        else {
            $mensaje="Si el correo corresponde a una cuenta activa, recibirás un enlace temporal. Revisá también la carpeta de correo no deseado.";
            $conexion=(new ConexionBaseDatos())->conectar();
if (($_SERVER["REQUEST_METHOD"] ?? "")==="POST" && !bloquearCambios($conexion)) {http_response_code(409);exit("Hay otra operación en curso. Volvé a intentarlo en un momento.");}$cuenta=DatosRecuperacion::buscarCuenta($conexion,$correo);
            if ($cuenta && DatosRecuperacion::solicitudesRecientes($conexion,$cuenta["cedula"])<3) {
                $conexion->begin_transaction();
                try {
                    $token=bin2hex(random_bytes(32));DatosRecuperacion::crearSolicitud($conexion,$cuenta["cedula"],hash("sha256",$token));
                    enviarCorreoRecuperacion($correo,$configuracionApp["url"]."/recuperar_clave.php?token=".$token);
                    registrarAuditoria($conexion,"solicitar_recuperacion","Se envió un enlace de recuperación.","login",$cuenta["cedula"],$cuenta["cedula"]);
                    $conexion->commit();
                } catch (Throwable $fallo) {
                    $conexion->rollback();registrarAuditoria($conexion,"correo_fallido","No se pudo entregar un correo de recuperación. Revisar la configuración del servidor.");
                }
            }
            $conexion->close();
        }
    }
}
$imagenCaptcha="";
if (!$restablecer) {
    require_once __DIR__ . "/captcha.php";
    $generador=crearCaptchaLegible();
    $_SESSION["captcha_recuperacion"]=$generador->getPhrase();$imagenCaptcha=$generador->inline();
}
require dirname(__DIR__) . "/vistas/recuperar_clave.php";
