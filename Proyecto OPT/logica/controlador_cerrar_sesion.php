<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: cierre de la sesión sin borrar los datos de la cuenta.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/datos/conexion.php";
require_once __DIR__ . "/auditoria.php";

// Inicia la sesión para poder borrar sus datos.
iniciarSesionSegura();
if (!isset($_SESSION["cedula_usuario"])) {header("Location: index.php");exit;}
if (empty($_SESSION["token_salida"])) $_SESSION["token_salida"]=bin2hex(random_bytes(32));
$volver=($_SESSION["rol_usuario"] ?? "cliente")==="cliente" ? "index.php" : "inicio_panel.php";
$errorSalida="";
// Abrir el enlace muestra la pregunta. Solo la confirmación POST cierra la cuenta.
if ($_SERVER["REQUEST_METHOD"]!=="POST" || !hash_equals($_SESSION["token_salida"],$_POST["token_salida"] ?? "")) {
    if ($_SERVER["REQUEST_METHOD"]==="POST") $errorSalida="La confirmación venció. Volvé a intentarlo.";
    require dirname(__DIR__)."/vistas/cerrar_sesion.php";exit;
}
$cedulaSalida=$_SESSION["cedula_usuario"] ?? null;

// Borra los datos y cierra la sesión.
$_SESSION = [];
session_destroy();
// El cierre local funciona también si la base no está disponible.
$opcionesCookie=session_get_cookie_params();
setcookie(session_name(),"",["expires"=>time()-3600,"path"=>$opcionesCookie["path"],"secure"=>$opcionesCookie["secure"],"httponly"=>true,"samesite"=>"Lax"]);
if ($cedulaSalida!==null) {
    $conexion=(new ConexionBaseDatos())->conectar(false);
    if ($conexion) {registrarAuditoria($conexion,"cerrar_sesion","Se cerró la sesión de la cuenta.","","",$cedulaSalida);$conexion->close();}
}

// Vuelve a la página principal.
// La redirección envía al navegador a la página de destino.
// Cuando se completa una acción, exit impide seguir ejecutando el archivo.
header("Location: index.php");
exit;
