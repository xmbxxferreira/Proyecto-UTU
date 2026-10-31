<?php
// Las fechas y el texto se validan antes de consultar la auditoría.
if (!defined("ACCESO_APLICACION")) exit;
$tituloPanel="Bitácora de acciones";$seccionPanel="bitacora";$descripcionPanel="Consultá las acciones, el usuario, la fecha, la hora, la dirección y la IP.";
require dirname(__DIR__) . "/config/panel.php";
$busqueda=trim($_GET["busqueda"] ?? "");$desde=$_GET["desde"] ?? date("Y-m-01");$hasta=$_GET["hasta"] ?? date("Y-m-d");
if (!fechaValidaPanel($desde) || !fechaValidaPanel($hasta) || $desde>$hasta || mb_strlen($busqueda)>100) {
    $errorPanel="Revisá las fechas y el texto de búsqueda.";$registros=[];
} else {
    $consulta=DatosAuditoria::listar($conexion,$busqueda,$desde,$hasta);$registros=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
}
require dirname(__DIR__) . "/vistas/bitacora.php";$conexion->close();
