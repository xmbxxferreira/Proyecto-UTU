<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de citas, propietarios de las mascotas y disponibilidad de los sectores.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo citas.
class DatosCitas
{
    // Buscar mascota origen.
    public static function buscarMascotaOrigen($conexion, $idMascotaOrigen)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT id_mascota, cedula_cliente FROM mascota WHERE mascota.activo=1 AND id_mascota = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $idMascotaOrigen);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Buscar cita.
    public static function buscarCita($conexion, $idSeleccionado)
    {
        $consulta = $conexion->prepare("SELECT * FROM cita WHERE cita.activo=1 AND id_cita = ?");
        $consulta->bind_param("i", $idSeleccionado);
        $consulta->execute();
        return $consulta;
    }

    // Buscar servicio de cita.
    public static function buscarServicioDeCita($conexion, $idSeleccionado)
    {
        $consulta = $conexion->prepare("SELECT id_servicio, estado_servicio FROM servicio WHERE servicio.activo=1 AND id_cita = ?");
        $consulta->bind_param("i", $idSeleccionado);
        $consulta->execute();
        return $consulta;
    }

    // Comprobar mascota de cliente.
    public static function comprobarMascotaDeCliente($conexion, $idMascota, $cedulaCliente)
    {
        $consulta = $conexion->prepare("SELECT id_mascota FROM mascota WHERE mascota.activo=1 AND id_mascota = ? AND cedula_cliente = ?");
        $consulta->bind_param("is", $idMascota, $cedulaCliente);
        $consulta->execute();
        return $consulta;
    }

    // Buscar cambio de paciente.
    public static function buscarCambioDePaciente($conexion, $idSeleccionado, $idMascota, $cedulaCliente)
    {
        $consulta = $conexion->prepare("SELECT s.id_servicio FROM servicio AS s INNER JOIN cita AS c ON c.id_cita = s.id_cita WHERE s.activo=1 AND c.id_cita = ? AND (c.id_mascota <> ? OR c.cedula_cliente <> ?)");
        $consulta->bind_param("iis", $idSeleccionado, $idMascota, $cedulaCliente);
        $consulta->execute();
        return $consulta;
    }

    // Bloquear agenda.
    public static function bloquearAgenda($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT GET_LOCK('agenda_sienra',5)");
    }

    // Buscar superposicion mascota.
    public static function buscarSuperposicionMascota(
        $conexion,
        $idMascota,
        $fecha,
        $idSeleccionado,
        $hastaMascota,
        $desdeMascota
    )
    {
        $consulta = $conexion->prepare("SELECT 1 FROM cita WHERE cita.activo=1 AND id_mascota=? AND fecha=? AND id_cita<>? AND estatus<>'Cancelada' AND origen<>'Sin turno' AND TIME_TO_SEC(hora)<? AND TIME_TO_SEC(hora)+(duracion_minutos+".AGENDA_MARGEN.")*60>?");
        $consulta->bind_param("isiii", $idMascota, $fecha, $idSeleccionado, $hastaMascota, $desdeMascota);
        $consulta->execute();
        return $consulta;
    }

    // Agregar cita.
    public static function agregarCita(
        $conexion,
        $cedulaCliente,
        $idMascota,
        $fecha,
        $hora,
        $estatus,
        $motivo,
        $tipoServicio,
        $duracionCita,
        $tipoCatalogo
    )
    {
        $consulta = $conexion->prepare("INSERT INTO cita (cedula_cliente,id_mascota,fecha,hora,estatus,motivo,tipo_servicio,duracion_minutos,id_tipo_servicio) VALUES (?,?,?,?,?,?,?,?,?)");
        $consulta->bind_param(
            "sisssssii",
            $cedulaCliente,
            $idMascota,
            $fecha,
            $hora,
            $estatus,
            $motivo,
            $tipoServicio,
            $duracionCita,
            $tipoCatalogo
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar cita.
    public static function modificarCita(
        $conexion,
        $cedulaCliente,
        $idMascota,
        $fecha,
        $hora,
        $estatus,
        $motivo,
        $tipoServicio,
        $duracionCita,
        $tipoCatalogo,
        $idSeleccionado
    )
    {
        $consulta = $conexion->prepare("UPDATE cita SET cedula_cliente=?,id_mascota=?,fecha=?,hora=?,estatus=?,motivo=?,tipo_servicio=?,duracion_minutos=?,id_tipo_servicio=? WHERE id_cita=?");
        $consulta->bind_param(
            "sisssssiii",
            $cedulaCliente,
            $idMascota,
            $fecha,
            $hora,
            $estatus,
            $motivo,
            $tipoServicio,
            $duracionCita,
            $tipoCatalogo,
            $idSeleccionado
        );
        $consulta->execute();
        return $consulta;
    }

    // Liberar agenda guardada.
    public static function liberarAgendaGuardada($conexion)
    {
        return $conexion->query("SELECT RELEASE_LOCK('agenda_sienra')");
    }

    // Liberar agenda.
    public static function liberarAgenda($conexion)
    {
        return $conexion->query("SELECT RELEASE_LOCK('agenda_sienra')");
    }

    // Listar citas.
    public static function listarCitas($conexion)
    {
        return $conexion->query("SELECT c.*, m.nombre AS mascota, CONCAT(u.nombre, ' ', u.apellido) AS cliente, s.id_servicio FROM cita AS c INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente LEFT JOIN servicio s ON s.id_cita=c.id_cita AND s.activo=1  WHERE c.activo=1 ORDER BY c.fecha DESC, c.hora DESC");
    }

    // Listar clientes.
    public static function listarClientes($conexion)
    {
        return $conexion->query("SELECT c.cedula_cliente, u.nombre, u.apellido FROM cliente AS c INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente  WHERE c.activo=1 ORDER BY u.apellido, u.nombre");
    }

    // Buscar ficha cliente.
    public static function buscarFichaCliente($conexion, $clienteFormulario)
    {
        $consulta = $conexion->prepare("SELECT
                u.cedula, u.nombre, u.apellido, u.correo,
                u.domicilio, u.barrio, u.genero, l.nombre_usuario
            FROM cliente AS c
            INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente
            LEFT JOIN login AS l ON l.cedula_usuario = u.cedula
            WHERE c.activo=1 AND c.cedula_cliente = ?");
        $consulta->bind_param("s", $clienteFormulario);
        $consulta->execute();
        return $consulta;
    }

    // Listar telefonos cliente.
    public static function listarTelefonosCliente($conexion, $clienteFormulario)
    {
        $consulta = $conexion->prepare("SELECT telefono FROM usuario_telefono WHERE cedula_usuario = ? ORDER BY telefono");
        $consulta->bind_param("s", $clienteFormulario);
        $consulta->execute();
        return $consulta;
    }

    // Listar mascotas cliente.
    public static function listarMascotasCliente($conexion, $clienteFormulario)
    {
        $consulta = $conexion->prepare("SELECT id_mascota, cedula_cliente, nombre FROM mascota WHERE mascota.activo=1 AND cedula_cliente = ? ORDER BY nombre");
        $consulta->bind_param("s", $clienteFormulario);
        $consulta->execute();
        return $consulta;
    }
}
