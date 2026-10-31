<?php
// Se vuelve a consultar la identidad para aplicar inmediatamente las bajas y los permisos.
if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
class DatosSesion
{
    public static function buscarIdentidad($conexion, $cedula)
    {
        $consulta = $conexion->prepare("SELECT u.cedula, u.nombre, u.apellido, u.version_sesion,
            l.nombre_usuario, COALESCE(e.permiso, 'cliente') AS permiso
            FROM usuario u JOIN login l ON l.cedula_usuario=u.cedula AND l.activo=1
            LEFT JOIN empleado e ON e.cedula_empleado=u.cedula AND e.activo=1
            WHERE u.cedula=? AND u.activo=1 AND (e.cedula_empleado IS NOT NULL OR EXISTS (SELECT 1 FROM cliente cl WHERE cl.cedula_cliente=u.cedula AND cl.activo=1))");
        $consulta->bind_param("s", $cedula);
        $consulta->execute();
        return $consulta;
    }
}
