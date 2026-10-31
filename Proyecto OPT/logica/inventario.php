<?php
// La lógica asigna primero los lotes con vencimiento más cercano.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_inventario.php";
function descontarStockLinea($conexion,$detalle,$sku,$cantidad)
{
    if ($sku===null || $sku==="") return;
    if ($cantidad<=0 || floor((float)$cantidad)!=(float)$cantidad || (float)$cantidad>2147483647) throw new RuntimeException("Los productos se facturan en unidades enteras positivas.");
    $lotes=DatosInventario::lotesVendibles($conexion,$sku);
    $stock=array_sum(array_column($lotes,"cantidad_disponible"));
    if ($stock<(int)$cantidad) throw new RuntimeException("No hay suficientes unidades no vencidas del producto ".$sku.".");
    $pendientes=(int)$cantidad;
    foreach ($lotes as $lote) {
        $salida=min($pendientes,(int)$lote["cantidad_disponible"]);
        DatosInventario::moverCantidad($conexion,(int)$lote["id_lote_producto"],-$salida);
        DatosInventario::registrarMovimiento($conexion,(int)$lote["id_lote_producto"],$detalle,"Venta",-$salida,"Salida por factura",$_SESSION["cedula_usuario"] ?? null);
        $pendientes-=$salida;if ($pendientes===0) break;
    }
}

function reintegrarStockLinea($conexion,$detalle)
{
    // Solo se devuelve lo descontado por esta versión. Una factura antigua sin movimiento no crea stock.
    foreach (DatosInventario::saldosLinea($conexion,$detalle) as $saldo) {
        $cantidad=-(int)$saldo["saldo"];
        DatosInventario::moverCantidad($conexion,(int)$saldo["id_lote_producto"],$cantidad);
        DatosInventario::registrarMovimiento($conexion,(int)$saldo["id_lote_producto"],$detalle,"Devolución",$cantidad,"Reintegro por modificación o baja de factura",$_SESSION["cedula_usuario"] ?? null);
    }
}
