<?php
// Cada consulta relaciona la mascota o la factura con el cliente de la sesión.
if (!defined("ACCESO_APLICACION")) exit;
class DatosMiClinica
{
    public static function mascotas($conexion,$cedula)
    {
        $consulta=$conexion->prepare("SELECT * FROM mascota WHERE cedula_cliente=? AND activo=1 ORDER BY nombre");
        $consulta->bind_param("s",$cedula);$consulta->execute();return $consulta;
    }

    public static function vacunas($conexion,$cedula,$id)
    {
        $consulta=$conexion->prepare("SELECT a.fecha_administracion,a.hora_administracion,a.sitio_corporal,v.nombre_vacuna,l.numero_lote,CONCAT(u.nombre,' ',u.apellido) AS profesional FROM vacunacion a JOIN mascota m ON m.id_mascota=a.id_mascota JOIN lote_vacuna l ON l.id_lote_vacuna=a.id_lote_vacuna JOIN vacuna v ON v.id_vacuna=l.id_vacuna JOIN usuario u ON u.cedula=a.cedula_empleado WHERE m.cedula_cliente=? AND m.id_mascota=? AND m.activo=1 AND a.activo=1 ORDER BY a.fecha_administracion DESC");
        $consulta->bind_param("si",$cedula,$id);$consulta->execute();return $consulta;
    }

    public static function servicios($conexion,$cedula,$id)
    {
        $consulta=$conexion->prepare("SELECT s.id_servicio,s.fecha_realizacion,s.observacion,s.estado_servicio,CONCAT(u.nombre,' ',u.apellido) AS profesional,CASE WHEN co.id_servicio IS NOT NULL THEN 'Consulta' WHEN ci.id_servicio IS NOT NULL THEN 'Cirugía' WHEN ac.id_servicio IS NOT NULL THEN 'Acicalamiento' ELSE 'Guardería' END AS tipo FROM servicio s JOIN mascota m ON m.id_mascota=s.id_mascota JOIN usuario u ON u.cedula=s.cedula_empleado LEFT JOIN s_consulta co ON co.id_servicio=s.id_servicio LEFT JOIN s_cirugia ci ON ci.id_servicio=s.id_servicio LEFT JOIN s_acicalamiento ac ON ac.id_servicio=s.id_servicio WHERE m.cedula_cliente=? AND m.id_mascota=? AND m.activo=1 AND s.activo=1 ORDER BY s.fecha_realizacion DESC,s.id_servicio DESC");
        $consulta->bind_param("si",$cedula,$id);$consulta->execute();return $consulta;
    }

    public static function atenciones($conexion,$cedula,$idServicio)
    {
        $consulta=$conexion->prepare("SELECT a.atencion_realizada FROM atencion_servicio a JOIN servicio s ON s.id_servicio=a.id_servicio JOIN mascota m ON m.id_mascota=s.id_mascota WHERE a.id_servicio=? AND m.cedula_cliente=? AND a.activo=1 AND s.activo=1 ORDER BY a.id_atencion");
        $consulta->bind_param("is",$idServicio,$cedula);$consulta->execute();return $consulta;
    }

    public static function facturas($conexion,$cedula)
    {
        $consulta=$conexion->prepare("SELECT f.*,COALESCE((SELECT SUM(d.total_linea) FROM detalle_factura d WHERE d.num_factura=f.num_factura AND d.activo=1),0) AS total FROM factura f WHERE f.cedula_cliente=? AND f.activo=1 ORDER BY f.num_factura DESC LIMIT 100");
        $consulta->bind_param("s",$cedula);$consulta->execute();return $consulta;
    }

    public static function detallesFactura($conexion,$cedula,$idFactura)
    {
        $consulta=$conexion->prepare("SELECT d.detalle,d.cantidad,d.precio_unitario,d.iva,d.total_linea FROM detalle_factura d JOIN factura f ON f.num_factura=d.num_factura WHERE f.cedula_cliente=? AND f.num_factura=? AND f.activo=1 AND d.activo=1 ORDER BY d.id_detalle");
        $consulta->bind_param("si",$cedula,$idFactura);$consulta->execute();return $consulta;
    }
}
