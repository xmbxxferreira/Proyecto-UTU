<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de listado de cuentas, filtros, permisos y bajas de usuarios.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo panel control.
class DatosPanelControl
{
    // Buscar usuario.
    public static function buscarUsuario($conexion, $cedulaEliminar)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT cedula FROM usuario WHERE usuario.activo=1 AND cedula = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $cedulaEliminar);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Quitar datos dependientes.
    public static function quitarDatosDependientes($conexion, $tabla, $campo, $cedulaEliminar)
    {
        $consulta = $conexion->prepare(($tabla === "usuario_telefono" ? "SELECT cedula_usuario FROM usuario_telefono WHERE cedula_usuario = ?" : "UPDATE " . $tabla . " SET activo=0,fecha_baja=NOW() WHERE " . $campo . " = ?"));
        $consulta->bind_param("s", $cedulaEliminar);
        $consulta->execute();
        return $consulta;
    }

    // Quitar usuario.
    public static function quitarUsuario($conexion, $cedulaEliminar)
    {
        $consulta = $conexion->prepare("UPDATE usuario SET activo=0,fecha_baja=NOW(),version_sesion=version_sesion+1 WHERE cedula = ? AND activo=1");
        $consulta->bind_param("s", $cedulaEliminar);
        $consulta->execute();
        return $consulta;
    }

    // Listar cargos.
    public static function listarCargos($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT DISTINCT cargo FROM empleado WHERE empleado.activo=1 AND cargo<>'' ORDER BY cargo");
    }

    // Listar usuarios.
    public static function listarUsuarios($conexion, $soloClientes = false)
    {
        return $conexion->query("SELECT
            u.cedula,
            u.nombre,
            u.apellido,
            u.correo,
            l.nombre_usuario,
            e.permiso, e.cargo, e.cedula_empleado
        FROM usuario AS u
        INNER JOIN login AS l
            ON l.cedula_usuario = u.cedula
        LEFT JOIN empleado AS e
            ON e.cedula_empleado = u.cedula AND e.activo=1
        WHERE u.activo=1 " . ($soloClientes ? " AND EXISTS (SELECT 1 FROM cliente c WHERE c.cedula_cliente=u.cedula AND c.activo=1) AND e.cedula_empleado IS NULL " : "") . " ORDER BY u.apellido, u.nombre");
    }
}
