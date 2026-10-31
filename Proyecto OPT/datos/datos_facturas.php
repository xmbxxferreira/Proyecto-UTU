<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de facturas y líneas correspondientes a productos o servicios del cliente.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo facturas.
class DatosFacturas
{
    // Buscar factura.
    public static function buscarFactura($conexion, $numeroFactura)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT * FROM factura WHERE factura.activo=1 AND num_factura = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $numeroFactura);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Buscar servicio facturable.
    public static function buscarServicioFacturable($conexion, $linea, $cedulaCliente)
    {
        $consulta = $conexion->prepare("SELECT s.id_servicio FROM servicio AS s INNER JOIN mascota AS m ON m.id_mascota = s.id_mascota WHERE s.activo=1 AND s.id_servicio = ? AND m.cedula_cliente = ? AND s.estado_servicio = 'Finalizado' AND s.fecha_realizacion <= CURDATE() AND NOT EXISTS (SELECT 1 FROM s_guarderia g WHERE g.id_servicio=s.id_servicio AND (g.estado_estadia <> 'Finalizada' OR g.fecha_hora_salida IS NULL OR g.fecha_hora_salida > NOW()))");
        $consulta->bind_param("ss", $linea["id_servicio"], $cedulaCliente);
        $consulta->execute();
        return $consulta;
    }

    // Buscar servicio ya facturado.
    public static function buscarServicioYaFacturado($conexion, $linea, $idDetalleActual)
    {
        $consulta = $conexion->prepare("SELECT id_detalle FROM detalle_factura WHERE detalle_factura.activo=1 AND id_servicio = ? AND id_detalle <> ?");
        $consulta->bind_param("si", $linea["id_servicio"], $idDetalleActual);
        $consulta->execute();
        return $consulta;
    }

    // Buscar producto.
    public static function buscarProducto($conexion, $linea)
    {
        $consulta = $conexion->prepare("SELECT sku FROM producto WHERE producto.activo=1 AND sku = ?");
        $consulta->bind_param("s", $linea["sku_producto"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar linea.
    public static function agregarLinea($conexion, $linea, $numeroFactura)
    {
        $consulta = $conexion->prepare("INSERT INTO detalle_factura
                    (sku_producto, id_servicio, cantidad, detalle, precio_unitario, iva, total_linea, num_factura)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "ssssssdi",
            $linea["sku_producto"],
            $linea["id_servicio"],
            $linea["cantidad"],
            $linea["detalle"],
            $linea["precio_unitario"],
            $linea["iva"],
            $linea["total_linea"],
            $numeroFactura
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar linea.
    public static function modificarLinea($conexion, $linea, $numeroFactura, $idDetalle)
    {
        $consulta = $conexion->prepare("UPDATE detalle_factura SET
                    sku_producto = ?, id_servicio = ?, cantidad = ?, detalle = ?, precio_unitario = ?, iva = ?, total_linea = ?
                WHERE num_factura = ? AND id_detalle = ? AND activo=1");
        $consulta->bind_param(
            "ssssssdii",
            $linea["sku_producto"],
            $linea["id_servicio"],
            $linea["cantidad"],
            $linea["detalle"],
            $linea["precio_unitario"],
            $linea["iva"],
            $linea["total_linea"],
            $numeroFactura,
            $idDetalle
        );
        $consulta->execute();
        return $consulta;
    }

    // Quitar lineas factura.
    public static function quitarLineasFactura($conexion, $numeroFactura)
    {
        $consulta = $conexion->prepare("UPDATE detalle_factura SET activo=0,fecha_baja=NOW() WHERE num_factura = ? AND activo=1");
        $consulta->bind_param("i", $numeroFactura);
        $consulta->execute();
        return $consulta;
    }

    // Quitar factura.
    public static function quitarFactura($conexion, $numeroFactura)
    {
        $consulta = $conexion->prepare("UPDATE factura SET activo=0,fecha_baja=NOW() WHERE num_factura = ? AND activo=1");
        $consulta->bind_param("i", $numeroFactura);
        $consulta->execute();
        return $consulta;
    }

    // Buscar cliente.
    public static function buscarCliente($conexion, $datos)
    {
        $consulta = $conexion->prepare("SELECT cedula_cliente FROM cliente WHERE cliente.activo=1 AND cedula_cliente = ?");
        $consulta->bind_param("s", $datos["cedula_cliente"]);
        $consulta->execute();
        return $consulta;
    }

    // Buscar servicios de otro cliente.
    public static function buscarServiciosDeOtroCliente($conexion, $numeroFactura, $datos)
    {
        $consulta = $conexion->prepare("SELECT d.id_detalle FROM detalle_factura AS d INNER JOIN servicio AS s ON s.id_servicio = d.id_servicio INNER JOIN mascota AS m ON m.id_mascota = s.id_mascota WHERE d.activo=1 AND d.num_factura = ? AND m.cedula_cliente <> ?");
        $consulta->bind_param("is", $numeroFactura, $datos["cedula_cliente"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar factura.
    public static function agregarFactura($conexion, $datos)
    {
        $consulta = $conexion->prepare("INSERT INTO factura (cedula_cliente, nombre_veterinaria, fecha_factura, rut, hora, metodo_pago, cuotas) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "sssssss",
            $datos["cedula_cliente"],
            $datos["nombre_veterinaria"],
            $datos["fecha_factura"],
            $datos["rut"],
            $datos["hora"],
            $datos["metodo_pago"],
            $datos["cuotas"]
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar factura.
    public static function modificarFactura($conexion, $datos, $numeroFactura)
    {
        $consulta = $conexion->prepare("UPDATE factura SET cedula_cliente = ?, nombre_veterinaria = ?, fecha_factura = ?, rut = ?, hora = ?, metodo_pago = ?, cuotas = ? WHERE num_factura = ?");
        $consulta->bind_param(
            "sssssssi",
            $datos["cedula_cliente"],
            $datos["nombre_veterinaria"],
            $datos["fecha_factura"],
            $datos["rut"],
            $datos["hora"],
            $datos["metodo_pago"],
            $datos["cuotas"],
            $numeroFactura
        );
        $consulta->execute();
        return $consulta;
    }

    // Buscar linea de factura.
    public static function buscarLineaDeFactura($conexion, $idDetalle, $numeroFactura)
    {
        $consulta = $conexion->prepare("SELECT id_detalle FROM detalle_factura WHERE detalle_factura.activo=1 AND id_detalle = ? AND num_factura = ?");
        $consulta->bind_param("ii", $idDetalle, $numeroFactura);
        $consulta->execute();
        return $consulta;
    }

    // Contar lineas factura.
    public static function contarLineasFactura($conexion, $numeroFactura)
    {
        $consulta = $conexion->prepare("SELECT COUNT(*) AS cantidad FROM detalle_factura WHERE detalle_factura.activo=1 AND num_factura = ?");
        $consulta->bind_param("i", $numeroFactura);
        $consulta->execute();
        return $consulta;
    }

    // Listar facturas.
    public static function listarFacturas($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT f.*, CONCAT(u.nombre, ' ', u.apellido) AS cliente,
            COALESCE((SELECT SUM(total_linea) FROM detalle_factura WHERE detalle_factura.activo=1 AND num_factura = f.num_factura), 0) AS total
            FROM factura AS f INNER JOIN usuario AS u ON u.cedula = f.cedula_cliente  WHERE f.activo=1 ORDER BY f.num_factura DESC");
    }

    // Listar clientes.
    public static function listarClientes($conexion)
    {
        return $conexion->query("SELECT c.cedula_cliente, CONCAT(u.nombre, ' ', u.apellido) AS nombre FROM cliente c JOIN usuario u ON u.cedula=c.cedula_cliente  WHERE c.activo=1 ORDER BY u.nombre");
    }

    // Listar lineas.
    public static function listarLineas($conexion, $numeroFactura)
    {
        $consulta = $conexion->prepare("SELECT * FROM detalle_factura WHERE detalle_factura.activo=1 AND num_factura=? ORDER BY id_detalle");
        $consulta->bind_param("i", $numeroFactura);
        $consulta->execute();
        return $consulta;
    }

    // Listar productos disponibles.
    public static function listarProductosDisponibles($conexion, $numeroFactura, $idLineaVista)
    {
        $consulta = $conexion->prepare("SELECT p.sku, p.nombre, p.precio FROM producto p WHERE p.activo=1 AND NOT EXISTS (SELECT 1 FROM detalle_factura d WHERE d.activo=1 AND d.sku_producto=p.sku AND d.num_factura=? AND d.id_detalle<>?) ORDER BY p.nombre");
        $consulta->bind_param("ii", $numeroFactura, $idLineaVista);
        $consulta->execute();
        return $consulta;
    }

    // Listar servicios sin facturar.
    public static function listarServiciosSinFacturar($conexion, $datos, $idLineaVista)
    {
        $consulta = $conexion->prepare("SELECT s.id_servicio, s.precio, CONCAT(m.nombre, ' · ', DATE_FORMAT(s.fecha_realizacion, '%d/%m/%Y')) AS etiqueta FROM servicio s JOIN mascota m ON m.id_mascota=s.id_mascota LEFT JOIN detalle_factura d ON d.id_servicio=s.id_servicio WHERE s.activo=1 AND m.cedula_cliente=? AND s.estado_servicio='Finalizado' AND s.fecha_realizacion<=CURDATE() AND NOT EXISTS (SELECT 1 FROM s_guarderia g WHERE g.id_servicio=s.id_servicio AND (g.estado_estadia<>'Finalizada' OR g.fecha_hora_salida IS NULL OR g.fecha_hora_salida>NOW())) AND (d.id_detalle IS NULL OR d.id_detalle=?) ORDER BY s.fecha_realizacion DESC");
        $consulta->bind_param("si", $datos["cedula_cliente"], $idLineaVista);
        $consulta->execute();
        return $consulta;
    }
    // Estado del cobro presencial. No se ejecuta una operación bancaria.
    public static function guardarEstadoPago($conexion,$numero,$estado)
    {
        $consulta=$conexion->prepare("UPDATE factura SET estado_pago=? WHERE num_factura=? AND activo=1");
        $consulta->bind_param("si",$estado,$numero);$consulta->execute();$consulta->close();
    }
}
