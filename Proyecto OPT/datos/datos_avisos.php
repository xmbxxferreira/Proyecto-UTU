<?php
// Cada aviso tiene un destinatario y una clave de evento para evitar duplicados.
if (!defined("ACCESO_APLICACION")) exit;
class DatosAvisos
{
    public static function crear($conexion,$cedula,$evento,$titulo,$contenido,$enlace)
    {
        $consulta=$conexion->prepare("INSERT IGNORE INTO notificacion(cedula_destino,evento,titulo,contenido,enlace) VALUES(?,?,?,?,?)");
        $consulta->bind_param("sssss",$cedula,$evento,$titulo,$contenido,$enlace);
        $consulta->execute();$consulta->close();
    }

    public static function listar($conexion,$cedula,$soloAgenda=false)
    {
        $filtro=$soloAgenda ? " AND (evento LIKE 'cita-%' OR evento LIKE 'recordatorio-%' OR evento LIKE 'llegada-%')" : "";
        $consulta=$conexion->prepare("SELECT * FROM notificacion WHERE cedula_destino=?".$filtro." ORDER BY leida,fecha DESC,id_notificacion DESC LIMIT 100");
        $consulta->bind_param("s",$cedula);$consulta->execute();return $consulta;
    }

    public static function marcarLeido($conexion,$cedula,$id)
    {
        $consulta=$conexion->prepare("UPDATE notificacion SET leida=1 WHERE id_notificacion=? AND cedula_destino=?");
        $consulta->bind_param("is",$id,$cedula);$consulta->execute();$consulta->close();
    }

    public static function contar($conexion,$cedula,$soloAgenda=false)
    {
        $filtro=$soloAgenda ? " AND (evento LIKE 'cita-%' OR evento LIKE 'recordatorio-%' OR evento LIKE 'llegada-%')" : "";
        $consulta=$conexion->prepare("SELECT COUNT(*) FROM notificacion WHERE cedula_destino=? AND leida=0".$filtro);
        $consulta->bind_param("s",$cedula);$consulta->execute();$cantidad=(int)$consulta->get_result()->fetch_row()[0];$consulta->close();return $cantidad;
    }

    public static function buscarCita($conexion,$id)
    {
        $consulta=$conexion->prepare("SELECT c.*,m.nombre AS mascota FROM cita c JOIN mascota m ON m.id_mascota=c.id_mascota WHERE c.id_cita=?");
        $consulta->bind_param("i",$id);$consulta->execute();$cita=$consulta->get_result()->fetch_assoc();$consulta->close();return $cita;
    }

    public static function listarPersonal($conexion,$roles)
    {
        // Los cargos se seleccionan desde una lista definida en la lógica, nunca desde el visitante.
        $todos=$conexion->query("SELECT e.cedula_empleado,e.permiso FROM empleado e JOIN usuario u ON u.cedula=e.cedula_empleado WHERE e.activo=1 AND u.activo=1")->fetch_all(MYSQLI_ASSOC);
        return array_values(array_filter($todos,fn($fila)=>in_array($fila["permiso"],$roles,true)));
    }

    public static function citasPorRecordar($conexion,$horas)
    {
        $consulta=$conexion->prepare("SELECT c.*,m.nombre AS mascota FROM cita c JOIN mascota m ON m.id_mascota=c.id_mascota JOIN usuario u ON u.cedula=c.cedula_cliente JOIN cliente cl ON cl.cedula_cliente=u.cedula WHERE c.activo=1 AND u.activo=1 AND cl.activo=1 AND m.activo=1 AND c.estatus='Pendiente' AND TIMESTAMP(c.fecha,c.hora)>NOW() AND TIMESTAMP(c.fecha,c.hora)<=DATE_ADD(NOW(),INTERVAL ? HOUR)");
        $consulta->bind_param("i",$horas);$consulta->execute();return $consulta;
    }

    public static function lotesPorVencer($conexion,$dias)
    {
        $consulta=$conexion->prepare("SELECT l.id_lote_vacuna,l.numero_lote,l.fecha_vencimiento,v.nombre_vacuna FROM lote_vacuna l JOIN vacuna v ON v.id_vacuna=l.id_vacuna WHERE l.activo=1 AND v.activo=1 AND l.fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL ? DAY) ORDER BY l.fecha_vencimiento");
        $consulta->bind_param("i",$dias);$consulta->execute();return $consulta;
    }

    public static function productosBajos($conexion)
    {
        return $conexion->query("SELECT p.sku,p.nombre,p.stock_minimo,COALESCE(SUM(l.cantidad_disponible),0) AS stock FROM producto p LEFT JOIN lote_producto l ON l.sku_producto=p.sku AND l.activo=1 AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento>=CURDATE()) WHERE p.activo=1 GROUP BY p.sku,p.nombre,p.stock_minimo HAVING stock<=p.stock_minimo ORDER BY p.nombre");
    }
}
