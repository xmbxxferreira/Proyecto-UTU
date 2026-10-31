<?php
// Las confirmaciones de cambios y los recordatorios usan el mismo registro de avisos.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_avisos.php";
function avisarCambioCita($conexion,$id,$accion)
{
    $cita=DatosAvisos::buscarCita($conexion,$id);
    if (!$cita) return;
    $detalle=$cita["mascota"].": ".date("d/m/Y",strtotime($cita["fecha"]))." a las ".substr($cita["hora"],0,5).". Estado: ".$cita["estatus"].".";
    $evento="cita-".$id."-".$accion."-".bin2hex(random_bytes(8));
    DatosAvisos::crear($conexion,$cita["cedula_cliente"],$evento,"Cita ".$accion,$detalle,"agenda.php");
}

function generarAvisosPendientes($conexion)
{
    global $configuracionApp;
    $consulta=DatosAvisos::citasPorRecordar($conexion,(int)$configuracionApp["aviso_cita_horas"]);
    foreach ($consulta->get_result() as $cita) {
        DatosAvisos::crear($conexion,$cita["cedula_cliente"],"recordatorio-".$cita["id_cita"]."-".$cita["fecha"]."-".$cita["hora"],"Recordatorio de cita","La cita de ".$cita["mascota"]." es el ".date("d/m/Y",strtotime($cita["fecha"]))." a las ".substr($cita["hora"],0,5).".","agenda.php");
    }
    $consulta->close();
    $personal=DatosAvisos::listarPersonal($conexion,["administrador","veterinario","recepcionista","stock"]);
    $consulta=DatosAvisos::lotesPorVencer($conexion,(int)$configuracionApp["aviso_vencimiento_dias"]);
    foreach ($consulta->get_result() as $lote) foreach ($personal as $empleado) {
        DatosAvisos::crear($conexion,$empleado["cedula_empleado"],"vencimiento-".$lote["id_lote_vacuna"]."-".$lote["fecha_vencimiento"],"Vacuna próxima a vencer",$lote["nombre_vacuna"].", lote ".$lote["numero_lote"].", vence el ".date("d/m/Y",strtotime($lote["fecha_vencimiento"])).".","lotes_vacunas.php");
    }
    $consulta->close();
    $personal=DatosAvisos::listarPersonal($conexion,["administrador","recepcionista","stock"]);
    foreach (DatosAvisos::productosBajos($conexion) as $producto) foreach ($personal as $empleado) {
        DatosAvisos::crear($conexion,$empleado["cedula_empleado"],"stock-".$producto["sku"]."-".date("Y-m-d"),"Stock bajo",$producto["nombre"].": quedan ".$producto["stock"]." unidades vendibles. Mínimo: ".$producto["stock_minimo"].".","productos.php");
    }
}
