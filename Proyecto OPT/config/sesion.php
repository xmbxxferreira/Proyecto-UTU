<?php
// Comentarios de estudio: entrega 24/10/2026.
// La sesión conserva la identidad entre solicitudes de páginas distintas.
// Se guarda en el servidor y no equivale a una fila nueva en la tabla usuario.


require_once __DIR__ . "/aplicacion.php";
require_once __DIR__ . "/permisos.php";
require_once dirname(__DIR__) . "/datos/datos_sesion.php";
// Las fechas del sistema corresponden a la hora de Uruguay.
date_default_timezone_set("America/Montevideo");

function iniciarSesionSegura($registrarActividad = true)
{
    global $configuracionApp;
    if (PHP_SAPI!=="cli" && !headers_sent()) header("Cache-Control: no-store");
    // Inicia la sesión solamente si todavía no está iniciada.
    if (session_status() === PHP_SESSION_NONE) {
        // Guarda las sesiones en una carpeta local con permisos de escritura.
        $directorioSesiones = $configuracionApp["directorio_privado"] . "/sesiones";
        if (!is_dir($directorioSesiones)) {
            mkdir($directorioSesiones, 0700, true);
        }
        session_save_path($directorioSesiones);
        // El personal trabaja sin límite de inactividad. La recolección automática de PHP
        // no debe borrar esas sesiones; el cierre explícito elimina la sesión correspondiente.
        // Los clientes vencen con la comprobación de tiempo que aparece más abajo.
        ini_set("session.gc_probability", "0");
        ini_set("session.use_strict_mode", "1");
        session_set_cookie_params(["lifetime" => 0, "httponly" => true, "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off", "samesite" => "Lax", "path" => "/"]);
        session_start();
    }
    if (empty($_SESSION["token_actividad"])) $_SESSION["token_actividad"]=bin2hex(random_bytes(32));
    // Las consultas automáticas no mantienen abierta una cuenta sin actividad humana.
    if (isset($_SESSION["cedula_usuario"]) && ($_SESSION["rol_usuario"] ?? "cliente")==="cliente" && time() - (int) ($_SESSION["ultima_actividad"] ?? 0) > $configuracionApp["inactividad"]) {
        vaciarSesionActual("La sesión se cerró por inactividad. Ingresá nuevamente.");
    }
    if ($registrarActividad && ($_GET["sondeo"] ?? "") !== "1") $_SESSION["ultima_actividad"] = time();
}

function vaciarSesionActual($mensaje = "")
{
    $_SESSION = [];
    session_regenerate_id(true);
    if ($mensaje !== "") $_SESSION["mensaje_sesion"] = $mensaje;
}

function comprobarSesionActual($conexion)
{
    global $nombresRoles;
    if (!isset($_SESSION["cedula_usuario"])) return;
    $consulta = DatosSesion::buscarIdentidad($conexion, $_SESSION["cedula_usuario"]);
    $fila = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    // La versión cambia al modificar contraseñas o desactivar la cuenta.
    if (!$fila || (int) $fila["version_sesion"] !== (int) ($_SESSION["version_sesion"] ?? -1) || !isset($nombresRoles[$fila["permiso"]])) {
        vaciarSesionActual("La cuenta cambió o fue desactivada. Ingresá nuevamente.");
        return;
    }
    $_SESSION["rol_usuario"] = $fila["permiso"];
    $_SESSION["nombre_usuario"] = $fila["nombre_usuario"];
    $_SESSION["nombre"] = $fila["nombre"];
    $_SESSION["apellido"] = $fila["apellido"];
}
