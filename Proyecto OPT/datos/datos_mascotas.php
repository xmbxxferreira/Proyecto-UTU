<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de pacientes y relación de cada mascota con su cliente responsable.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo mascotas.
class DatosMascotas
{
    // Buscar mascota.
    public static function buscarMascota($conexion, $idMascota)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT * FROM mascota WHERE mascota.activo=1 AND id_mascota = ?");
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

    // Buscar atenciones vinculadas.
    public static function buscarAtencionesVinculadas($conexion, $idMascota)
    {
        $consulta = $conexion->prepare("SELECT id_cita FROM cita WHERE cita.activo=1 AND id_mascota = ? UNION SELECT id_servicio FROM servicio WHERE servicio.activo=1 AND id_mascota = ? LIMIT 1");
        $consulta->bind_param("ii", $idMascota, $idMascota);
        $consulta->execute();
        return $consulta;
    }

    // Buscar antecedentes anteriores.
    public static function buscarAntecedentesAnteriores($conexion, $idMascota, $fechaNacimiento)
    {
        $consulta = $conexion->prepare("SELECT id_vacunacion FROM vacunacion WHERE vacunacion.activo=1 AND id_mascota = ? AND fecha_administracion < ? UNION SELECT id_antecedente FROM antecedente_cirugia WHERE antecedente_cirugia.activo=1 AND id_mascota = ? AND fecha_cirugia < ? UNION SELECT id_servicio FROM servicio WHERE servicio.activo=1 AND id_mascota = ? AND fecha_realizacion < ?");
        $consulta->bind_param(
            "isisis",
            $idMascota,
            $fechaNacimiento,
            $idMascota,
            $fechaNacimiento,
            $idMascota,
            $fechaNacimiento
        );
        $consulta->execute();
        return $consulta;
    }

    // Buscar cliente.
    public static function buscarCliente($conexion, $cedulaCliente)
    {
        $consulta = $conexion->prepare("SELECT cedula_cliente FROM cliente WHERE cliente.activo=1 AND cedula_cliente = ?");
        $consulta->bind_param("s", $cedulaCliente);
        $consulta->execute();
        return $consulta;
    }

    // Agregar mascota.
    public static function agregarMascota(
        $conexion,
        $cedulaCliente,
        $microchip,
        $nombre,
        $raza,
        $color,
        $peso,
        $tipo,
        $sexo,
        $fechaNacimiento
    )
    {
        $consulta = $conexion->prepare("INSERT INTO mascota
                            (cedula_cliente, id_microchip, nombre, raza, color, peso, tipo, sexo, fecha_nacimiento)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "sssssdsss",
            $cedulaCliente,
            $microchip,
            $nombre,
            $raza,
            $color,
            $peso,
            $tipo,
            $sexo,
            $fechaNacimiento
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar mascota.
    public static function modificarMascota(
        $conexion,
        $cedulaCliente,
        $microchip,
        $nombre,
        $raza,
        $color,
        $peso,
        $tipo,
        $sexo,
        $fechaNacimiento,
        $idMascota
    )
    {
        $consulta = $conexion->prepare("UPDATE mascota SET
                        cedula_cliente = ?, id_microchip = ?, nombre = ?, raza = ?, color = ?,
                        peso = ?, tipo = ?, sexo = ?, fecha_nacimiento = ?
                    WHERE id_mascota = ?");
        $consulta->bind_param(
            "sssssdsssi",
            $cedulaCliente,
            $microchip,
            $nombre,
            $raza,
            $color,
            $peso,
            $tipo,
            $sexo,
            $fechaNacimiento,
            $idMascota
        );
        $consulta->execute();
        return $consulta;
    }

    // Listar clientes.
    public static function listarClientes($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT c.cedula_cliente, u.nombre, u.apellido
            FROM cliente AS c
            INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente
             WHERE c.activo=1 ORDER BY u.apellido, u.nombre");
    }

    // Listar mascotas.
    public static function listarMascotas($conexion)
    {
        return $conexion->query("SELECT m.*, u.nombre AS nombre_cliente, u.apellido AS apellido_cliente
            FROM mascota AS m
            INNER JOIN usuario AS u ON u.cedula = m.cedula_cliente
             WHERE m.activo=1 ORDER BY m.nombre, m.id_mascota");
    }
}
