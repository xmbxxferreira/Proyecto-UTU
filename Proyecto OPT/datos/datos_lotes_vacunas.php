<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de identificación, proveedor y vencimiento de cada lote de vacunas.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo lotes vacunas.
class DatosLotesVacunas
{
    // Listar vacunas.
    public static function listarVacunas($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT id_vacuna, nombre_vacuna FROM vacuna  WHERE vacuna.activo=1 ORDER BY nombre_vacuna");
    }

    // Listar proveedores.
    public static function listarProveedores($conexion)
    {
        return $conexion->query("SELECT id_proveedor, nombre FROM proveedor  WHERE proveedor.activo=1 ORDER BY nombre");
    }

    // Buscar lote.
    public static function buscarLote($conexion, $idSeleccionado)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT * FROM lote_vacuna WHERE lote_vacuna.activo=1 AND id_lote_vacuna = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $idSeleccionado);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Listar aplicaciones del lote.
    public static function listarAplicacionesDelLote($conexion, $idSeleccionado)
    {
        $consulta = $conexion->prepare("SELECT l.id_vacuna, v.fecha_administracion FROM vacunacion AS v INNER JOIN lote_vacuna AS l ON l.id_lote_vacuna = v.id_lote_vacuna WHERE v.activo=1 AND l.id_lote_vacuna = ?");
        $consulta->bind_param("i", $idSeleccionado);
        $consulta->execute();
        return $consulta;
    }

    // Agregar lote.
    public static function agregarLote($conexion, $datos)
    {
        $consulta = $conexion->prepare("INSERT INTO lote_vacuna
                                (id_vacuna, id_proveedor, numero_lote, fecha_vencimiento)
                            VALUES (?, ?, ?, ?)");
        $consulta->bind_param(
            "ssss",
            $datos["id_vacuna"],
            $datos["id_proveedor"],
            $datos["numero_lote"],
            $datos["fecha_vencimiento"]
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar lote.
    public static function modificarLote($conexion, $datos, $idSeleccionado)
    {
        $consulta = $conexion->prepare("UPDATE lote_vacuna SET
                                id_vacuna = ?,
                                id_proveedor = ?,
                                numero_lote = ?,
                                fecha_vencimiento = ?
                            WHERE id_lote_vacuna = ?");
        $consulta->bind_param(
            "ssssi",
            $datos["id_vacuna"],
            $datos["id_proveedor"],
            $datos["numero_lote"],
            $datos["fecha_vencimiento"],
            $idSeleccionado
        );
        $consulta->execute();
        return $consulta;
    }

    // Listar lotes.
    public static function listarLotes($conexion)
    {
        return $conexion->query("SELECT l.*, v.nombre_vacuna, p.nombre AS proveedor FROM lote_vacuna AS l INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna LEFT JOIN proveedor AS p ON p.id_proveedor = l.id_proveedor  WHERE l.activo=1 ORDER BY l.id_lote_vacuna DESC");
    }
}
