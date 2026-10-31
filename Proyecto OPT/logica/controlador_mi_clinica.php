<?php
// El identificador del cliente siempre sale de la sesión, nunca de la dirección recibida.
if (!defined("ACCESO_APLICACION")) exit;
require dirname(__DIR__) . "/datos/datos_mi_clinica.php";
$tituloPanel="Mis mascotas y atenciones";$seccionPanel="mi_clinica";$descripcionPanel="Consultá las vacunas, las atenciones y los comprobantes de tu cuenta.";
require dirname(__DIR__) . "/config/panel.php";
$consulta=DatosMiClinica::mascotas($conexion,$cedulaSesion);$mascotas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
$elegida=null;$id=(int)($_GET["mascota"] ?? ($mascotas[0]["id_mascota"] ?? 0));
foreach ($mascotas as $mascota) if ((int)$mascota["id_mascota"]===$id) $elegida=$mascota;
if (isset($_GET["mascota"]) && !$elegida) {http_response_code(404);exit("No se encontró una mascota de tu cuenta.");}
$vacunas=$servicios=[];
if ($elegida) {
    $consulta=DatosMiClinica::vacunas($conexion,$cedulaSesion,$id);$vacunas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
    $consulta=DatosMiClinica::servicios($conexion,$cedulaSesion,$id);$servicios=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
    foreach ($servicios as &$servicio) {
        $consulta=DatosMiClinica::atenciones($conexion,$cedulaSesion,(int)$servicio["id_servicio"]);$servicio["atenciones"]=array_column($consulta->get_result()->fetch_all(MYSQLI_ASSOC),"atencion_realizada");$consulta->close();
    }
    unset($servicio);
}
$consulta=DatosMiClinica::facturas($conexion,$cedulaSesion);$facturas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
$detalleFactura=[];$facturaElegida=null;
if (isset($_GET["factura"])) {
    foreach ($facturas as $factura) if ((int)$factura["num_factura"]===(int)$_GET["factura"]) $facturaElegida=$factura;
    if (!$facturaElegida) {http_response_code(404);exit("No se encontró una factura de tu cuenta.");}
    $consulta=DatosMiClinica::detallesFactura($conexion,$cedulaSesion,(int)$facturaElegida["num_factura"]);$detalleFactura=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
}
require dirname(__DIR__) . "/vistas/mi_clinica.php";$conexion->close();
