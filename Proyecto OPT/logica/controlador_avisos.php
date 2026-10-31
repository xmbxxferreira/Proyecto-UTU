<?php
// Cada usuario consulta y marca únicamente sus propios avisos.
if (!defined("ACCESO_APLICACION")) exit;
require_once __DIR__ . "/avisos.php";
$tituloPanel="Mis avisos de agenda";$seccionPanel="avisos";$descripcionPanel="Reservas, recordatorios, cambios de cita y llegadas.";
require dirname(__DIR__) . "/config/panel.php";
if ($rolPanel==="cliente") {
    if (($_GET["sondeo"] ?? "")==="1") {
        http_response_code(403);header("Content-Type: application/json; charset=utf-8");echo json_encode(["sin_leer"=>0]);
    } else { header("Location: agenda.php#avisos-agenda"); }
    $conexion->close();exit;
}
if (($_GET["sondeo"] ?? "")==="1") {
    header("Content-Type: application/json; charset=utf-8");header("Cache-Control: no-store");
    echo json_encode(["sin_leer"=>DatosAvisos::contar($conexion,$cedulaSesion,true)]);$conexion->close();exit;
}
// Si hay una restauración en curso se consultan los avisos existentes, sin generar otros.
if (bloquearCambios($conexion,0)) {
    try {generarAvisosPendientes($conexion);} finally {liberarCambios($conexion);}
}
if ($_SERVER["REQUEST_METHOD"]==="POST" && verificarFormularioPanel()) {
    DatosAvisos::marcarLeido($conexion,$cedulaSesion,(int)($_POST["id"] ?? 0));
    terminarPanel("avisos.php","El aviso se marcó como leído.");
}
$consulta=DatosAvisos::listar($conexion,$cedulaSesion,true);$avisos=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
require dirname(__DIR__) . "/vistas/avisos.php";$conexion->close();
