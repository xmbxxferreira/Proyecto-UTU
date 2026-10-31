<?php
// La bitácora no guarda contraseñas, tokens ni el contenido completo de formularios.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
class DatosAuditoria
{
    public static function agregar($conexion, $cedula, $accion, $contenido, $tabla, $registro, $url, $ip)
    {
        $consulta = $conexion->prepare("INSERT INTO bitacora (cedula_usuario,accion,contenido,tabla_registro,id_registro,url,ip) VALUES (?,?,?,?,?,?,?)");
        $consulta->bind_param("sssssss", $cedula, $accion, $contenido, $tabla, $registro, $url, $ip);
        $consulta->execute();
        $consulta->close();
    }

    public static function listar($conexion, $busqueda, $desde, $hasta, $limite = 200)
    {
        $patron = "%" . $busqueda . "%";
        $consulta = $conexion->prepare("SELECT id_log,cedula_usuario,accion,contenido,fecha,url,ip FROM bitacora WHERE fecha>=? AND fecha<DATE_ADD(?,INTERVAL 1 DAY) AND (COALESCE(cedula_usuario,'') LIKE ? OR accion LIKE ? OR contenido LIKE ?) ORDER BY id_log DESC LIMIT ?");
        $consulta->bind_param("sssssi", $desde, $hasta, $patron, $patron, $patron, $limite);
        $consulta->execute();
        return $consulta;
    }
}
