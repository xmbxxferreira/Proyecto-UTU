<?php
// La llegada se guarda una sola vez y se conserva separada de la hora de reserva.
if (!defined("ACCESO_APLICACION")) exit;
class DatosLlegadas
{
    public static function profesionales($conexion)
    {
        // Se usa el rol asignado. Soporte técnico no es un técnico de guardería.
        return $conexion->query("SELECT e.cedula_empleado,e.cargo,e.permiso,CONCAT(u.nombre,' ',u.apellido) AS nombre FROM empleado e JOIN usuario u ON u.cedula=e.cedula_empleado WHERE e.activo=1 AND u.activo=1 AND e.permiso IN('veterinario','tecnico','peluquero') ORDER BY u.nombre");
    }

    public static function citasHoy($conexion)
    {
        // El tiempo se calcula en el servidor. Una medición anterior desconocida queda vacía.
        // Una cita pendiente de llegada todavía no cuenta como un paciente esperando.
        return $conexion->query("SELECT c.*,m.nombre AS mascota,CONCAT(u.nombre,' ',u.apellido) AS cliente,CONCAT(p.nombre,' ',p.apellido) AS profesional,s.id_servicio,s.estado_servicio,
            CASE WHEN c.hora_llegada IS NULL OR TIMESTAMP(c.fecha,c.hora_llegada)>NOW() THEN NULL
                WHEN c.fecha_inicio_atencion IS NOT NULL THEN GREATEST(0,TIMESTAMPDIFF(SECOND,TIMESTAMP(c.fecha,c.hora_llegada),c.fecha_inicio_atencion))
                WHEN c.estado_atencion='Esperando' THEN GREATEST(0,TIMESTAMPDIFF(SECOND,TIMESTAMP(c.fecha,c.hora_llegada),NOW()))
                ELSE NULL END AS espera_segundos
            FROM cita c JOIN mascota m ON m.id_mascota=c.id_mascota JOIN usuario u ON u.cedula=c.cedula_cliente LEFT JOIN usuario p ON p.cedula=c.cedula_profesional LEFT JOIN servicio s ON s.id_cita=c.id_cita AND s.activo=1 WHERE c.activo=1 AND c.fecha=CURDATE() AND c.estatus<>'Cancelada' ORDER BY c.hora_llegada IS NULL,c.hora_llegada,c.id_cita");
    }

    public static function buscarCita($conexion,$id)
    {
        $consulta=$conexion->prepare("SELECT * FROM cita WHERE id_cita=? AND activo=1 AND fecha=CURDATE() FOR UPDATE");
        $consulta->bind_param("i",$id);$consulta->execute();$fila=$consulta->get_result()->fetch_assoc();$consulta->close();return $fila;
    }

    public static function registrarLlegada($conexion,$id,$profesional)
    {
        $consulta=$conexion->prepare("UPDATE cita SET hora_llegada=CURTIME(),cedula_profesional=?,estado_atencion='Esperando' WHERE id_cita=? AND activo=1 AND fecha=CURDATE() AND estatus='Pendiente' AND hora_llegada IS NULL");
        $consulta->bind_param("si",$profesional,$id);$consulta->execute();$cambio=$consulta->affected_rows;$consulta->close();
        if (!$cambio) throw new RuntimeException("La cita no está pendiente de llegada o ya fue registrada.");
    }

    public static function crearSinTurno($conexion,$mascota,$tipo,$profesional,$motivo)
    {
        $consulta=$conexion->prepare("SELECT m.cedula_cliente FROM mascota m JOIN cliente cl ON cl.cedula_cliente=m.cedula_cliente JOIN usuario u ON u.cedula=cl.cedula_cliente WHERE m.id_mascota=? AND m.activo=1 AND cl.activo=1 AND u.activo=1");
        $consulta->bind_param("i",$mascota);$consulta->execute();$cliente=$consulta->get_result()->fetch_row()[0] ?? null;$consulta->close();
        if (!$cliente) throw new RuntimeException("Seleccioná una mascota de un cliente activo.");
        $consulta=$conexion->prepare("INSERT INTO cita(cedula_cliente,id_mascota,fecha,hora,estatus,motivo,tipo_servicio,hora_llegada,origen,cedula_profesional,estado_atencion) VALUES(?,?,CURDATE(),CURTIME(),'Pendiente',?,?,CURTIME(),'Sin turno',?,'Esperando')");
        $consulta->bind_param("sisss",$cliente,$mascota,$motivo,$tipo,$profesional);$consulta->execute();$id=$conexion->insert_id;$consulta->close();return $id;
    }

    public static function cambiarEstado($conexion,$id,$estado)
    {
        // Se guarda una sola vez el inicio. Repetir el envío no cambia una medición ya tomada.
        $consulta=$conexion->prepare("UPDATE cita SET estado_atencion=?,fecha_inicio_atencion=COALESCE(fecha_inicio_atencion,NOW()) WHERE id_cita=? AND activo=1 AND fecha=CURDATE() AND hora_llegada IS NOT NULL AND hora_llegada<=CURTIME() AND estatus='Pendiente' AND estado_atencion='Esperando'");
        $consulta->bind_param("si",$estado,$id);$consulta->execute();$cambio=$consulta->affected_rows;$consulta->close();return $cambio;
    }

    public static function mascotas($conexion)
    {
        return $conexion->query("SELECT m.id_mascota,m.nombre,CONCAT(u.nombre,' ',u.apellido) AS cliente FROM mascota m JOIN usuario u ON u.cedula=m.cedula_cliente JOIN cliente c ON c.cedula_cliente=u.cedula WHERE m.activo=1 AND u.activo=1 AND c.activo=1 ORDER BY u.apellido,m.nombre");
    }
}
