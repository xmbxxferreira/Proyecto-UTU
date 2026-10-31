<?php
// Bloqueos de la base compartidos por los formularios y el mantenimiento.
if (!defined("ACCESO_APLICACION")) exit;
class DatosOperaciones
{
    public static function bloquear($conexion,$nombre,$espera)
    {
        // El nombre lo define la lógica del sistema, no un campo del formulario.
        $consulta=$conexion->prepare("SELECT GET_LOCK(CONCAT(DATABASE(),':',?),?)");
        $consulta->bind_param("si",$nombre,$espera);$consulta->execute();
        $bloqueado=(int)$consulta->get_result()->fetch_row()[0]===1;$consulta->close();
        return $bloqueado;
    }

    public static function liberar($conexion,$nombre)
    {
        $consulta=$conexion->prepare("SELECT RELEASE_LOCK(CONCAT(DATABASE(),':',?))");
        $consulta->bind_param("s",$nombre);$consulta->execute();$consulta->close();
    }
}
