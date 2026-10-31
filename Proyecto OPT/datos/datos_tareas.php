<?php
// Fechas de las tareas para no repetir respaldos o cierres en cada ejecución del programador.
if (!defined("ACCESO_APLICACION")) exit;
class DatosTareas
{
    public static function buscar($conexion,$nombre)
    {
        $consulta=$conexion->prepare("SELECT * FROM tarea_programada WHERE nombre=?");
        $consulta->bind_param("s",$nombre);$consulta->execute();$fila=$consulta->get_result()->fetch_assoc();$consulta->close();return $fila;
    }

    public static function registrar($conexion,$nombre,$exito,$detalle)
    {
        $estado=$exito?"Correcto":"Error";
        $consulta=$conexion->prepare("INSERT INTO tarea_programada(nombre,ultima_ejecucion,ultimo_exito,estado,detalle) VALUES(?,NOW(),IF(?=1,NOW(),NULL),?,?) ON DUPLICATE KEY UPDATE ultima_ejecucion=NOW(),ultimo_exito=IF(?=1,NOW(),ultimo_exito),estado=VALUES(estado),detalle=VALUES(detalle)");
        $consulta->bind_param("sissi",$nombre,$exito,$estado,$detalle,$exito);$consulta->execute();$consulta->close();
    }

    public static function listar($conexion)
    {
        return $conexion->query("SELECT * FROM tarea_programada ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
    }
}
