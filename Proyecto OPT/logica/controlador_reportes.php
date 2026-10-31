<?php
// La recepción exporta ventas. El encargado de stock exporta únicamente inventario.
if (!defined("ACCESO_APLICACION")) exit;
require_once __DIR__ . "/reportes.php";
$tituloPanel="Reportes";$seccionPanel="reportes";$descripcionPanel="Consultá un período y descargá la información en Excel o PDF.";
require dirname(__DIR__) . "/config/panel.php";
$tipo=$_GET["tipo"] ?? ($rolPanel==="stock" ? "stock" : "ventas");
if (!in_array($tipo,["ventas","stock"],true) || ($tipo==="ventas" && !in_array($rolPanel,["administrador","recepcionista"],true)) || ($tipo==="stock" && !in_array($rolPanel,["administrador","stock"],true))) {http_response_code(403);exit("No tenés permiso para exportar este reporte.");}
$mes=$_GET["mes"] ?? date("Y-m");$datosReporte=null;
try {
    $datosReporte=$tipo==="ventas" ? prepararReporteVentas($conexion,$mes) : prepararReporteStock($conexion);
    if (isset($_GET["formato"])) {
        $formato=$_GET["formato"];if (!in_array($formato,["xlsx","pdf"],true)) throw new RuntimeException("Elegí Excel o PDF.");
        $carpeta=$configuracionApp["directorio_privado"]."/temporales";if (!is_dir($carpeta)) mkdir($carpeta,0700,true);
        $ruta=tempnam($carpeta,"reporte_");
        try {
            guardarReporte($ruta,$formato,$datosReporte);registrarAuditoria($conexion,"exportar_reporte","Reporte ".$tipo." en ".$formato.". Período: ".$mes);
            header("Content-Type: ".($formato==="xlsx" ? "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" : "application/pdf"));
            header('Content-Disposition: attachment; filename="'.$tipo.'_'.($tipo==="ventas"?$mes:date("Y-m-d")).'.'.$formato.'"');header("Cache-Control: no-store");readfile($ruta);
        } finally { if (is_file($ruta)) unlink($ruta); }
        exit;
    }
} catch (mysqli_sql_exception $error) {$errorPanel="No se pudo consultar el reporte. Volvé a intentarlo.";}
catch (RuntimeException $error) {$errorPanel=$error->getMessage();}
require dirname(__DIR__) . "/vistas/reportes.php";$conexion->close();
