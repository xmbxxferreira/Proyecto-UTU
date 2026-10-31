<?php
// Entradas y salidas manuales con motivo, usuario y lote.
if (!defined("ACCESO_APLICACION")) exit;
require_once __DIR__ . "/inventario.php";
$tituloPanel="Movimientos de stock";$seccionPanel="movimientos";$descripcionPanel="Registrá entradas y ajustes justificados sin perder el historial del lote.";
require dirname(__DIR__) . "/config/panel.php";
if ($_SERVER["REQUEST_METHOD"]==="POST" && verificarFormularioPanel()) {
    $id=(int)($_POST["lote"] ?? 0);$cantidad=$_POST["cantidad"] ?? "";$tipo=$_POST["tipo"] ?? "";$motivo=trim($_POST["motivo"] ?? "");
    if (!preg_match('/^[1-9]\d{0,8}$/',$cantidad) || !in_array($tipo,["Entrada","Salida"],true) || $motivo==="" || mb_strlen($motivo)>200) $errorPanel="Indicá una cantidad entera positiva, el tipo y un motivo de hasta 200 caracteres.";
    elseif (($_POST["confirmar"] ?? "")!=="si") $errorPanel="Confirmá el ajuste de stock.";
    if ($errorPanel==="") {
        $conexion->begin_transaction();
        try {
            $lote=DatosInventario::bloquearLote($conexion,$id);if (!$lote) throw new RuntimeException("El lote no está activo.");
            if ($tipo==="Entrada") DatosInventario::agregarEntrada($conexion,$id,(int)$cantidad);
            else DatosInventario::moverCantidad($conexion,$id,-(int)$cantidad);
            DatosInventario::registrarMovimiento($conexion,$id,null,$tipo,$tipo==="Entrada" ? (int)$cantidad : -(int)$cantidad,$motivo,$cedulaSesion);
            $conexion->commit();terminarPanel("movimientos.php","El movimiento se registró con su motivo.");
        } catch (mysqli_sql_exception $error) {$conexion->rollback();$errorPanel="No se pudo guardar el movimiento.";}
    catch (RuntimeException $error) {$conexion->rollback();$errorPanel=$error->getMessage();}
    }
}
$desde=$_GET["desde"] ?? date("Y-m-01");$hasta=$_GET["hasta"] ?? date("Y-m-d");
if (!fechaValidaPanel($desde) || !fechaValidaPanel($hasta) || $desde>$hasta) {$errorPanel="Revisá el período de consulta.";$movimientos=[];}
else {$consulta=DatosInventario::listarMovimientos($conexion,$desde,$hasta);$movimientos=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();}
$lotes=DatosInventario::listarLotes($conexion)->fetch_all(MYSQLI_ASSOC);
require dirname(__DIR__) . "/vistas/movimientos.php";$conexion->close();
