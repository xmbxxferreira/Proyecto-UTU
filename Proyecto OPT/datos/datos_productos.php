<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de datos generales de los productos, separados de sus lotes.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo productos.
class DatosProductos
{
    // Buscar producto.
    public static function buscarProducto($conexion, $skuEditar)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT sku, nombre, precio, stock_minimo FROM producto WHERE producto.activo=1 AND sku = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $skuEditar);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Agregar producto.
    public static function agregarProducto($conexion, $nombreProducto, $precioProducto, $skuEditar)
    {
        $consulta = $conexion->prepare("INSERT INTO producto (nombre, precio, sku) VALUES (?, ?, ?)");
        $consulta->bind_param("sds", $nombreProducto, $precioProducto, $skuEditar);
        $consulta->execute();
        return $consulta;
    }

    // Modificar producto.
    public static function modificarProducto($conexion, $nombreProducto, $precioProducto, $skuEditar)
    {
        $consulta = $conexion->prepare("UPDATE producto SET nombre = ?, precio = ? WHERE sku = ?");
        $consulta->bind_param("sds", $nombreProducto, $precioProducto, $skuEditar);
        $consulta->execute();
        return $consulta;
    }

    // Buscar producto para eliminar.
    public static function buscarProductoParaEliminar($conexion, $skuEliminar)
    {
        $consulta = $conexion->prepare("SELECT sku, nombre, precio, stock_minimo FROM producto WHERE producto.activo=1 AND sku = ?");
        $consulta->bind_param("s", $skuEliminar);
        $consulta->execute();
        return $consulta;
    }

    // Listar productos.
    public static function listarProductos($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT
            p.sku,
            p.nombre,
            p.precio, p.stock_minimo,
            COALESCE((SELECT SUM(l.cantidad_disponible) FROM lote_producto AS l WHERE l.activo=1 AND l.sku_producto = p.sku AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento>=CURDATE())), 0) AS stock
        FROM producto AS p
         WHERE p.activo=1 ORDER BY p.nombre");
    }
}
