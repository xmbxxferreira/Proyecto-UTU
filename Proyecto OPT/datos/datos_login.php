<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de ingreso con nombre de usuario, contraseña y CAPTCHA.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo login.
class DatosLogin
{
    // Buscar usuario por nombre.
    public static function buscarUsuarioPorNombre($conexion, $nombreUsuario)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT
                    l.cedula_usuario,
                    l.nombre_usuario,
                    l.contrasena_hash,
                    u.nombre,
                    u.apellido, u.version_sesion,
                    e.permiso
                FROM login AS l
                INNER JOIN usuario AS u
                    ON u.cedula = l.cedula_usuario
                LEFT JOIN empleado AS e
                    ON e.cedula_empleado = u.cedula AND e.activo=1
                WHERE l.nombre_usuario = ? AND l.activo=1 AND u.activo=1 AND (e.cedula_empleado IS NOT NULL OR EXISTS (SELECT 1 FROM cliente cl WHERE cl.cedula_cliente=u.cedula AND cl.activo=1))");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $nombreUsuario);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }
}
