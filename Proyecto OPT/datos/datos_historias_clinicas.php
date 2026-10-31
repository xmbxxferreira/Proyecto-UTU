<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de historia de cada paciente y sus antecedentes clínicos separados.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo historias clinicas.
class DatosHistoriasClinicas
{
    public static function estaDadaDeBaja($conexion,$mascota)
    {
        $consulta=$conexion->prepare("SELECT 1 FROM historia_clinica WHERE id_mascota=? AND activo=0");
        $consulta->bind_param("i",$mascota);$consulta->execute();$baja=$consulta->get_result()->num_rows>0;$consulta->close();return $baja;
    }
    // Buscar paciente.
    public static function buscarPaciente($conexion, $idMascota)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT m.*, CONCAT(u.nombre, ' ', u.apellido) AS cliente
                FROM mascota AS m INNER JOIN usuario AS u ON u.cedula = m.cedula_cliente
                WHERE m.activo=1 AND m.id_mascota = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $idMascota);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Buscar historia.
    public static function buscarHistoria($conexion, $idMascota)
    {
        $consulta = $conexion->prepare("SELECT * FROM historia_clinica WHERE historia_clinica.activo=1 AND id_mascota = ?");
        $consulta->bind_param("i", $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Modificar castracion.
    public static function modificarCastracion($conexion, $tieneCastrado, $idMascota)
    {
        $consulta = $conexion->prepare("UPDATE historia_clinica SET tiene_castrado = ? WHERE id_mascota = ?");
        $consulta->bind_param("ii", $tieneCastrado, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Agregar historia con castracion.
    public static function agregarHistoriaConCastracion($conexion, $tieneCastrado, $idMascota)
    {
        $consulta = $conexion->prepare("INSERT INTO historia_clinica (tiene_castrado, id_mascota) VALUES (?, ?)");
        $consulta->bind_param("ii", $tieneCastrado, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Contar antecedentes.
    public static function contarAntecedentes($conexion, $idMascota)
    {
        $consulta = $conexion->prepare("SELECT
                    (SELECT COUNT(*) FROM mascota_alergia WHERE mascota_alergia.activo=1 AND id_mascota = ?) +
                    (SELECT COUNT(*) FROM mascota_condicion WHERE mascota_condicion.activo=1 AND id_mascota = ?) +
                    (SELECT COUNT(*) FROM antecedente_cirugia WHERE antecedente_cirugia.activo=1 AND id_mascota = ?) +
                    (SELECT COUNT(*) FROM vacunacion WHERE vacunacion.activo=1 AND id_mascota = ?) +
                    (SELECT COUNT(*) FROM servicio WHERE servicio.activo=1 AND id_mascota = ?) AS cantidad");
        $consulta->bind_param("iiiii", $idMascota, $idMascota, $idMascota, $idMascota, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Buscar registro del paciente.
    public static function buscarRegistroDelPaciente($conexion, $clave, $tabla, $idRegistro, $idMascota)
    {
        $consulta = $conexion->prepare("SELECT " . $clave . " FROM " . $tabla . " WHERE " . $clave . " = ? AND id_mascota = ? AND activo=1");
        $consulta->bind_param("ii", $idRegistro, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Agregar historia.
    public static function agregarHistoria($conexion, $idMascota)
    {
        $consulta = $conexion->prepare("INSERT INTO historia_clinica (id_mascota, tiene_castrado) VALUES (?, 0)");
        $consulta->bind_param("i", $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Agregar cirugia pasada.
    public static function agregarCirugiaPasada($conexion, $descripcion, $observacion, $fechaCirugia, $idMascota)
    {
        $consulta = $conexion->prepare("INSERT INTO antecedente_cirugia (tipo_cirugia, observacion, fecha_cirugia, id_mascota) VALUES (?, ?, ?, ?)");
        $consulta->bind_param("sssi", $descripcion, $observacion, $fechaCirugia, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Modificar cirugia pasada.
    public static function modificarCirugiaPasada(
        $conexion,
        $descripcion,
        $observacion,
        $fechaCirugia,
        $idRegistro,
        $idMascota
    )
    {
        $consulta = $conexion->prepare("UPDATE antecedente_cirugia SET tipo_cirugia = ?, observacion = ?, fecha_cirugia = ? WHERE id_antecedente = ? AND id_mascota = ?");
        $consulta->bind_param("sssii", $descripcion, $observacion, $fechaCirugia, $idRegistro, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Agregar antecedente.
    public static function agregarAntecedente($conexion, $tabla, $campo, $descripcion, $observacion, $idMascota)
    {
        $consulta = $conexion->prepare("INSERT INTO " . $tabla . " (" . $campo . ", observacion, id_mascota) VALUES (?, ?, ?)");
        $consulta->bind_param("ssi", $descripcion, $observacion, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Modificar antecedente.
    public static function modificarAntecedente(
        $conexion,
        $tabla,
        $campo,
        $clave,
        $descripcion,
        $observacion,
        $idRegistro,
        $idMascota
    )
    {
        $consulta = $conexion->prepare("UPDATE " . $tabla . " SET " . $campo . " = ?, observacion = ? WHERE " . $clave . " = ? AND id_mascota = ?");
        $consulta->bind_param("ssii", $descripcion, $observacion, $idRegistro, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Listar historias.
    public static function listarHistorias($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT m.id_mascota, m.nombre, m.tipo, m.cedula_cliente,
            CONCAT(u.nombre, ' ', u.apellido) AS cliente, h.tiene_castrado
            FROM mascota AS m INNER JOIN usuario AS u ON u.cedula = m.cedula_cliente
            LEFT JOIN historia_clinica AS h ON h.id_mascota = m.id_mascota  WHERE m.activo=1 ORDER BY m.nombre");
    }

    // Listar antecedentes.
    public static function listarAntecedentes($conexion, $seccion, $idMascota)
    {
        $consulta = $conexion->prepare("SELECT * FROM " . $seccion["tabla"] . " WHERE activo=1 AND id_mascota = ? ORDER BY " . $seccion["clave"]);
        $consulta->bind_param("i", $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Listar vacunaciones.
    public static function listarVacunaciones($conexion, $idMascota)
    {
        $consulta = $conexion->prepare("SELECT a.*, v.nombre_vacuna, l.numero_lote, l.fecha_vencimiento, CONCAT(u.nombre, ' ', u.apellido) AS veterinario
                FROM vacunacion AS a INNER JOIN lote_vacuna AS l ON l.id_lote_vacuna = a.id_lote_vacuna
                INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna INNER JOIN usuario AS u ON u.cedula = a.cedula_empleado
                WHERE a.activo=1 AND a.id_mascota = ? ORDER BY a.fecha_administracion DESC");
        $consulta->bind_param("i", $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Listar cirugias realizadas.
    public static function listarCirugiasRealizadas($conexion, $idMascota)
    {
        $consulta = $conexion->prepare("SELECT s.*, CONCAT(u.nombre, ' ', u.apellido) AS veterinario
                FROM servicio AS s INNER JOIN usuario AS u ON u.cedula = s.cedula_empleado
                WHERE s.activo=1 AND s.id_mascota = ? ORDER BY s.fecha_realizacion DESC");
        $consulta->bind_param("i", $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Listar atenciones cirugia.
    public static function listarAtencionesCirugia($conexion, $servicio)
    {
        $consulta = $conexion->prepare("SELECT atencion_realizada FROM atencion_servicio WHERE atencion_servicio.activo=1 AND id_servicio = ? ORDER BY id_atencion");
        $consulta->bind_param("i", $servicio["id_servicio"]);
        $consulta->execute();
        return $consulta;
    }
}
