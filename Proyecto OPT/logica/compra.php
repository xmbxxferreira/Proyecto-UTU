<?php
// El precio se vuelve a leer de la base y el stock se descuenta junto con el pedido.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_compra.php";
require_once __DIR__ . "/inventario.php";require_once __DIR__ . "/avisos.php";require_once __DIR__ . "/auditoria.php";
function confirmarCompra($conexion,$cedula)
{
    global $configuracionApp;
    if (!preg_match('/^\d{12}$/',$configuracionApp["rut_establecimiento"])) throw new RuntimeException("La clínica debe completar los datos del establecimiento antes de confirmar pedidos.");
    $iva=(float)$configuracionApp["iva_tienda"];
    if ($iva<0 || $iva>100) throw new RuntimeException("El IVA de la tienda no está configurado correctamente.");
    $conexion->begin_transaction();
    try {
        DatosCompra::bloquearCliente($conexion,$cedula);$productos=DatosCompra::carrito($conexion,$cedula);
        if (!$productos) throw new RuntimeException("El carrito está vacío o el pedido ya fue confirmado.");
        foreach ($productos as $producto) if (!$producto["activo"] || (int)$producto["cantidad"]<1 || (int)$producto["cantidad"]>20) throw new RuntimeException("Revisá los productos y las cantidades del carrito.");
        $factura=DatosCompra::crearFactura($conexion,$cedula,$configuracionApp["nombre_establecimiento"],$configuracionApp["rut_establecimiento"]);
        foreach ($productos as $producto) {
            $detalle=DatosCompra::agregarLinea($conexion,$factura,$producto,$iva);descontarStockLinea($conexion,$detalle,$producto["sku_producto"],$producto["cantidad"]);
        }
        DatosCompra::vaciar($conexion,$cedula);
        DatosAvisos::crear($conexion,$cedula,"pedido-".$factura,"Pedido confirmado","Tu pedido número ".$factura." quedó pendiente de retiro y pago en la clínica.","mi_clinica.php?factura=".$factura);
        foreach (DatosAvisos::listarPersonal($conexion,["administrador","recepcionista"]) as $empleado) DatosAvisos::crear($conexion,$empleado["cedula_empleado"],"pedido-".$factura,"Nuevo pedido para retiro","Hay un pedido de la tienda pendiente de pago: ".$factura.".","facturas.php?editar=".$factura);
        registrarAuditoria($conexion,"confirmar_compra","Se confirmó un pedido para retiro y pago presencial.","factura",$factura);
        $conexion->commit();return $factura;
    } catch (Throwable $error) {$conexion->rollback();throw $error;}
}
