<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de validación del registro y creación de la cuenta como cliente.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo registro.
class DatosRegistro
{
    // Buscar datos repetidos.
    public static function buscarDatosRepetidos($conexion, $datosRegistro)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT u.cedula
                FROM usuario AS u
                LEFT JOIN login AS l
                    ON l.cedula_usuario = u.cedula
                WHERE u.activo=1 AND u.cedula = ?
                    OR u.correo = ?
                    OR l.nombre_usuario = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param(
            "sss",
            $datosRegistro["cedula"],
            $datosRegistro["correo"],
            $datosRegistro["nombre_usuario"]
        );
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Agregar datos personales.
    public static function agregarDatosPersonales($conexion, $datosRegistro)
    {
        $consulta = $conexion->prepare("INSERT INTO usuario
                        (cedula, nombre, apellido, correo, domicilio, barrio, genero)
                    VALUES (?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param(
            "sssssss",
            $datosRegistro["cedula"],
            $datosRegistro["nombre"],
            $datosRegistro["apellido"],
            $datosRegistro["correo"],
            $datosRegistro["domicilio"],
            $datosRegistro["barrio"],
            $datosRegistro["genero"]
        );
        $consulta->execute();
        return $consulta;
    }

    // Agregar cliente.
    public static function agregarCliente($conexion, $datosRegistro)
    {
        $consulta = $conexion->prepare("INSERT INTO cliente (cedula_cliente) VALUES (?)");
        $consulta->bind_param("s", $datosRegistro["cedula"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar telefono.
    public static function agregarTelefono($conexion, $datosRegistro)
    {
        $consulta = $conexion->prepare("INSERT INTO usuario_telefono
                        (cedula_usuario, telefono)
                    VALUES (?, ?)");
        $consulta->bind_param("ss", $datosRegistro["cedula"], $datosRegistro["telefono"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar login.
    public static function agregarLogin($conexion, $datosRegistro, $contrasenaHash)
    {
        $consulta = $conexion->prepare("INSERT INTO login
                        (cedula_usuario, nombre_usuario, contrasena_hash)
                    VALUES (?, ?, ?)");
        $consulta->bind_param("sss", $datosRegistro["cedula"], $datosRegistro["nombre_usuario"], $contrasenaHash);
        $consulta->execute();
        return $consulta;
    }
}
