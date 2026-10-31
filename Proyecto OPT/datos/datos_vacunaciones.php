<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de aplicaciones de vacunas con mascota, lote y profesional responsable.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo vacunaciones.
class DatosVacunaciones
{
    // Buscar mascota origen.
    public static function buscarMascotaOrigen($conexion, $idOrigen)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT id_mascota FROM mascota WHERE mascota.activo=1 AND id_mascota = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $idOrigen);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Listar mascotas.
    public static function listarMascotas($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT id_mascota, CONCAT(nombre, ' · ', id_mascota) AS etiqueta FROM mascota  WHERE mascota.activo=1 ORDER BY nombre");
    }

    // Listar lotes.
    public static function listarLotes($conexion)
    {
        return $conexion->query("SELECT l.id_lote_vacuna, CONCAT(v.nombre_vacuna, ' · lote ', l.numero_lote, ' · vence ', l.fecha_vencimiento) AS etiqueta FROM lote_vacuna AS l INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna WHERE l.activo=1 AND v.activo=1 ORDER BY v.nombre_vacuna, l.numero_lote");
    }

    // Listar veterinarios.
    public static function listarVeterinarios($conexion)
    {
        // Se muestran los veterinarios habilitados por rol, igual que al validar el guardado.
        return $conexion->query("SELECT e.cedula_empleado, CONCAT(u.nombre, ' ', u.apellido) AS etiqueta FROM empleado AS e INNER JOIN usuario AS u ON u.cedula = e.cedula_empleado WHERE e.activo=1 AND u.activo=1 AND e.permiso='veterinario' ORDER BY u.nombre");
    }

    // Buscar vacunacion.
    public static function buscarVacunacion($conexion, $idSeleccionado)
    {
        $consulta = $conexion->prepare("SELECT * FROM vacunacion WHERE vacunacion.activo=1 AND id_vacunacion = ?");
        $consulta->bind_param("i", $idSeleccionado);
        $consulta->execute();
        return $consulta;
    }

    // Buscar fechas del lote y paciente.
    public static function buscarFechasDelLoteYPaciente($conexion, $datos)
    {
        $consulta = $conexion->prepare("SELECT l.fecha_vencimiento, m.fecha_nacimiento FROM lote_vacuna AS l CROSS JOIN mascota AS m WHERE l.activo=1 AND l.id_lote_vacuna = ? AND m.id_mascota = ?");
        $consulta->bind_param("ss", $datos["id_lote_vacuna"], $datos["id_mascota"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar vacunacion.
    public static function agregarVacunacion($conexion, $datos)
    {
        $consulta = $conexion->prepare("INSERT INTO vacunacion
                                (id_mascota, id_lote_vacuna, cedula_empleado, sitio_corporal, fecha_administracion, hora_administracion)
                            VALUES (?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "ssssss",
            $datos["id_mascota"],
            $datos["id_lote_vacuna"],
            $datos["cedula_empleado"],
            $datos["sitio_corporal"],
            $datos["fecha_administracion"],
            $datos["hora_administracion"]
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar vacunacion.
    public static function modificarVacunacion($conexion, $datos, $idSeleccionado)
    {
        $consulta = $conexion->prepare("UPDATE vacunacion SET
                                id_mascota = ?,
                                id_lote_vacuna = ?,
                                cedula_empleado = ?,
                                sitio_corporal = ?,
                                fecha_administracion = ?,
                                hora_administracion = ?
                            WHERE id_vacunacion = ?");
        $consulta->bind_param(
            "ssssssi",
            $datos["id_mascota"],
            $datos["id_lote_vacuna"],
            $datos["cedula_empleado"],
            $datos["sitio_corporal"],
            $datos["fecha_administracion"],
            $datos["hora_administracion"],
            $idSeleccionado
        );
        $consulta->execute();
        return $consulta;
    }

    // Listar vacunaciones.
    public static function listarVacunaciones($conexion)
    {
        return $conexion->query("SELECT a.*, m.nombre AS mascota, v.nombre_vacuna, l.numero_lote, CONCAT(u.nombre, ' ', u.apellido) AS veterinario FROM vacunacion AS a INNER JOIN mascota AS m ON m.id_mascota = a.id_mascota INNER JOIN lote_vacuna AS l ON l.id_lote_vacuna = a.id_lote_vacuna INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna INNER JOIN usuario AS u ON u.cedula = a.cedula_empleado  WHERE a.activo=1 ORDER BY a.fecha_administracion DESC, a.id_vacunacion DESC");
    }
}
