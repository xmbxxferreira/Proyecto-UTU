<?php
// Los mismos datos alimentan la pantalla, el Excel y el PDF.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_reportes.php";
require_once __DIR__ . "/exportar_reportes.php";
function prepararReporteVentas($conexion,$mes)
{
    if (!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/',$mes)) throw new RuntimeException("Elegí un mes válido.");
    $desde=$mes."-01";$hasta=date("Y-m-d",strtotime($desde." +1 month"));$ventas=DatosReportes::ventas($conexion,$desde,$hasta);$filas=[];$totales=[5=>0,6=>0,7=>0];
    foreach ($ventas as $venta) {
        $filas[]=[(int)$venta["num_factura"],$venta["fecha_factura"],$venta["cedula_cliente"],$venta["cliente"],$venta["metodo_pago"],(float)$venta["base"],(float)$venta["iva"],(float)$venta["total"],$venta["estado_pago"]];
        $totales[5]+=(float)$venta["base"];$totales[6]+=(float)$venta["iva"];$totales[7]+=(float)$venta["total"];
    }
    return ["titulo"=>"Clínica Veterinaria Sienra", "periodo"=>"Reporte de ventas del mes ".$mes,"cabeceras"=>["Factura","Fecha","Cédula","Cliente","Pago","Base ($)","IVA ($)","Total ($)","Estado"],"filas"=>$filas,"moneda"=>[5,6,7],"totales"=>$totales];
}

function prepararReporteStock($conexion)
{
    $filas=[];
    foreach (DatosReportes::stock($conexion) as $producto) $filas[]=[$producto["sku"],$producto["nombre"],(int)$producto["disponible"],(int)$producto["vencido"],(int)$producto["stock_minimo"]];
    return ["titulo"=>"Clínica Veterinaria Sienra","periodo"=>"Reporte de stock al ".date("d/m/Y H:i"),"cabeceras"=>["SKU","Producto","Disponible","Vencido","Mínimo"],"filas"=>$filas,"moneda"=>[],"totales"=>[]];
}

function guardarReporte($ruta,$formato,$datos)
{
    if ($formato==="xlsx") escribirExcelReporte($ruta,$datos["titulo"],$datos["periodo"],$datos["cabeceras"],$datos["filas"],$datos["moneda"],$datos["totales"]);
    elseif ($formato==="pdf") escribirPdfReporte($ruta,$datos["titulo"],$datos["periodo"],$datos["cabeceras"],$datos["filas"],$datos["moneda"],$datos["totales"]);
    else throw new RuntimeException("El formato del reporte no es válido.");
}

function generarReportesMensuales($conexion,$mes)
{
    global $configuracionApp;
    $datos=prepararReporteVentas($conexion,$mes);$carpeta=$configuracionApp["directorio_privado"]."/reportes";
    if (!is_dir($carpeta) && !mkdir($carpeta,0700,true)) throw new RuntimeException("No se pudo crear la carpeta de reportes.");
    foreach (["xlsx","pdf"] as $formato) guardarReporte($carpeta."/ventas_".$mes.".".$formato,$formato,$datos);
}
