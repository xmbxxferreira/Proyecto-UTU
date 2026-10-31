<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de contactos de los proveedores y su lista de teléfonos.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo proveedores.
class DatosProveedores
{
    // Buscar proveedor.
    public static function buscarProveedor($conexion, $idEditar)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT id_proveedor, nombre, correo FROM proveedor WHERE proveedor.activo=1 AND id_proveedor = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $idEditar);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Listar telefonos.
    public static function listarTelefonos($conexion, $idEditar)
    {
        $consulta = $conexion->prepare("SELECT telefono FROM proveedor_telefono WHERE id_proveedor = ? ORDER BY telefono");
        $consulta->bind_param("i", $idEditar);
        $consulta->execute();
        return $consulta;
    }

    // Quitar telefonos.
    public static function quitarTelefonos($conexion, $idEditar)
    {
        $consulta = $conexion->prepare("SELECT id_proveedor FROM proveedor_telefono WHERE id_proveedor = ?");
        $consulta->bind_param("i", $idEditar);
        $consulta->execute();
        return $consulta;
    }

    // Quitar proveedor.
    public static function quitarProveedor($conexion, $idEditar)
    {
        $consulta = $conexion->prepare("UPDATE proveedor SET activo=0,fecha_baja=NOW() WHERE id_proveedor = ? AND activo=1");
        $consulta->bind_param("i", $idEditar);
        $consulta->execute();
        return $consulta;
    }

    // Agregar proveedor.
    public static function agregarProveedor($conexion, $nombreProveedor, $correoProveedor)
    {
        $consulta = $conexion->prepare("INSERT INTO proveedor (nombre, correo) VALUES (?, ?)");
        $consulta->bind_param("ss", $nombreProveedor, $correoProveedor);
        $consulta->execute();
        return $consulta;
    }

    // Modificar proveedor.
    public static function modificarProveedor($conexion, $nombreProveedor, $correoProveedor, $idEditar)
    {
        $consulta = $conexion->prepare("UPDATE proveedor SET nombre = ?, correo = ? WHERE id_proveedor = ?");
        $consulta->bind_param("ssi", $nombreProveedor, $correoProveedor, $idEditar);
        $consulta->execute();
        return $consulta;
    }

    // Quitar telefonos anteriores.
    public static function quitarTelefonosAnteriores($conexion, $idEditar)
    {
        $consulta = $conexion->prepare("DELETE FROM proveedor_telefono WHERE id_proveedor = ?");
        $consulta->bind_param("i", $idEditar);
        $consulta->execute();
        return $consulta;
    }

    // Agregar telefono.
    public static function agregarTelefono($conexion, $idEditar, $telefono)
    {
        $consulta = $conexion->prepare("INSERT INTO proveedor_telefono (id_proveedor, telefono) VALUES (?, ?)");
        $consulta->bind_param("is", $idEditar, $telefono);
        $consulta->execute();
        return $consulta;
    }

    // Buscar proveedor para eliminar.
    public static function buscarProveedorParaEliminar($conexion, $idEliminar)
    {
        $consulta = $conexion->prepare("SELECT id_proveedor, nombre, correo FROM proveedor WHERE proveedor.activo=1 AND id_proveedor = ?");
        $consulta->bind_param("i", $idEliminar);
        $consulta->execute();
        return $consulta;
    }

    // Listar proveedores.
    public static function listarProveedores($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT
            p.id_proveedor,
            p.nombre,
            p.correo,
            (SELECT GROUP_CONCAT(t.telefono SEPARATOR ', ') FROM proveedor_telefono AS t WHERE t.id_proveedor = p.id_proveedor) AS telefonos
        FROM proveedor AS p
         WHERE p.activo=1 ORDER BY p.nombre");
    }
}
