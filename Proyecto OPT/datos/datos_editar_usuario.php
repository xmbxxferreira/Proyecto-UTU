<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de modificación de datos personales y permisos de una cuenta existente.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo editar usuario.
class DatosEditarUsuario
{
    // Buscar usuario.
    public static function buscarUsuario($conexion, $cedulaUsuario)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT
                u.cedula,
                u.nombre,
                u.apellido,
                u.correo,
                l.nombre_usuario,
                u.domicilio,
                u.barrio,
                u.genero,
                e.cargo,
                e.horario,
                t.telefono,
                e.permiso
            FROM usuario AS u
            LEFT JOIN login AS l
                ON l.cedula_usuario = u.cedula
            LEFT JOIN usuario_telefono AS t
                ON t.cedula_usuario = u.cedula
            LEFT JOIN empleado AS e
                ON e.cedula_empleado = u.cedula AND e.activo=1
            WHERE u.activo=1 AND u.cedula = ?
            ORDER BY t.telefono
            LIMIT 1");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $cedulaUsuario);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Listar telefonos.
    public static function listarTelefonos($conexion, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("SELECT telefono FROM usuario_telefono WHERE cedula_usuario = ? ORDER BY telefono");
        $consulta->bind_param("s", $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Buscar correo repetido.
    public static function buscarCorreoRepetido($conexion, $datosUsuario, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("SELECT cedula
                FROM usuario
                WHERE usuario.activo=1 AND correo = ?
                    AND cedula <> ?");
        $consulta->bind_param("ss", $datosUsuario["correo"], $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Buscar usuario repetido.
    public static function buscarUsuarioRepetido($conexion, $datosUsuario, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("SELECT cedula_usuario FROM login WHERE login.activo=1 AND nombre_usuario = ? AND cedula_usuario <> ?");
        $consulta->bind_param("ss", $datosUsuario["nombre_usuario"], $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Modificar datos personales.
    public static function modificarDatosPersonales($conexion, $datosUsuario, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("UPDATE usuario
                SET nombre = ?,
                    apellido = ?,
                    correo = ?,
                    domicilio = ?,
                    barrio = ?,
                    genero = ?
                WHERE cedula = ?");
        $consulta->bind_param(
            "sssssss",
            $datosUsuario["nombre"],
            $datosUsuario["apellido"],
            $datosUsuario["correo"],
            $datosUsuario["domicilio"],
            $datosUsuario["barrio"],
            $datosUsuario["genero"],
            $cedulaUsuario
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar nombre usuario.
    public static function modificarNombreUsuario($conexion, $datosUsuario, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("UPDATE login SET nombre_usuario = ? WHERE cedula_usuario = ?");
        $consulta->bind_param("ss", $datosUsuario["nombre_usuario"], $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Quitar telefonos.
    public static function quitarTelefonos($conexion, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("DELETE FROM usuario_telefono
                WHERE cedula_usuario = ?");
        $consulta->bind_param("s", $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Agregar telefono.
    public static function agregarTelefono($conexion, $cedulaUsuario, $telefono)
    {
        $consulta = $conexion->prepare("INSERT INTO usuario_telefono
                    (cedula_usuario, telefono)
                VALUES (?, ?)");
        $consulta->bind_param("ss", $cedulaUsuario, $telefono);
        $consulta->execute();
        return $consulta;
    }

    // Buscar empleado.
    public static function buscarEmpleado($conexion, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("SELECT cedula_empleado
                FROM empleado
                WHERE cedula_empleado = ?");
        $consulta->bind_param("s", $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Quitar empleado.
    public static function quitarEmpleado($conexion, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("UPDATE empleado SET activo=0,fecha_baja=NOW()
                        WHERE cedula_empleado = ?");
        $consulta->bind_param("s", $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Buscar cliente.
    public static function buscarCliente($conexion, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("SELECT cedula_cliente
                    FROM cliente
                    WHERE cliente.activo=1 AND cedula_cliente = ?");
        $consulta->bind_param("s", $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Agregar cliente.
    public static function agregarCliente($conexion, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("INSERT INTO cliente (cedula_cliente)
                        VALUES (?) ON DUPLICATE KEY UPDATE activo=1,fecha_baja=NULL");
        $consulta->bind_param("s", $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Modificar empleado.
    public static function modificarEmpleado($conexion, $cargo, $datosUsuario, $horario, $cedulaUsuario)
    {
        $consulta = $conexion->prepare("UPDATE empleado
                        SET activo=1, fecha_baja=NULL, cargo = ?,
                            permiso = ?,
                            horario = ?
                        WHERE cedula_empleado = ?");
        $consulta->bind_param("ssss", $cargo, $datosUsuario["rol"], $horario, $cedulaUsuario);
        $consulta->execute();
        return $consulta;
    }

    // Agregar empleado.
    public static function agregarEmpleado($conexion, $cedulaUsuario, $cargo, $datosUsuario, $horario)
    {
        $consulta = $conexion->prepare("INSERT INTO empleado
                            (cedula_empleado, cargo, permiso, horario)
                        VALUES (?, ?, ?, ?)");
        $consulta->bind_param("ssss", $cedulaUsuario, $cargo, $datosUsuario["rol"], $horario);
        $consulta->execute();
        return $consulta;
    }
}
