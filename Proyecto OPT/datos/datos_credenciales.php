<?php
// Credenciales administradas sin mostrar contraseñas ni hashes.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
class DatosCredenciales
{
    public static function listar($conexion, $busqueda)
    {
        $patron = "%" . $busqueda . "%";
        $consulta = $conexion->prepare("SELECT u.cedula,u.nombre,u.apellido,l.nombre_usuario,l.activo AS acceso_activo FROM usuario u LEFT JOIN login l ON l.cedula_usuario=u.cedula WHERE u.activo=1 AND (u.cedula LIKE ? OR u.nombre LIKE ? OR u.apellido LIKE ? OR l.nombre_usuario LIKE ?) ORDER BY u.apellido,u.nombre LIMIT 200");
        $consulta->bind_param("ssss", $patron,$patron,$patron,$patron);
        $consulta->execute(); return $consulta;
    }

    public static function guardar($conexion, $cedula, $nombre, $hash, $activo)
    {
        $consulta = $conexion->prepare("SELECT cedula FROM usuario WHERE cedula=? AND activo=1 FOR UPDATE");
        $consulta->bind_param("s",$cedula); $consulta->execute();
        $existe = $consulta->get_result()->num_rows === 1; $consulta->close();
        if (!$existe) throw new RuntimeException("Seleccioná una cuenta activa.");
        $consulta = $conexion->prepare("SELECT cedula_usuario FROM login WHERE cedula_usuario=?");
        $consulta->bind_param("s", $cedula); $consulta->execute();
        $hayLogin = $consulta->get_result()->num_rows === 1; $consulta->close();
        if (!$hayLogin && $hash === "") throw new RuntimeException("El acceso nuevo necesita una contraseña inicial.");
        if (!$hayLogin) {
            $consulta = $conexion->prepare("INSERT INTO login(cedula_usuario,nombre_usuario,contrasena_hash,activo) VALUES(?,?,?,?)");
            $consulta->bind_param("sssi", $cedula,$nombre,$hash,$activo);
        } elseif ($hash !== "") {
            $consulta = $conexion->prepare("UPDATE login SET nombre_usuario=?,contrasena_hash=?,activo=?,fecha_baja=IF(?=1,NULL,NOW()) WHERE cedula_usuario=?");
            $consulta->bind_param("ssiis", $nombre,$hash,$activo,$activo,$cedula);
        } else {
            $consulta = $conexion->prepare("UPDATE login SET nombre_usuario=?,activo=?,fecha_baja=IF(?=1,NULL,NOW()) WHERE cedula_usuario=?");
            $consulta->bind_param("siis",$nombre,$activo,$activo,$cedula);
        }
        $consulta->execute(); $consulta->close();
    }
}
