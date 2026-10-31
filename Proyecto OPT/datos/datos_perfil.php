<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de actualización de la información de la cuenta que inició sesión.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo perfil.
class DatosPerfil
{
    // Buscar perfil.
    public static function buscarPerfil($conexion, $cedulaSesion)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT
            u.cedula,
            u.nombre,
            u.apellido,
            u.correo,
            u.domicilio,
            u.barrio,
            u.genero,
            l.nombre_usuario,
            t.telefono
        FROM usuario AS u
        INNER JOIN login AS l
            ON l.cedula_usuario = u.cedula
        LEFT JOIN usuario_telefono AS t
            ON t.cedula_usuario = u.cedula
        WHERE u.activo=1 AND u.cedula = ?
        ORDER BY t.telefono
        LIMIT 1");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("s", $cedulaSesion);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Buscar correo repetido.
    public static function buscarCorreoRepetido($conexion, $datosPerfil, $cedulaSesion)
    {
        $consulta = $conexion->prepare("SELECT cedula
                FROM usuario
                WHERE usuario.activo=1 AND correo = ?
                    AND cedula <> ?");
        $consulta->bind_param("ss", $datosPerfil["correo"], $cedulaSesion);
        $consulta->execute();
        return $consulta;
    }

    // Buscar nombre repetido.
    public static function buscarNombreRepetido($conexion, $datosPerfil, $cedulaSesion)
    {
        $consulta = $conexion->prepare("SELECT cedula_usuario
                FROM login
                WHERE login.activo=1 AND nombre_usuario = ?
                    AND cedula_usuario <> ?");
        $consulta->bind_param("ss", $datosPerfil["nombre_usuario"], $cedulaSesion);
        $consulta->execute();
        return $consulta;
    }

    // Buscar contrasena actual.
    public static function buscarContrasenaActual($conexion, $cedulaSesion)
    {
        $consulta = $conexion->prepare("SELECT contrasena_hash
                FROM login
                WHERE login.activo=1 AND cedula_usuario = ?");
        $consulta->bind_param("s", $cedulaSesion);
        $consulta->execute();
        return $consulta;
    }

    // Modificar datos personales.
    public static function modificarDatosPersonales($conexion, $datosPerfil, $cedulaSesion)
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
            $datosPerfil["nombre"],
            $datosPerfil["apellido"],
            $datosPerfil["correo"],
            $datosPerfil["domicilio"],
            $datosPerfil["barrio"],
            $datosPerfil["genero"],
            $cedulaSesion
        );
        $consulta->execute();
        return $consulta;
    }

    // Modificar nombre usuario.
    public static function modificarNombreUsuario($conexion, $datosPerfil, $cedulaSesion)
    {
        $consulta = $conexion->prepare("UPDATE login
                SET nombre_usuario = ?
                WHERE cedula_usuario = ?");
        $consulta->bind_param("ss", $datosPerfil["nombre_usuario"], $cedulaSesion);
        $consulta->execute();
        return $consulta;
    }

    // Quitar telefono anterior.
    public static function quitarTelefonoAnterior($conexion, $cedulaSesion, $telefonoOriginal)
    {
        $consulta = $conexion->prepare("DELETE FROM usuario_telefono
                WHERE cedula_usuario = ? AND telefono = ?");
        $consulta->bind_param("ss", $cedulaSesion, $telefonoOriginal);
        $consulta->execute();
        return $consulta;
    }

    // Agregar telefono.
    public static function buscarTelefono($conexion, $cedulaSesion, $telefono)
    {
        $consulta = $conexion->prepare("SELECT telefono FROM usuario_telefono WHERE cedula_usuario = ? AND telefono = ?");
        $consulta->bind_param("ss", $cedulaSesion, $telefono);
        $consulta->execute();
        return $consulta;
    }

    // Agrega el teléfono después de comprobar que no está repetido.
    public static function agregarTelefono($conexion, $cedulaSesion, $datosPerfil)
    {
        $consulta = $conexion->prepare("INSERT INTO usuario_telefono
                    (cedula_usuario, telefono)
                VALUES (?, ?)");
        $consulta->bind_param("ss", $cedulaSesion, $datosPerfil["telefono"]);
        $consulta->execute();
        return $consulta;
    }

    // Modificar contrasena.
    public static function modificarContrasena($conexion, $contrasenaHash, $cedulaSesion)
    {
        $consulta = $conexion->prepare("UPDATE login
                    SET contrasena_hash = ?
                    WHERE cedula_usuario = ?");
        $consulta->bind_param("ss", $contrasenaHash, $cedulaSesion);
        $consulta->execute();
        return $consulta;
    }
}
