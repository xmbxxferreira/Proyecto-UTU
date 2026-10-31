<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de atenciones realizadas y atributos propios de cada tipo de servicio.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo servicios.
class DatosServicios
{
    // Buscar servicio.
    public static function buscarServicio($conexion, $idServicio)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT * FROM servicio WHERE servicio.activo=1 AND id_servicio = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $idServicio);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Buscar cliente de mascota.
    public static function buscarClienteDeMascota($conexion, $servicio)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT cedula_cliente FROM mascota WHERE mascota.activo=1 AND id_mascota=" . (int) $servicio["id_mascota"]);
    }

    // Buscar especializacion.
    public static function buscarEspecializacion($conexion, $tabla, $idServicio)
    {
        $consulta = $conexion->prepare("SELECT * FROM " . $tabla . " WHERE id_servicio = ?");
        $consulta->bind_param("i", $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Listar atenciones.
    public static function listarAtenciones($conexion, $idServicio)
    {
        $consulta = $conexion->prepare("SELECT atencion_realizada FROM atencion_servicio WHERE atencion_servicio.activo=1 AND id_servicio = ? ORDER BY id_atencion");
        $consulta->bind_param("i", $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Quitar datos dependientes.
    public static function quitarDatosDependientes($conexion, $tabla, $idServicio)
    {
        $consulta = $conexion->prepare("DELETE FROM " . $tabla . " WHERE id_servicio = ?");
        $consulta->bind_param("i", $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Quitar servicio.
    public static function quitarServicio($conexion, $idServicio)
    {
        $consulta = $conexion->prepare("UPDATE servicio SET activo=0,fecha_baja=NOW() WHERE id_servicio = ? AND activo=1");
        $consulta->bind_param("i", $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Buscar factura del servicio.
    public static function buscarFacturaDelServicio($conexion, $idServicio)
    {
        return $conexion->query("SELECT 1 FROM detalle_factura WHERE detalle_factura.activo=1 AND id_servicio=" . (int) $idServicio);
    }

    // Comprobar paciente.
    public static function comprobarPaciente($conexion, $datos)
    {
        $consulta = $conexion->prepare("SELECT fecha_nacimiento FROM mascota WHERE mascota.activo=1 AND id_mascota = ? AND cedula_cliente = ?");
        $consulta->bind_param("ss", $datos["id_mascota"], $datos["cedula_cliente"]);
        $consulta->execute();
        return $consulta;
    }

    // Buscar cita con servicio.
    public static function buscarCitaConServicio($conexion, $datos)
    {
        $consulta = $conexion->prepare("SELECT c.*, s.id_servicio FROM cita c LEFT JOIN servicio s ON s.id_cita=c.id_cita AND s.activo=1 WHERE c.activo=1 AND c.id_cita=?");
        $consulta->bind_param("s", $datos["id_cita"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar servicio.
    public static function agregarServicio($conexion, $idCitaGuardar, $datos)
    {
        $consulta = $conexion->prepare("INSERT INTO servicio (id_cita, id_mascota, cedula_empleado, precio, fecha_realizacion, duracion_minutos, observacion) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "iisssss",
            $idCitaGuardar,
            $datos["id_mascota"],
            $datos["cedula_empleado"],
            $datos["precio"],
            $datos["fecha_realizacion"],
            $datos["duracion_minutos"],
            $datos["observacion"]
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar servicio.
    public static function modificarServicio($conexion, $idCitaGuardar, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("UPDATE servicio SET id_cita = ?, cedula_empleado = ?, precio = ?, fecha_realizacion = ?, duracion_minutos = ?, observacion = ? WHERE id_servicio = ?");
        $consulta->bind_param(
            "ssssssi",
            $idCitaGuardar,
            $datos["cedula_empleado"],
            $datos["precio"],
            $datos["fecha_realizacion"],
            $datos["duracion_minutos"],
            $datos["observacion"],
            $idServicio
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar estado.
    public static function modificarEstado($conexion, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("UPDATE servicio SET estado_servicio=? WHERE id_servicio=?");
        $consulta->bind_param("si", $datos["estado_servicio"], $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Agregar tipo atencion.
    public static function agregarTipoAtencion($conexion, $tiposServicio, $tipo, $campoTipo, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("INSERT INTO " . $tiposServicio[$tipo] . " (" . $campoTipo . ", id_servicio) VALUES (?, ?)");
        $consulta->bind_param("si", $datos[$campoTipo], $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Modificar tipo atencion.
    public static function modificarTipoAtencion($conexion, $tiposServicio, $tipo, $campoTipo, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("UPDATE " . $tiposServicio[$tipo] . " SET " . $campoTipo . " = ? WHERE id_servicio = ?");
        $consulta->bind_param("si", $datos[$campoTipo], $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Agregar acicalamiento.
    public static function agregarAcicalamiento($conexion, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("INSERT INTO s_acicalamiento (alergias_observadas, descubrimientos, id_servicio) VALUES (?, ?, ?)");
        $consulta->bind_param("ssi", $datos["alergias_observadas"], $datos["descubrimientos"], $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Modificar acicalamiento.
    public static function modificarAcicalamiento($conexion, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("UPDATE s_acicalamiento SET alergias_observadas = ?, descubrimientos = ? WHERE id_servicio = ?");
        $consulta->bind_param("ssi", $datos["alergias_observadas"], $datos["descubrimientos"], $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Agregar guarderia.
    public static function agregarGuarderia($conexion, $ingreso, $salida, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("INSERT INTO s_guarderia (fecha_hora_ingreso, fecha_hora_salida, estado_estadia, cantidad_animales, espacios_disponibles, id_servicio) VALUES (?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "sssssi",
            $ingreso,
            $salida,
            $datos["estado_estadia"],
            $datos["cantidad_animales"],
            $datos["espacios_disponibles"],
            $idServicio
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar guarderia.
    public static function modificarGuarderia($conexion, $ingreso, $salida, $datos, $idServicio)
    {
        $consulta = $conexion->prepare("UPDATE s_guarderia SET fecha_hora_ingreso = ?, fecha_hora_salida = ?, estado_estadia = ?, cantidad_animales = ?, espacios_disponibles = ? WHERE id_servicio = ?");
        $consulta->bind_param(
            "sssssi",
            $ingreso,
            $salida,
            $datos["estado_estadia"],
            $datos["cantidad_animales"],
            $datos["espacios_disponibles"],
            $idServicio
        );
        $consulta->execute();
        return $consulta;
    }

    // Quitar atenciones anteriores.
    public static function quitarAtencionesAnteriores($conexion, $idServicio)
    {
        $consulta = $conexion->prepare("UPDATE atencion_servicio SET activo=0,fecha_baja=NOW() WHERE id_servicio = ?");
        $consulta->bind_param("i", $idServicio);
        $consulta->execute();
        return $consulta;
    }

    // Agregar atencion.
    public static function agregarAtencion($conexion, $idServicio, $atencion)
    {
        $consulta = $conexion->prepare("INSERT INTO atencion_servicio (id_servicio, atencion_realizada) VALUES (?, ?) ON DUPLICATE KEY UPDATE activo=1,fecha_baja=NULL");
        $consulta->bind_param("is", $idServicio, $atencion);
        $consulta->execute();
        return $consulta;
    }

    // Actualizar estado cita.
    public static function registrarInicioAtencion($conexion,$idCita)
    {
        // Registrar una atención En curso también indica su inicio real.
        // Una atención cargada ya finalizada no permite deducir a qué hora había empezado.
        $consulta=$conexion->prepare("UPDATE cita SET fecha_inicio_atencion=COALESCE(fecha_inicio_atencion,NOW()) WHERE id_cita=? AND activo=1 AND fecha=CURDATE() AND hora_llegada IS NOT NULL AND hora_llegada<=CURTIME() AND estado_atencion='Esperando'");
        $consulta->bind_param("i",$idCita);$consulta->execute();$consulta->close();
    }

    // El estado del servicio determina si la cita continúa o terminó su atención.
    public static function actualizarEstadoCita($conexion, $idCitaGuardar)
    {
        $consulta = $conexion->prepare("UPDATE cita SET estado_atencion=IF((SELECT estado_servicio FROM servicio WHERE activo=1 AND id_cita=cita.id_cita)='Finalizado','Finalizado','En atención'), estatus = IF((SELECT estado_servicio FROM servicio WHERE activo=1 AND id_cita = cita.id_cita) = 'Finalizado', 'Atendida', 'Pendiente') WHERE id_cita = ?");
        $consulta->bind_param("i", $idCitaGuardar);
        $consulta->execute();
        return $consulta;
    }

    // Listar servicios.
    public static function listarServicios($conexion)
    {
        return $conexion->query("SELECT s.*, m.nombre AS mascota, CONCAT(cl.nombre, ' ', cl.apellido) AS cliente, m.cedula_cliente, CONCAT(u.nombre, ' ', u.apellido) AS veterinario,
            CASE WHEN co.id_servicio IS NOT NULL THEN 'Consulta' WHEN gu.id_servicio IS NOT NULL THEN 'Guardería' WHEN ac.id_servicio IS NOT NULL THEN 'Acicalamiento' WHEN ci.id_servicio IS NOT NULL THEN 'Cirugía' ELSE 'Sin tipo' END AS tipo
            FROM servicio AS s INNER JOIN mascota AS m ON m.id_mascota = s.id_mascota INNER JOIN usuario cl ON cl.cedula=m.cedula_cliente INNER JOIN usuario AS u ON u.cedula = s.cedula_empleado
            LEFT JOIN s_consulta AS co ON co.id_servicio = s.id_servicio LEFT JOIN s_guarderia AS gu ON gu.id_servicio = s.id_servicio LEFT JOIN s_acicalamiento AS ac ON ac.id_servicio = s.id_servicio LEFT JOIN s_cirugia AS ci ON ci.id_servicio = s.id_servicio  WHERE s.activo=1 ORDER BY s.fecha_realizacion DESC");
    }

    // Buscar cita origen.
    public static function buscarCitaOrigen($conexion, $datos)
    {
        $consulta = $conexion->prepare("SELECT * FROM cita WHERE cita.activo=1 AND id_cita=?");
        $consulta->bind_param("i", $datos["id_cita"]);
        $consulta->execute();
        return $consulta;
    }

    // Listar clientes.
    public static function listarClientes($conexion)
    {
        return $conexion->query("SELECT c.cedula_cliente, u.nombre, u.apellido FROM cliente c JOIN usuario u ON u.cedula=c.cedula_cliente  WHERE c.activo=1 ORDER BY u.apellido,u.nombre");
    }

    // Listar mascotas cliente.
    public static function listarMascotasCliente($conexion, $datos)
    {
        $consulta = $conexion->prepare("SELECT id_mascota, nombre FROM mascota WHERE mascota.activo=1 AND cedula_cliente=? ORDER BY nombre, id_mascota");
        $consulta->bind_param("s", $datos["cedula_cliente"]);
        $consulta->execute();
        return $consulta;
    }

    // Listar citas pendientes.
    public static function listarCitasPendientes($conexion, $datos, $hoyServicio)
    {
        $consulta = $conexion->prepare("SELECT c.id_cita, c.id_mascota, CONCAT(m.nombre, ' · ', TIME_FORMAT(c.hora,'%H:%i'), ' · ', c.motivo) AS etiqueta
            FROM cita c JOIN mascota m ON m.id_mascota=c.id_mascota
            LEFT JOIN servicio s ON s.id_cita=c.id_cita AND s.activo=1
            WHERE c.activo=1 AND c.cedula_cliente=? AND c.tipo_servicio=? AND c.fecha=? AND c.estatus='Pendiente' AND s.id_servicio IS NULL ORDER BY c.hora");
        $consulta->bind_param("sss", $datos["cedula_cliente"], $datos["tipo_servicio"], $hoyServicio);
        $consulta->execute();
        return $consulta;
    }

    // Listar responsables.
    public static function listarResponsables($conexion, $datos)
    {
        // El selector y la validación de la lógica utilizan los mismos roles por especialidad.
        $permisos=["consulta"=>"veterinario","cirugia"=>"veterinario","guarderia"=>"tecnico","acicalamiento"=>"peluquero"];
        $permiso=$permisos[$datos["tipo_servicio"]] ?? "";
        $consulta=$conexion->prepare("SELECT e.cedula_empleado,CONCAT(u.nombre,' ',u.apellido) AS nombre FROM empleado e JOIN usuario u ON u.cedula=e.cedula_empleado WHERE e.activo=1 AND u.activo=1 AND e.permiso=? ORDER BY u.nombre");
        $consulta->bind_param("s",$permiso);$consulta->execute();return $consulta->get_result();
    }
}
