<?php
// El programador llama a este módulo cada minuto. Cada tarea conserva su propia frecuencia.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_tareas.php";
require_once __DIR__ . "/avisos.php";require_once __DIR__ . "/respaldos.php";require_once __DIR__ . "/reportes.php";require_once __DIR__ . "/auditoria.php";
require_once __DIR__ . "/operaciones.php";
function ejecutarTareas($conexion,$forzar=false,&$huboError=false)
{
    global $configuracionApp;
    $huboError=false;
    if (!DatosOperaciones::bloquear($conexion,"tareas",0)) return ["Ya hay otra ejecución de tareas en curso."];
    $resultados=[];
    try {
        foreach (["avisos"=>300,"respaldo_diario"=>86400,"cierre_mensual"=>3600] as $nombre=>$segundos) {
            $ultima=DatosTareas::buscar($conexion,$nombre);
            if (!$forzar && $ultima && $ultima["ultimo_exito"] && time()-strtotime($ultima["ultimo_exito"])<$segundos) continue;
            try {
                if ($nombre==="avisos") {
                    if (!bloquearCambios($conexion)) throw new RuntimeException("Otra operación está guardando datos.");
                    try {generarAvisosPendientes($conexion);} finally {liberarCambios($conexion);}
                    $detalle="Recordatorios, vencimientos y mínimos de stock revisados.";
                }
                elseif ($nombre==="respaldo_diario") {$archivo=crearRespaldo($conexion);respaldarAplicacion();rotarRespaldos();$detalle="Copia diaria de datos, imágenes, aplicación y configuración guardada.";}
                else {
                    // Al comenzar el mes se exporta el mes completo que acaba de finalizar.
                    $mes=date("Y-m",strtotime("first day of last month"));
                    $carpeta=$configuracionApp["directorio_privado"]."/reportes";
                    if ($forzar || !is_file($carpeta."/ventas_".$mes.".xlsx") || !is_file($carpeta."/ventas_".$mes.".pdf")) generarReportesMensuales($conexion,$mes);
                    $detalle="Reportes Excel y PDF del mes ".$mes." disponibles.";
                }
                DatosTareas::registrar($conexion,$nombre,1,$detalle);registrarAuditoria($conexion,"tarea_".$nombre,$detalle);$resultados[]=$detalle;
            } catch (Throwable $error) {
                $huboError=true;
                DatosTareas::registrar($conexion,$nombre,0,"No se completó la tarea. Revisá la configuración, el espacio y los permisos de la carpeta privada.");
                error_log("VetSoft tarea ".$nombre.": ".get_class($error));$resultados[]="No se completó la tarea ".$nombre.".";
            }
        }
    } finally {DatosOperaciones::liberar($conexion,"tareas");}
    return $resultados;
}
