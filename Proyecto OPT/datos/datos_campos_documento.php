<?php
// Datos agregados por los requerimientos. Se guardan dentro de la operación de su entidad.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
class DatosCamposDocumento
{
    public static function buscarCalles($conexion, $cedula)
    {
        $consulta=$conexion->prepare("SELECT calle1,calle2 FROM usuario WHERE cedula=?");
        $consulta->bind_param("s",$cedula);$consulta->execute();
        $calles=$consulta->get_result()->fetch_assoc();$consulta->close();
        return $calles ?: ["calle1"=>"", "calle2"=>""];
    }

    public static function guardarCalles($conexion, $cedula, $calle1, $calle2)
    {
        $consulta = $conexion->prepare("UPDATE usuario SET calle1=?,calle2=? WHERE cedula=?");
        $consulta->bind_param("sss", $calle1, $calle2, $cedula);
        $consulta->execute(); $consulta->close();
    }

    public static function guardarMinimo($conexion, $sku, $minimo)
    {
        $consulta = $conexion->prepare("UPDATE producto SET stock_minimo=? WHERE sku=? AND activo=1");
        $consulta->bind_param("is", $minimo, $sku);
        $consulta->execute(); $consulta->close();
    }

    public static function guardarEnvase($conexion, $idLote, $fecha)
    {
        $fecha = $fecha === "" ? null : $fecha;
        $consulta = $conexion->prepare("UPDATE lote_producto SET fecha_envase=? WHERE id_lote_producto=? AND activo=1");
        $consulta->bind_param("si", $fecha, $idLote);
        $consulta->execute(); $consulta->close();
    }

    public static function guardarAnsiedad($conexion, $idServicio, $ansioso)
    {
        $consulta = $conexion->prepare("UPDATE s_acicalamiento SET ansioso=? WHERE id_servicio=?");
        $consulta->bind_param("ii", $ansioso, $idServicio);
        $consulta->execute(); $consulta->close();
    }

    public static function cambiarVersionSesion($conexion, $cedula)
    {
        $consulta = $conexion->prepare("UPDATE usuario SET version_sesion=version_sesion+1 WHERE cedula=?");
        $consulta->bind_param("s", $cedula);
        $consulta->execute(); $consulta->close();
    }
}
