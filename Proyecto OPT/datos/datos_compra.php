<?php
// Un pedido del carrito genera un comprobante pendiente de pago en la clínica.
if (!defined("ACCESO_APLICACION")) exit;
class DatosCompra
{
    public static function bloquearCliente($conexion,$cedula)
    {
        $consulta=$conexion->prepare("SELECT c.cedula_cliente FROM cliente c JOIN usuario u ON u.cedula=c.cedula_cliente WHERE c.cedula_cliente=? AND c.activo=1 AND u.activo=1 FOR UPDATE");
        $consulta->bind_param("s",$cedula);$consulta->execute();$hay=$consulta->get_result()->num_rows===1;$consulta->close();
        if (!$hay) throw new RuntimeException("Solo una cuenta de cliente activa puede confirmar una compra.");
    }

    public static function carrito($conexion,$cedula)
    {
        $consulta=$conexion->prepare("SELECT ca.sku_producto,ca.cantidad,p.nombre,p.precio,p.activo FROM carrito_item ca JOIN producto p ON p.sku=ca.sku_producto WHERE ca.cedula_usuario=? ORDER BY ca.sku_producto FOR UPDATE");
        $consulta->bind_param("s",$cedula);$consulta->execute();$filas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();return $filas;
    }

    public static function crearFactura($conexion,$cedula,$nombre,$rut)
    {
        $consulta=$conexion->prepare("INSERT INTO factura(cedula_cliente,nombre_veterinaria,fecha_factura,rut,hora,metodo_pago,cuotas,origen,estado_pago) VALUES(?,?,CURDATE(),?,CURTIME(),'Pago en clínica',1,'Tienda','Pendiente')");
        $consulta->bind_param("sss",$cedula,$nombre,$rut);$consulta->execute();$id=$conexion->insert_id;$consulta->close();return $id;
    }

    public static function agregarLinea($conexion,$factura,$producto,$iva)
    {
        $precio=round((float)$producto["precio"]/(1+$iva/100),4);$total=round((int)$producto["cantidad"]*(float)$producto["precio"],2);
        $consulta=$conexion->prepare("INSERT INTO detalle_factura(num_factura,sku_producto,cantidad,detalle,precio_unitario,iva,total_linea,metodo_pago,cuotas) VALUES(?,?,?,?,?,?,?,'Pago en clínica',1)");
        $consulta->bind_param("isisddd",$factura,$producto["sku_producto"],$producto["cantidad"],$producto["nombre"],$precio,$iva,$total);$consulta->execute();$id=$conexion->insert_id;$consulta->close();return $id;
    }

    public static function vaciar($conexion,$cedula)
    {
        $consulta=$conexion->prepare("DELETE FROM carrito_item WHERE cedula_usuario=?");$consulta->bind_param("s",$cedula);$consulta->execute();$consulta->close();
    }
}
