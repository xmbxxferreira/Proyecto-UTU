<?php
// Los reportes toman únicamente facturas vigentes con pago registrado.
if (!defined("ACCESO_APLICACION")) exit;
class DatosReportes
{
    public static function ventas($conexion,$desde,$hasta)
    {
        $consulta=$conexion->prepare("SELECT f.num_factura,f.fecha_factura,f.cedula_cliente,CONCAT(u.nombre,' ',u.apellido) AS cliente,f.metodo_pago,f.estado_pago,COALESCE(SUM(ROUND(d.cantidad*d.precio_unitario,2)),0) AS base,COALESCE(SUM(d.total_linea-ROUND(d.cantidad*d.precio_unitario,2)),0) AS iva,COALESCE(SUM(d.total_linea),0) AS total FROM factura f JOIN usuario u ON u.cedula=f.cedula_cliente LEFT JOIN detalle_factura d ON d.num_factura=f.num_factura AND d.activo=1 WHERE f.activo=1 AND f.estado_pago IN('Pagado','Registrado') AND f.fecha_factura>=? AND f.fecha_factura<? GROUP BY f.num_factura,f.fecha_factura,f.cedula_cliente,u.nombre,u.apellido,f.metodo_pago,f.estado_pago ORDER BY f.fecha_factura,f.num_factura");
        $consulta->bind_param("ss",$desde,$hasta);$consulta->execute();$filas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();return $filas;
    }

    public static function stock($conexion)
    {
        return $conexion->query("SELECT p.sku,p.nombre,p.stock_minimo,COALESCE(SUM(IF(l.fecha_vencimiento IS NULL OR l.fecha_vencimiento>=CURDATE(),l.cantidad_disponible,0)),0) AS disponible,COALESCE(SUM(IF(l.fecha_vencimiento<CURDATE(),l.cantidad_disponible,0)),0) AS vencido FROM producto p LEFT JOIN lote_producto l ON l.sku_producto=p.sku AND l.activo=1 WHERE p.activo=1 GROUP BY p.sku,p.nombre,p.stock_minimo ORDER BY p.nombre")->fetch_all(MYSQLI_ASSOC);
    }
}
