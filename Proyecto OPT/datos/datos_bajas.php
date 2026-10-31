<?php
// Los registros dados de baja permanecen en sus tablas con sus claves y relaciones.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
class DatosBajas
{
    public static function entidades()
    {
        return [
            "usuario"=>["Usuarios","cedula","CONCAT(nombre,' ',apellido)"],
            "cliente"=>["Clientes","cedula_cliente","cedula_cliente"],
            "empleado"=>["Empleados","cedula_empleado","cargo"],
            "login"=>["Accesos","cedula_usuario","nombre_usuario"],
            "mascota"=>["Mascotas","id_mascota","nombre"],
            "historia_clinica"=>["Historias clínicas","id_mascota","id_mascota"],
            "cita"=>["Citas","id_cita","motivo"],
            "servicio"=>["Servicios","id_servicio","id_servicio"],
            "vacunacion"=>["Vacunaciones","id_vacunacion","id_mascota"],
            "vacuna"=>["Vacunas","id_vacuna","nombre_vacuna"],
            "lote_vacuna"=>["Lotes de vacunas","id_lote_vacuna","numero_lote"],
            "proveedor"=>["Proveedores","id_proveedor","nombre"],
            "producto"=>["Productos","sku","nombre"],
            "lote_producto"=>["Lotes de productos","id_lote_producto","numero_lote"],
            "factura"=>["Facturas","num_factura","num_factura"],
            "detalle_factura"=>["Detalles de facturas","id_detalle","detalle"],
            "mascota_alergia"=>["Alergias","id_alergia","alergia"],
            "mascota_condicion"=>["Condiciones","id_condicion","condicion"],
            "antecedente_cirugia"=>["Antecedentes quirúrgicos","id_antecedente","tipo_cirugia"],
        ];
    }

    public static function listar($conexion,$tabla)
    {
        $datos=self::entidades()[$tabla] ?? null;
        if (!$datos) throw new RuntimeException("Entidad no válida.");
        return $conexion->query("SELECT CAST(`".$datos[1]."` AS CHAR) AS id,".$datos[2]." AS nombre,fecha_baja FROM `".$tabla."` WHERE activo=0 ORDER BY fecha_baja DESC LIMIT 200");
    }

    public static function reactivar($conexion,$tabla,$id)
    {
        $datos=self::entidades()[$tabla] ?? null;
        if (!$datos) throw new RuntimeException("Entidad no válida.");
        // Un usuario y su acceso se reactivan por separado para evitar habilitar una cuenta por error.
        if ($tabla==="factura" || $tabla==="detalle_factura") throw new RuntimeException("Una factura anulada conserva su historial. Para una nueva venta registrá otra factura; no se reactiva sin revisar su stock.");
        $relaciones=[
            "cliente"=>[["usuario","cedula","cedula_cliente"]], "empleado"=>[["usuario","cedula","cedula_empleado"]],
            "login"=>[["usuario","cedula","cedula_usuario"]], "mascota"=>[["cliente","cedula_cliente","cedula_cliente"]],
            "historia_clinica"=>[["mascota","id_mascota","id_mascota"]],
            "cita"=>[["mascota","id_mascota","id_mascota"],["cliente","cedula_cliente","cedula_cliente"]],
            "servicio"=>[["mascota","id_mascota","id_mascota"],["empleado","cedula_empleado","cedula_empleado"]],
            "vacunacion"=>[["mascota","id_mascota","id_mascota"],["lote_vacuna","id_lote_vacuna","id_lote_vacuna"]],
            "lote_producto"=>[["producto","sku","sku_producto"],["proveedor","id_proveedor","id_proveedor"]],
            "lote_vacuna"=>[["vacuna","id_vacuna","id_vacuna"],["proveedor","id_proveedor","id_proveedor"]],
            "mascota_alergia"=>[["mascota","id_mascota","id_mascota"]], "mascota_condicion"=>[["mascota","id_mascota","id_mascota"]],
            "antecedente_cirugia"=>[["mascota","id_mascota","id_mascota"]],
        ];
        foreach ($relaciones[$tabla] ?? [] as $relacion) {
            $consulta=$conexion->prepare("SELECT 1 FROM `".$tabla."` h JOIN `".$relacion[0]."` p ON p.`".$relacion[1]."`=h.`".$relacion[2]."` WHERE h.`".$datos[1]."`=? AND p.activo=0");
            $consulta->bind_param("s",$id);$consulta->execute();$inactivo=$consulta->get_result()->num_rows>0;$consulta->close();
            if ($inactivo) throw new RuntimeException("Reactivá primero el registro relacionado: ".$relacion[0].".");
        }
        if ($tabla==="cita") {
            // Se comprueban otra vez el sector y la mascota antes de ocupar el horario.
            $consulta=$conexion->prepare("SELECT 1 FROM cita b JOIN cita c ON c.fecha=b.fecha AND c.id_cita<>b.id_cita LEFT JOIN tipo_servicio tb ON tb.id_tipo_servicio=b.id_tipo_servicio LEFT JOIN tipo_servicio tc ON tc.id_tipo_servicio=c.id_tipo_servicio WHERE b.id_cita=? AND b.estatus<>'Cancelada' AND c.activo=1 AND c.estatus<>'Cancelada' AND (c.id_mascota=b.id_mascota OR COALESCE(tc.recurso,IF(c.tipo_servicio='acicalamiento','peluqueria','veterinario'))=COALESCE(tb.recurso,IF(b.tipo_servicio='acicalamiento','peluqueria','veterinario'))) AND TIME_TO_SEC(c.hora)<TIME_TO_SEC(b.hora)+(b.duracion_minutos+10)*60 AND TIME_TO_SEC(b.hora)<TIME_TO_SEC(c.hora)+(c.duracion_minutos+10)*60 LIMIT 1");
            $consulta->bind_param("s",$id);$consulta->execute();$ocupado=$consulta->get_result()->num_rows>0;$consulta->close();
            if ($ocupado) throw new RuntimeException("El horario o la mascota ya tiene otra cita. Revisá la reserva antes de reactivarla.");
        }
        if ($tabla==="servicio") {
            $consulta=$conexion->prepare("SELECT 1 FROM servicio b JOIN servicio s ON s.id_cita=b.id_cita AND s.id_servicio<>b.id_servicio AND s.activo=1 WHERE b.id_servicio=? LIMIT 1");
            $consulta->bind_param("s",$id);$consulta->execute();$ocupado=$consulta->get_result()->num_rows>0;$consulta->close();
            if ($ocupado) throw new RuntimeException("La cita ya tiene otro servicio activo.");
        }
        $consulta=$conexion->prepare("UPDATE `".$tabla."` SET activo=1,fecha_baja=NULL WHERE `".$datos[1]."`=? AND activo=0");
        $consulta->bind_param("s",$id);$consulta->execute();$cambio=$consulta->affected_rows;$consulta->close();
        if (!$cambio) throw new RuntimeException("El registro no está dado de baja.");
    }
}
