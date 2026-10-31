<?php
// Recepción registra llegadas. Cada profesional inicia la atención que le corresponde.
if (!defined("ACCESO_APLICACION")) exit;
require dirname(__DIR__) . "/datos/datos_llegadas.php";
require_once __DIR__ . "/avisos.php";
require_once __DIR__ . "/espera.php";
$tituloPanel="Sala de espera";$seccionPanel="llegadas";$descripcionPanel="Registrá la llegada y consultá la fila ordenada por la hora en que llegó cada cliente.";
require dirname(__DIR__) . "/config/panel.php";
$profesionales=DatosLlegadas::profesionales($conexion)->fetch_all(MYSQLI_ASSOC);
// El sondeo solo consulta. Las llegadas y cambios de estado siguen necesitando POST y token.
if (($_GET["sondeo"] ?? "")==="1" && $_SERVER["REQUEST_METHOD"]!=="GET") {
    http_response_code(405);header("Allow: GET");$conexion->close();exit;
}
if ($_SERVER["REQUEST_METHOD"]==="POST" && verificarFormularioPanel()) {
    $accion=$_POST["accion"] ?? "";$id=(int)($_POST["id_cita"] ?? 0);
    $conexion->begin_transaction();
    try {
        if (in_array($accion,["crear_llegada","registrar_llegada"],true)) {
            if (!puedePanel("crear")) throw new RuntimeException("Solo recepción o administración registra llegadas.");
            $profesional=trim($_POST["profesional"] ?? "");$elegido=null;
            foreach ($profesionales as $fila) if ($fila["cedula_empleado"]===$profesional) $elegido=$fila;
            if (!$elegido) throw new RuntimeException("Seleccioná un profesional activo.");
            if ($accion==="crear_llegada") {
                $tipo=$_POST["tipo"] ?? "";$motivo=trim($_POST["motivo"] ?? "");
                if (!in_array($tipo,["consulta","cirugia","guarderia","acicalamiento"],true) || $motivo==="" || mb_strlen($motivo)>200) throw new RuntimeException("Revisá el servicio y el motivo de la atención.");
                if (!esEmpleadoResponsablePanel($profesional,$tipo)) throw new RuntimeException("El profesional no corresponde al tipo de servicio.");
                $id=DatosLlegadas::crearSinTurno($conexion,(int)($_POST["mascota"] ?? 0),$tipo,$profesional,$motivo);
            } else {
                $cita=DatosLlegadas::buscarCita($conexion,$id);
                if (!$cita || !esEmpleadoResponsablePanel($profesional,$cita["tipo_servicio"])) throw new RuntimeException("La cita o el profesional no corresponden.");
                DatosLlegadas::registrarLlegada($conexion,$id,$profesional);
            }
            $cita=DatosAvisos::buscarCita($conexion,$id);
            DatosAvisos::crear($conexion,$profesional,"llegada-".$id,"Llegó un cliente","El cliente de ".$cita["mascota"]." ya está en la sala de espera.","llegadas.php");
            avisarCambioCita($conexion,$id,"con llegada registrada");
        } elseif ($accion==="iniciar_atencion") {
            $cita=DatosLlegadas::buscarCita($conexion,$id);
            if (!$cita || !in_array($cita["tipo_servicio"],tiposServiciosPermitidos($rolPanel),true) || (!in_array($rolPanel,["administrador","recepcionista"],true) && $cita["cedula_profesional"]!==$cedulaSesion)) throw new RuntimeException("La atención corresponde a otro profesional.");
            if (!DatosLlegadas::cambiarEstado($conexion,$id,"En atención")) throw new RuntimeException("La cita ya no está esperando atención.");
        } else throw new RuntimeException("La acción no es válida.");
        $conexion->commit();terminarPanel("llegadas.php","La sala de espera se actualizó.");
    } catch (mysqli_sql_exception $error) { $conexion->rollback();$errorPanel="No se pudo registrar la llegada. Volvé a consultar la fila."; }
    catch (RuntimeException $error) { $conexion->rollback();$errorPanel=$error->getMessage(); }
}
$citas=DatosLlegadas::citasHoy($conexion)->fetch_all(MYSQLI_ASSOC);
if (!in_array($rolPanel,["administrador","recepcionista"],true)) $citas=array_values(array_filter($citas,fn($cita)=>$cita["cedula_profesional"]===$cedulaSesion));
$resumenEspera=resumenEspera($citas);
if (($_GET["sondeo"] ?? "")==="1") {
    // Se reutiliza la misma vista para que botones, permisos y textos no se dupliquen en JavaScript.
    ob_start();require dirname(__DIR__) . "/vistas/partes/tabla_llegadas.php";$html=ob_get_clean();
    header("Content-Type: application/json; charset=utf-8");header("Cache-Control: no-store");
    echo json_encode(["html"=>$html,"hora"=>date("H:i:s")],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $conexion->close();exit;
}
$mascotas=puedePanel("crear") ? DatosLlegadas::mascotas($conexion)->fetch_all(MYSQLI_ASSOC) : [];
require dirname(__DIR__) . "/vistas/llegadas.php";$conexion->close();
