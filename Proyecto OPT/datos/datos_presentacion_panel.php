<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de reglas y elementos compartidos de la aplicación.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Identifica registros para los resúmenes y las confirmaciones.
class DatosPresentacionPanel
{
    public static function buscarNombreRegistro($conexion, $seccion, $identificador)
    {
        switch ($seccion) {
            case "usuarios":
            $sql = "SELECT CONCAT(nombre, ' ', apellido, ' · cédula ', cedula) FROM usuario WHERE usuario.activo=1 AND cedula = ?";
            break;
            case "mascotas":
            case "historias":
            $sql = "SELECT CONCAT(m.nombre, ' · responsable: ', u.nombre, ' ', u.apellido) FROM mascota m JOIN usuario u ON u.cedula=m.cedula_cliente WHERE m.activo=1 AND m.id_mascota = ?";
            break;
            case "citas":
            $sql = "SELECT CONCAT(m.nombre, ' · ', DATE_FORMAT(c.fecha, '%d/%m/%Y'), ' a las ', TIME_FORMAT(c.hora, '%H:%i')) FROM cita c JOIN mascota m ON m.id_mascota=c.id_mascota WHERE c.activo=1 AND c.id_cita = ?";
            break;
            case "servicios":
            $sql = "SELECT CONCAT('Servicio de ', m.nombre, ' · ', DATE_FORMAT(s.fecha_realizacion, '%d/%m/%Y')) FROM servicio s JOIN mascota m ON m.id_mascota=s.id_mascota WHERE s.activo=1 AND s.id_servicio = ?";
            break;
            case "vacunas":
            $sql = "SELECT nombre_vacuna FROM vacuna WHERE vacuna.activo=1 AND id_vacuna = ?";
            break;
            case "lotes_vacunas":
            $sql = "SELECT CONCAT(v.nombre_vacuna, ' · lote ', l.numero_lote) FROM lote_vacuna l JOIN vacuna v ON v.id_vacuna=l.id_vacuna WHERE l.activo=1 AND l.id_lote_vacuna = ?";
            break;
            case "vacunaciones":
            $sql = "SELECT CONCAT(v.nombre_vacuna, ' · ', m.nombre, ' · ', DATE_FORMAT(a.fecha_administracion, '%d/%m/%Y')) FROM vacunacion a JOIN mascota m ON m.id_mascota=a.id_mascota JOIN lote_vacuna l ON l.id_lote_vacuna=a.id_lote_vacuna JOIN vacuna v ON v.id_vacuna=l.id_vacuna WHERE a.activo=1 AND a.id_vacunacion = ?";
            break;
            case "productos":
            $sql = "SELECT CONCAT(nombre, ' · código ', sku) FROM producto WHERE producto.activo=1 AND sku = ?";
            break;
            case "lotes_productos":
            $sql = "SELECT CONCAT(p.nombre, ' · lote ', l.numero_lote) FROM lote_producto l JOIN producto p ON p.sku=l.sku_producto WHERE l.activo=1 AND l.id_lote_producto = ?";
            break;
            case "proveedores":
            $sql = "SELECT nombre FROM proveedor WHERE proveedor.activo=1 AND id_proveedor = ?";
            break;
            case "facturas":
            $sql = "SELECT CONCAT('Factura ', f.num_factura, ' · ', u.nombre, ' ', u.apellido) FROM factura f JOIN usuario u ON u.cedula=f.cedula_cliente WHERE f.activo=1 AND f.num_factura = ?";
            break;
            case "linea":
            $sql = "SELECT CONCAT(detalle, ' · factura ', num_factura) FROM detalle_factura WHERE detalle_factura.activo=1 AND id_detalle = ?";
            break;
            default:
            return "Registro seleccionado";
        }
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare($sql);
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $identificador);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        $fila = $consulta->get_result()->fetch_row();
        $consulta->close();
        return $fila[0] ?? "El registro ya no existe";
    }
}
