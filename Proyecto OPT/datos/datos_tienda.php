<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de catálogo público y agregado de productos al carrito.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo tienda.
class DatosTienda
{
    // Buscar producto con stock.
    public static function buscarProductoConStock($conexion, $sku)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare(self::consultaProductos() . " AND p.sku = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $sku);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Buscar cantidad en carrito.
    public static function buscarCantidadEnCarrito($conexion, $cedula, $sku)
    {
        $consulta = $conexion->prepare("SELECT cantidad FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?");
        $consulta->bind_param("ss", $cedula, $sku);
        $consulta->execute();
        return $consulta;
    }

    // Agregar al carrito.
    public static function agregarAlCarrito($conexion, $cedula, $sku, $cantidad, $cantidad4)
    {
        $consulta = $conexion->prepare("INSERT INTO carrito_item (cedula_usuario, sku_producto, cantidad) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE cantidad = ?");
        $consulta->bind_param("ssss", $cedula, $sku, $cantidad, $cantidad4);
        $consulta->execute();
        return $consulta;
    }

    // Buscar datos producto.
    public static function buscarDatosProducto($conexion, $sku)
    {
        $consulta = $conexion->prepare("SELECT sku, nombre, precio, imagen FROM producto WHERE producto.activo=1 AND sku = ?");
        $consulta->bind_param("s", $sku);
        $consulta->execute();
        return $consulta;
    }

    // Modificar presentacion producto.
    public static function modificarPresentacionProducto($conexion, $descripcion, $imagenFinal, $sku)
    {
        $consulta = $conexion->prepare("UPDATE producto SET descripcion = ?, imagen = ? WHERE sku = ?");
        $consulta->bind_param("sss", $descripcion, $imagenFinal, $sku);
        $consulta->execute();
        return $consulta;
    }

    // Buscar producto para editar.
    public static function buscarProductoParaEditar($conexion, $editar)
    {
        $consulta = $conexion->prepare("SELECT sku, nombre, precio, descripcion, imagen FROM producto WHERE producto.activo=1 AND sku = ?");
        $consulta->bind_param("s", $editar);
        $consulta->execute();
        return $consulta;
    }
    public static function consultaProductos()
    {
        return "SELECT p.sku, p.nombre, p.precio, p.descripcion, p.imagen,
            COALESCE((SELECT SUM(l.cantidad_disponible) FROM lote_producto AS l
                      WHERE l.activo=1 AND l.sku_producto = p.sku AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento >= CURDATE())), 0) AS stock
            FROM producto AS p WHERE p.activo=1 ";
    }

    // Filtra el catálogo sin enviar sentencias SQL desde el controlador.
    public static function listarCatalogo($conexion, $busqueda)
    {
        $sql = self::consultaProductos();
        if ($busqueda !== "") {
            $sql .= " AND (p.nombre LIKE ? OR p.sku LIKE ?)";
        }
        $consulta = $conexion->prepare($sql . " ORDER BY p.nombre");
        if ($busqueda !== "") {
            $patron = "%" . $busqueda . "%";
            $consulta->bind_param("ss", $patron, $patron);
        }
        $consulta->execute();
        return $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public static function listarInventario($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT sku, nombre, precio FROM producto  WHERE producto.activo=1 ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
    }
}
