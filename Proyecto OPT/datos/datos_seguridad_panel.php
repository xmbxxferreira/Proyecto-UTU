<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de reglas y elementos compartidos de la aplicación.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo seguridad panel.
class DatosSeguridadPanel
{
    // Buscar permiso.
    public static function buscarPermiso($conexion, $cedulaSesion)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT permiso, cargo FROM empleado WHERE cedula_empleado = ? AND activo=1");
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

    // Buscar cargo.
    public static function buscarCargo($conexion, $cedula)
    {
        $consulta = $conexion->prepare("SELECT cargo, permiso FROM empleado WHERE cedula_empleado = ? AND activo=1");
        $consulta->bind_param("s", $cedula);
        $consulta->execute();
        return $consulta;
    }

    // Quitar registro.
    public static function quitarRegistro($conexion, $tabla, $campo, $valor)
    {
        $consulta = $conexion->prepare("UPDATE " . $tabla . " SET activo=0,fecha_baja=NOW() WHERE " . $campo . " = ? AND activo=1");
        $consulta->bind_param("s", $valor);
        $consulta->execute();
        return $consulta;
    }
}
