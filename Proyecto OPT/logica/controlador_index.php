<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: información pública y enlaces que dependen de la sesión.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

require_once dirname(__DIR__) . "/config/sesion.php";

// Inicia la sesión y prepara los datos que cambian la navegación.
iniciarSesionSegura();
require_once dirname(__DIR__) . "/datos/conexion.php";
require_once __DIR__ . "/auditoria.php";
if (isset($_SESSION["cedula_usuario"])) {
    $conexion=(new ConexionBaseDatos())->conectar();
    comprobarSesionActual($conexion);
    if (isset($_SESSION["cedula_usuario"])) registrarAuditoria($conexion,"consulta_inicio","Se consultó el inicio del sitio.");
    $conexion->close();
}

$sesionActiva = isset($_SESSION["cedula_usuario"]);
$nombreSesion = htmlspecialchars($_SESSION["nombre"] ?? "");
$rolSesion = $_SESSION["rol_usuario"] ?? "cliente";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/index.php";
