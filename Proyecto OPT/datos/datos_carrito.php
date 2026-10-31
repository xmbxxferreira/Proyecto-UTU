<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de productos y cantidades del carrito de la cuenta que inició sesión.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo carrito.
class DatosCarrito
{
    // Buscar producto agregado.
    public static function buscarProductoAgregado($conexion, $cedula, $sku)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT i.cantidad, p.nombre,
                        COALESCE((SELECT SUM(l.cantidad_disponible) FROM lote_producto AS l WHERE l.activo=1 AND l.sku_producto = p.sku AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento >= CURDATE())), 0) AS stock
                    FROM carrito_item AS i INNER JOIN producto AS p ON p.sku = i.sku_producto WHERE i.cedula_usuario = ? AND i.sku_producto = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("ss", $cedula, $sku);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Quitar producto.
    public static function quitarProducto($conexion, $cedula, $sku)
    {
        $consulta = $conexion->prepare("DELETE FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?");
        $consulta->bind_param("ss", $cedula, $sku);
        $consulta->execute();
        return $consulta;
    }

    // Cambiar cantidad.
    public static function cambiarCantidad($conexion, $nueva, $cedula, $sku)
    {
        $consulta = $conexion->prepare("UPDATE carrito_item SET cantidad = ? WHERE cedula_usuario = ? AND sku_producto = ?");
        $consulta->bind_param("sss", $nueva, $cedula, $sku);
        $consulta->execute();
        return $consulta;
    }

    // Quitar producto seleccionado.
    public static function quitarProductoSeleccionado($conexion, $cedula, $sku)
    {
        $consulta = $conexion->prepare("DELETE FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?");
        $consulta->bind_param("ss", $cedula, $sku);
        $consulta->execute();
        return $consulta;
    }

    // Vaciar carrito.
    public static function vaciarCarrito($conexion, $cedula)
    {
        $consulta = $conexion->prepare("DELETE FROM carrito_item WHERE cedula_usuario = ?");
        $consulta->bind_param("s", $cedula);
        $consulta->execute();
        return $consulta;
    }

    // Listar productos del carrito.
    public static function listarProductosDelCarrito($conexion, $cedula)
    {
        $consulta = $conexion->prepare("SELECT i.sku_producto AS sku, i.cantidad, p.nombre, p.precio, p.imagen,
                COALESCE((SELECT SUM(l.cantidad_disponible) FROM lote_producto AS l WHERE l.activo=1 AND l.sku_producto = p.sku AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento >= CURDATE())), 0) AS stock
            FROM carrito_item AS i INNER JOIN producto AS p ON p.sku = i.sku_producto
            WHERE i.cedula_usuario = ? ORDER BY p.nombre");
        $consulta->bind_param("s", $cedula);
        $consulta->execute();
        return $consulta;
    }

    // Quitar producto sin stock.
    public static function quitarProductoSinStock($conexion, $cedula, $sku)
    {
        $consulta = $conexion->prepare("DELETE FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?");
        $consulta->bind_param("ss", $cedula, $sku);
        $consulta->execute();
        return $consulta;
    }

    // Ajustar cantidad disponible.
    public static function ajustarCantidadDisponible($conexion, $maximo, $cedula, $sku)
    {
        $consulta = $conexion->prepare("UPDATE carrito_item SET cantidad = ? WHERE cedula_usuario = ? AND sku_producto = ?");
        $consulta->bind_param("sss", $maximo, $cedula, $sku);
        $consulta->execute();
        return $consulta;
    }
}
