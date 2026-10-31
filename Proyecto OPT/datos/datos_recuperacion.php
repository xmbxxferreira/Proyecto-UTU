<?php
// En la base solo se conserva el hash del enlace, no el token enviado por correo.
if (!defined("ACCESO_APLICACION")) exit;
class DatosRecuperacion
{
    public static function buscarCuenta($conexion,$correo)
    {
        $consulta=$conexion->prepare("SELECT u.cedula,u.correo FROM usuario u JOIN login l ON l.cedula_usuario=u.cedula WHERE u.correo=? AND u.activo=1 AND l.activo=1");
        $consulta->bind_param("s",$correo);$consulta->execute();$fila=$consulta->get_result()->fetch_assoc();$consulta->close();return $fila;
    }

    public static function solicitudesRecientes($conexion,$cedula)
    {
        $consulta=$conexion->prepare("SELECT COUNT(*) FROM recuperacion_clave WHERE cedula_usuario=? AND creado>DATE_SUB(NOW(),INTERVAL 15 MINUTE)");
        $consulta->bind_param("s",$cedula);$consulta->execute();$cantidad=(int)$consulta->get_result()->fetch_row()[0];$consulta->close();return $cantidad;
    }

    public static function crearSolicitud($conexion,$cedula,$hash)
    {
        $consulta=$conexion->prepare("UPDATE recuperacion_clave SET usado=1 WHERE cedula_usuario=? AND usado=0");
        $consulta->bind_param("s",$cedula);$consulta->execute();$consulta->close();
        $consulta=$conexion->prepare("INSERT INTO recuperacion_clave(cedula_usuario,token_hash,vence) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 15 MINUTE))");
        $consulta->bind_param("ss",$cedula,$hash);$consulta->execute();$consulta->close();
    }

    public static function consumir($conexion,$token,$hashClave)
    {
        $hash=hash("sha256",$token);
        $consulta=$conexion->prepare("SELECT r.id_recuperacion,r.cedula_usuario FROM recuperacion_clave r JOIN usuario u ON u.cedula=r.cedula_usuario JOIN login l ON l.cedula_usuario=u.cedula WHERE r.token_hash=? AND r.usado=0 AND r.vence>NOW() AND u.activo=1 AND l.activo=1 FOR UPDATE");
        $consulta->bind_param("s",$hash);$consulta->execute();$fila=$consulta->get_result()->fetch_assoc();$consulta->close();
        if (!$fila) throw new RuntimeException("El enlace venció o ya fue utilizado. Solicitá uno nuevo.");
        $cedula=$fila["cedula_usuario"];
        $consulta=$conexion->prepare("UPDATE login SET contrasena_hash=? WHERE cedula_usuario=? AND activo=1");
        $consulta->bind_param("ss",$hashClave,$cedula);$consulta->execute();$consulta->close();
        $consulta=$conexion->prepare("UPDATE usuario SET version_sesion=version_sesion+1 WHERE cedula=?");
        $consulta->bind_param("s",$cedula);$consulta->execute();$consulta->close();
        $consulta=$conexion->prepare("UPDATE recuperacion_clave SET usado=1 WHERE cedula_usuario=?");
        $consulta->bind_param("s",$cedula);$consulta->execute();$consulta->close();return $cedula;
    }
}
