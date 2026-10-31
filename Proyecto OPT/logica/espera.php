<?php
// Reglas de presentación de la sala de espera. Las consultas permanecen en datos.
if (!defined("ACCESO_APLICACION")) exit;

function resumenEspera($citas)
{
    $esperando=0;$iniciadas=0;$segundos=0;
    foreach ($citas as $cita) {
        if ($cita["hora_llegada"]!==null && $cita["espera_segundos"]!==null && $cita["estado_atencion"]==="Esperando") $esperando++;
        // Solo se promedian atenciones iniciadas con llegada e inicio reales del mismo día.
        // Las fichas antiguas sin ese dato no se presentan como esperas de cero minutos.
        if ($cita["hora_llegada"]===null || $cita["fecha_inicio_atencion"]===null || !in_array($cita["estado_atencion"],["En atención","Finalizado"],true)) continue;
        $llegada=strtotime($cita["fecha"]." ".$cita["hora_llegada"]);
        $inicio=strtotime($cita["fecha_inicio_atencion"]);
        if ($inicio<$llegada || $inicio>time() || substr($cita["fecha_inicio_atencion"],0,10)!==$cita["fecha"]) continue;
        $segundos+=$inicio-$llegada;$iniciadas++;
    }
    return ["esperando"=>$esperando,"medidas"=>$iniciadas,"promedio_minutos"=>$iniciadas ? round($segundos/$iniciadas/60,1) : null];
}

function textoEspera($segundos)
{
    if ($segundos===null) return "Sin medición";
    if ((int)$segundos<60) return "Menos de 1 min";
    return intdiv((int)$segundos,60)." min";
}
