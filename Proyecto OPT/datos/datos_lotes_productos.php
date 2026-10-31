<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de cantidades, proveedor y fechas de cada lote de inventario.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo lotes productos.
class DatosLotesProductos
{
    // Listar productos.
    public static function listarProductos($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT sku, CONCAT(nombre, ' · ', sku) AS etiqueta FROM producto  WHERE producto.activo=1 ORDER BY nombre");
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
        $consulta = $conexion->prepare("SELECT * FROM lote_producto WHERE lote_producto.activo=1 AND id_lote_producto = ?");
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

    // Agregar lote.
    public static function agregarLote($conexion, $datos)
    {
        $consulta = $conexion->prepare("INSERT INTO lote_producto
                                (sku_producto, id_proveedor, numero_lote, cantidad_recibida, cantidad_disponible, fecha_envio, fecha_vencimiento)
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "sssssss",
            $datos["sku_producto"],
            $datos["id_proveedor"],
            $datos["numero_lote"],
            $datos["cantidad_recibida"],
            $datos["cantidad_disponible"],
            $datos["fecha_envio"],
            $datos["fecha_vencimiento"]
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar lote.
    public static function modificarLote($conexion, $datos, $idSeleccionado)
    {
        $consulta = $conexion->prepare("UPDATE lote_producto SET
                                sku_producto = ?,
                                id_proveedor = ?,
                                numero_lote = ?,
                                cantidad_recibida = ?,
                                cantidad_disponible = ?,
                                fecha_envio = ?,
                                fecha_vencimiento = ?
                            WHERE id_lote_producto = ?");
        $consulta->bind_param(
            "sssssssi",
            $datos["sku_producto"],
            $datos["id_proveedor"],
            $datos["numero_lote"],
            $datos["cantidad_recibida"],
            $datos["cantidad_disponible"],
            $datos["fecha_envio"],
            $datos["fecha_vencimiento"],
            $idSeleccionado
        );
        $consulta->execute();
        return $consulta;
    }

    // Listar lotes.
    public static function listarLotes($conexion)
    {
        return $conexion->query("SELECT l.*, p.nombre AS producto, v.nombre AS proveedor FROM lote_producto AS l INNER JOIN producto AS p ON p.sku = l.sku_producto INNER JOIN proveedor AS v ON v.id_proveedor = l.id_proveedor  WHERE l.activo=1 ORDER BY l.id_lote_producto DESC");
    }
}
