<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de alta conjunta de los datos personales, la cuenta y sus teléfonos.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo agregar usuario.
class DatosAgregarUsuario
{
    // Agregar datos personales.
    public static function agregarDatosPersonales($conexion, $datos)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("INSERT INTO usuario
                        (cedula, nombre, apellido, correo, domicilio, barrio, genero)
                    VALUES (?, ?, ?, ?, ?, ?, ?)");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param(
            "sssssss",
            $datos["cedula"],
            $datos["nombre"],
            $datos["apellido"],
            $datos["correo"],
            $datos["domicilio"],
            $datos["barrio"],
            $datos["genero"]
        );
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Agregar login.
    public static function agregarLogin($conexion, $datos, $contrasenaHash)
    {
        $consulta = $conexion->prepare("INSERT INTO login (cedula_usuario, nombre_usuario, contrasena_hash) VALUES (?, ?, ?)");
        $consulta->bind_param("sss", $datos["cedula"], $datos["nombre_usuario"], $contrasenaHash);
        $consulta->execute();
        return $consulta;
    }

    // Agregar cliente.
    public static function agregarCliente($conexion, $datos)
    {
        $consulta = $conexion->prepare("INSERT INTO cliente (cedula_cliente) VALUES (?)");
        $consulta->bind_param("s", $datos["cedula"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar empleado.
    public static function agregarEmpleado($conexion, $datos)
    {
        $consulta = $conexion->prepare("INSERT INTO empleado (cedula_empleado, cargo, permiso, horario) VALUES (?, ?, ?, ?)");
        $consulta->bind_param("ssss", $datos["cedula"], $datos["cargo"], $datos["rol"], $datos["horario"]);
        $consulta->execute();
        return $consulta;
    }

    // Agregar telefono.
    public static function agregarTelefono($conexion, $datos, $telefono)
    {
        $consulta = $conexion->prepare("INSERT INTO usuario_telefono (cedula_usuario, telefono) VALUES (?, ?)");
        $consulta->bind_param("ss", $datos["cedula"], $telefono);
        $consulta->execute();
        return $consulta;
    }
}
