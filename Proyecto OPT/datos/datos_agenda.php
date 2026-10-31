<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de consulta de horarios y reservas de cada cliente.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo agenda.
class DatosAgenda
{
    // Buscar permiso.
    public static function buscarPermiso($conexion, $cedula)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT permiso FROM empleado WHERE empleado.activo=1 AND cedula_empleado=?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $cedula);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Listar servicios activos.
    public static function listarServiciosActivos($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT * FROM tipo_servicio WHERE activo = 1 ORDER BY id_tipo_servicio");
    }

    // Comprobar mascota propia.
    public static function comprobarMascotaPropia($conexion, $idMascota, $clienteReserva)
    {
        $consulta = $conexion->prepare("SELECT 1 FROM mascota WHERE mascota.activo=1 AND id_mascota = ? AND cedula_cliente = ?");
        $consulta->bind_param("ss", $idMascota, $clienteReserva);
        $consulta->execute();
        return $consulta;
    }

    // Contar citas activas.
    public static function contarCitasActivas($conexion, $clienteReserva)
    {
        $consulta = $conexion->prepare("SELECT COUNT(*) FROM cita WHERE cita.activo=1 AND cedula_cliente = ? AND estatus IN ('Pendiente', 'Confirmada') AND TIMESTAMP(fecha, hora) >= NOW()");
        $consulta->bind_param("s", $clienteReserva);
        $consulta->execute();
        return $consulta;
    }

    // Bloquear agenda.
    public static function bloquearAgenda($conexion)
    {
        return $conexion->query("SELECT GET_LOCK('agenda_sienra', 5)");
    }

    // Buscar superposicion mascota.
    public static function buscarSuperposicionMascota($conexion, $idMascota, $fecha, $finReserva, $inicioReserva)
    {
        $consulta = $conexion->prepare("SELECT 1 FROM cita WHERE cita.activo=1 AND id_mascota=? AND fecha=? AND estatus<>'Cancelada' AND TIME_TO_SEC(hora)<? AND TIME_TO_SEC(hora)+(duracion_minutos+" . AGENDA_MARGEN . ")*60>?");
        $consulta->bind_param("ssss", $idMascota, $fecha, $finReserva, $inicioReserva);
        $consulta->execute();
        return $consulta;
    }

    // Agregar reserva.
    public static function agregarReserva(
        $conexion,
        $clienteReserva,
        $idMascota,
        $fecha,
        $hora,
        $motivo,
        $nombre,
        $idTipoServicio,
        $duracionMinutos
    )
    {
        $consulta = $conexion->prepare("INSERT INTO cita (cedula_cliente, id_mascota, fecha, hora, estatus, motivo, tipo_servicio, id_tipo_servicio, duracion_minutos, origen) VALUES (?, ?, ?, ?, 'Pendiente', ?, ?, ?, ?, 'Agenda')");
        $consulta->bind_param(
            "ssssssss",
            $clienteReserva,
            $idMascota,
            $fecha,
            $hora,
            $motivo,
            $nombre,
            $idTipoServicio,
            $duracionMinutos
        );
        $consulta->execute();
        return $consulta;
    }

    // Liberar agenda.
    public static function liberarAgenda($conexion)
    {
        return $conexion->query("SELECT RELEASE_LOCK('agenda_sienra')");
    }

    // Cancelar reserva propia.
    public static function cancelarReservaPropia($conexion, $horas, $idCita, $cedula)
    {
        $consulta = $conexion->prepare("UPDATE cita SET estatus = 'Cancelada' WHERE id_cita = ? AND cedula_cliente = ? AND estatus IN ('Pendiente', 'Confirmada') AND TIMESTAMP(fecha, hora) >= DATE_ADD(NOW(), INTERVAL $horas HOUR)");
        $consulta->bind_param("ss", $idCita, $cedula);
        $consulta->execute();
        return $consulta;
    }

    // Agregar mascota.
    public static function agregarMascota($conexion, $cedula, $nombre, $raza, $color, $peso, $tipo, $sexo, $fechaNacimiento)
    {
        $consulta = $conexion->prepare("INSERT INTO mascota (cedula_cliente, nombre, raza, color, peso, tipo, sexo, fecha_nacimiento) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param("ssssssss", $cedula, $nombre, $raza, $color, $peso, $tipo, $sexo, $fechaNacimiento);
        $consulta->execute();
        return $consulta;
    }

    // Agregar historia.
    public static function agregarHistoria($conexion, $nueva)
    {
        $consulta = $conexion->prepare("INSERT INTO historia_clinica (id_mascota) VALUES (?)");
        $consulta->bind_param("s", $nueva);
        $consulta->execute();
        return $consulta;
    }

    // Buscar estado servicio.
    public static function buscarEstadoServicio($conexion, $idCita)
    {
        $consulta = $conexion->prepare("SELECT estado_servicio FROM servicio WHERE servicio.activo=1 AND id_cita=?");
        $consulta->bind_param("s", $idCita);
        $consulta->execute();
        return $consulta;
    }

    // Modificar estado cita.
    public static function modificarEstadoCita($conexion, $nuevo, $idCita)
    {
        $consulta = $conexion->prepare("UPDATE cita SET estatus = ? WHERE id_cita = ? AND activo=1");
        $consulta->bind_param("ss", $nuevo, $idCita);
        $consulta->execute();
        return $consulta;
    }

    // Listar mascotas propias.
    public static function listarMascotasPropias($conexion, $clienteElegido)
    {
        $consulta = $conexion->prepare("SELECT id_mascota, nombre, tipo FROM mascota WHERE mascota.activo=1 AND cedula_cliente = ? ORDER BY nombre");
        $consulta->bind_param("s", $clienteElegido);
        $consulta->execute();
        return $consulta;
    }

    // Listar citas propias.
    public static function listarCitasPropias($conexion, $cedula, $idMascota = 0)
    {
        // La cédula de sesión siempre limita el listado al propietario.
        // El valor cero permite consultar todas sus mascotas sin cambiar esa protección.
        $consulta = $conexion->prepare("SELECT c.id_cita, c.id_mascota, c.fecha, c.hora, c.estatus, c.duracion_minutos, c.motivo, m.nombre AS mascota,
                    (TIMESTAMP(c.fecha, c.hora) >= DATE_ADD(NOW(), INTERVAL " . (int) AGENDA_CANCELAR_HORAS . " HOUR)) AS se_puede_cancelar
                FROM cita AS c INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota
                WHERE c.activo=1 AND m.activo=1 AND c.cedula_cliente = ? AND (?=0 OR c.id_mascota=?) ORDER BY c.fecha DESC, c.hora DESC LIMIT 50");
        // El filtro se aplica antes del límite, para encontrar también visitas anteriores.
        $consulta->bind_param("sii", $cedula, $idMascota, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Buscar datos cliente.
    public static function buscarDatosCliente($conexion, $clienteElegido)
    {
        $consulta = $conexion->prepare("SELECT u.cedula, u.nombre, u.apellido, u.correo FROM usuario u JOIN cliente c ON c.cedula_cliente=u.cedula WHERE u.activo=1 AND u.cedula=?");
        $consulta->bind_param("s", $clienteElegido);
        $consulta->execute();
        return $consulta;
    }
}
