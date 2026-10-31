<?php
// Configuración compartida. Los datos de cada equipo se guardan en local.php.
// Las variables de entorno permiten usar la misma aplicación dentro de Docker.
if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

$configuracionApp = [
    "servidor" => getenv("VET_DB_HOST") ?: "127.0.0.1",
    "puerto" => (int) (getenv("VET_DB_PORT") ?: 3306),
    "usuario" => getenv("VET_DB_USER") ?: "vetsoft",
    "contrasena" => getenv("VET_DB_PASSWORD") ?: "",
    "base" => getenv("VET_DB_NAME") ?: "veterinaria_sienra",
    "url" => rtrim(getenv("VET_URL") ?: "http://localhost/Proyecto%20OPT", "/"),
    "inactividad" => 1800,
    "aviso_cita_horas" => 24,
    "aviso_vencimiento_dias" => 30,
    "dias_respaldos" => 30,
    "directorio_privado" => dirname(__DIR__, 2) . "/runtime",
    "clave_respaldo" => getenv("VET_BACKUP_KEY") ?: "",
    // Correo preparado para recuperación de contraseña. Se conecta en la instalación definitiva.
    // Completar servidor, puerto, seguridad, usuario, clave y remitente autorizados en local.php
    // o en las variables VET_SMTP_*. Dejarlos vacíos no simula un envío de correo exitoso.
    "correo_host" => getenv("VET_SMTP_HOST") ?: "",
    "correo_puerto" => (int) (getenv("VET_SMTP_PORT") ?: 587),
    "correo_seguridad" => getenv("VET_SMTP_SECURITY") ?: "tls",
    "correo_usuario" => getenv("VET_SMTP_USER") ?: "",
    "correo_clave" => getenv("VET_SMTP_PASSWORD") ?: "",
    "correo_remitente" => getenv("VET_SMTP_FROM") ?: "",
    "nombre_establecimiento" => "Clínica Veterinaria Sienra",
    "rut_establecimiento" => getenv("VET_RUT") ?: "",
    "iva_tienda" => (float) (getenv("VET_SHOP_TAX") ?: 0),
];

// No se distribuye local.php con contraseñas de un equipo real.
// Cron recibe una copia privada del entorno del contenedor, sin publicar esas variables.
if (PHP_SAPI==="cli" && getenv("VET_DB_HOST")===false && is_file($configuracionApp["directorio_privado"]."/configuracion_entorno.php")) {
    $configuracionApp=array_replace($configuracionApp,require $configuracionApp["directorio_privado"]."/configuracion_entorno.php");
}
if (is_file(__DIR__ . "/local.php")) {
    $configuracionApp = array_replace($configuracionApp, require __DIR__ . "/local.php");
}
$rutaAjustes=$configuracionApp["directorio_privado"]."/ajustes_establecimiento.php";
if (is_file($rutaAjustes)) $configuracionApp=array_replace($configuracionApp,require $rutaAjustes);

// Todos los formularios de este proyecto envían campos simples, no arreglos.
foreach (array_merge($_GET ?? [], $_POST ?? []) as $valorRecibido) {
    if (!is_string($valorRecibido)) { http_response_code(400); exit("La solicitud contiene un campo inválido."); }
}
if (PHP_SAPI !== "cli") {
    set_exception_handler(function ($error) {
        // Se registra el lugar del fallo sin enviar consultas, claves o trazas al visitante.
        error_log("VetSoft: " . get_class($error) . " en " . basename($error->getFile()) . ":" . $error->getLine());
        http_response_code(500);
        echo "No se pudo completar la operación. Volvé a intentarlo o avisá al administrador.";
    });
}
