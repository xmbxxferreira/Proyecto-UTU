<?php
// Las salidas se relacionan con los lotes y con la línea que las originó.
// Todas estas consultas se utilizan dentro de una transacción iniciada en la lógica.
if (!defined("ACCESO_APLICACION")) exit;
class DatosInventario
{
    public static function tieneMovimientos($conexion,$lote)
    {
        $consulta=$conexion->prepare("SELECT 1 FROM movimiento_stock WHERE id_lote_producto=? LIMIT 1");
        $consulta->bind_param("i",$lote);$consulta->execute();$hay=$consulta->get_result()->num_rows>0;$consulta->close();return $hay;
    }
    public static function unidadesVendidasSinReintegrar($conexion,$lote)
    {
        $consulta=$conexion->prepare("SELECT GREATEST(0,COALESCE(-SUM(cantidad),0)) FROM movimiento_stock WHERE id_lote_producto=? AND id_detalle IS NOT NULL");
        $consulta->bind_param("i",$lote);$consulta->execute();$cantidad=(int)$consulta->get_result()->fetch_row()[0];$consulta->close();return $cantidad;
    }
    public static function bloquearFactura($conexion,$numero)
    {
        $consulta=$conexion->prepare("SELECT num_factura FROM factura WHERE num_factura=? AND activo=1 FOR UPDATE");
        $consulta->bind_param("i",$numero);$consulta->execute();$hay=$consulta->get_result()->num_rows===1;$consulta->close();
        if (!$hay) throw new RuntimeException("La factura no está activa.");
    }

    public static function lotesVendibles($conexion,$sku)
    {
        $consulta=$conexion->prepare("SELECT l.id_lote_producto,l.cantidad_disponible FROM lote_producto l JOIN producto p ON p.sku=l.sku_producto WHERE l.sku_producto=? AND l.activo=1 AND p.activo=1 AND l.cantidad_disponible>0 AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento>=CURDATE()) ORDER BY l.fecha_vencimiento IS NULL,l.fecha_vencimiento,l.id_lote_producto FOR UPDATE");
        $consulta->bind_param("s",$sku);$consulta->execute();$lotes=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();return $lotes;
    }

    public static function moverCantidad($conexion,$lote,$cantidad)
    {
        $consulta=$conexion->prepare("UPDATE lote_producto SET cantidad_disponible=cantidad_disponible+? WHERE id_lote_producto=? AND cantidad_disponible+? BETWEEN 0 AND cantidad_recibida");
        $consulta->bind_param("iii",$cantidad,$lote,$cantidad);$consulta->execute();$cambio=$consulta->affected_rows;$consulta->close();
        if (!$cambio && $cantidad!==0) throw new RuntimeException("El stock cambió o la cantidad supera la recibida. Volvé a consultar el lote.");
    }

    public static function registrarMovimiento($conexion,$lote,$detalle,$tipo,$cantidad,$motivo,$cedula)
    {
        $consulta=$conexion->prepare("INSERT INTO movimiento_stock(id_lote_producto,id_detalle,tipo,cantidad,motivo,cedula_usuario) VALUES(?,?,?,?,?,?)");
        $consulta->bind_param("iisiss",$lote,$detalle,$tipo,$cantidad,$motivo,$cedula);$consulta->execute();$consulta->close();
    }

    public static function saldosLinea($conexion,$detalle)
    {
        $consulta=$conexion->prepare("SELECT id_lote_producto,SUM(cantidad) AS saldo FROM movimiento_stock WHERE id_detalle=? GROUP BY id_lote_producto HAVING saldo<0 ORDER BY id_lote_producto");
        $consulta->bind_param("i",$detalle);$consulta->execute();$filas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();return $filas;
    }

    public static function guardarPagoLinea($conexion,$detalle,$metodo,$cuotas)
    {
        $consulta=$conexion->prepare("UPDATE detalle_factura SET metodo_pago=?,cuotas=? WHERE id_detalle=? AND activo=1");
        $consulta->bind_param("sii",$metodo,$cuotas,$detalle);$consulta->execute();$consulta->close();
    }

    public static function comprobarDuplicado($conexion,$numero,$detalle,$sku,$servicio)
    {
        if ($sku!==null) {
            $consulta=$conexion->prepare("SELECT id_detalle FROM detalle_factura WHERE num_factura=? AND sku_producto=? AND id_detalle<>? AND activo=1");
            $consulta->bind_param("isi",$numero,$sku,$detalle);
        } else {
            // Bloquear el servicio evita facturarlo dos veces desde facturas diferentes.
            $consulta=$conexion->prepare("SELECT id_servicio FROM servicio WHERE id_servicio=? AND activo=1 FOR UPDATE");
            $consulta->bind_param("i",$servicio);$consulta->execute();$hay=$consulta->get_result()->num_rows===1;$consulta->close();
            if (!$hay) throw new RuntimeException("El servicio no está activo.");
            $consulta=$conexion->prepare("SELECT id_detalle FROM detalle_factura WHERE id_servicio=? AND id_detalle<>? AND activo=1");
            $consulta->bind_param("ii",$servicio,$detalle);
        }
        $consulta->execute();$hay=$consulta->get_result()->num_rows>0;$consulta->close();
        if ($hay) throw new RuntimeException("El producto ya está en esta factura o el servicio ya fue facturado.");
    }

    public static function lineasFactura($conexion,$numero)
    {
        $consulta=$conexion->prepare("SELECT id_detalle FROM detalle_factura WHERE num_factura=? AND activo=1 ORDER BY id_detalle FOR UPDATE");
        $consulta->bind_param("i",$numero);$consulta->execute();$lineas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();return $lineas;
    }

    public static function listarMovimientos($conexion,$desde,$hasta)
    {
        $consulta=$conexion->prepare("SELECT mo.*,l.numero_lote,p.nombre AS producto FROM movimiento_stock mo JOIN lote_producto l ON l.id_lote_producto=mo.id_lote_producto JOIN producto p ON p.sku=l.sku_producto WHERE mo.fecha>=? AND mo.fecha<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY mo.id_movimiento DESC LIMIT 200");
        $consulta->bind_param("ss",$desde,$hasta);$consulta->execute();return $consulta;
    }

    public static function listarLotes($conexion)
    {
        return $conexion->query("SELECT l.*,p.nombre FROM lote_producto l JOIN producto p ON p.sku=l.sku_producto WHERE l.activo=1 AND p.activo=1 ORDER BY p.nombre,l.numero_lote");
    }

    public static function bloquearLote($conexion,$id)
    {
        $consulta=$conexion->prepare("SELECT l.* FROM lote_producto l JOIN producto p ON p.sku=l.sku_producto WHERE l.id_lote_producto=? AND l.activo=1 AND p.activo=1 FOR UPDATE");
        $consulta->bind_param("i",$id);$consulta->execute();$lote=$consulta->get_result()->fetch_assoc();$consulta->close();return $lote;
    }

    public static function agregarEntrada($conexion,$id,$cantidad)
    {
        $consulta=$conexion->prepare("UPDATE lote_producto SET cantidad_recibida=cantidad_recibida+?,cantidad_disponible=cantidad_disponible+? WHERE id_lote_producto=? AND activo=1 AND cantidad_recibida+?<=2147483647");
        $consulta->bind_param("iiii",$cantidad,$cantidad,$id,$cantidad);$consulta->execute();$hay=$consulta->affected_rows;$consulta->close();
        if (!$hay) throw new RuntimeException("No se pudo aumentar la cantidad del lote.");
    }
}
