<?php
// El reemplazo de datos exige confirmación escrita, token y permiso de administrador.
if (!defined("ACCESO_APLICACION")) exit;
require_once __DIR__ . "/respaldos.php";
$tituloPanel="Respaldos y restauración";$seccionPanel="respaldos";$descripcionPanel="Generá una copia o restaurá un respaldo firmado de esta versión.";
require dirname(__DIR__) . "/config/panel.php";
if (isset($_GET["descargar"])) {
    try {
        $ruta=rutaRespaldoGuardado($_GET["descargar"]);registrarAuditoria($conexion,"descargar_respaldo","Se descargó una copia de los datos.");
        header("Content-Type: application/gzip");header('Content-Disposition: attachment; filename="'.basename($ruta).'"');header("Cache-Control: no-store");readfile($ruta);exit;
    } catch (RuntimeException $error) {$errorPanel=$error->getMessage();}
}
if ($_SERVER["REQUEST_METHOD"]==="POST" && verificarFormularioPanel()) {
    try {
        if (($_POST["accion"] ?? "")==="crear_respaldo") {
            $nombre=crearRespaldo($conexion);terminarPanel("respaldos.php","Respaldo generado: ".$nombre);
        } elseif (($_POST["accion"] ?? "")==="restaurar") {
            if (($_POST["confirmacion"] ?? "")!=="RESTAURAR") throw new RuntimeException("Escribí RESTAURAR para confirmar el reemplazo de datos.");
            if (!empty($_FILES["archivo"]["name"])) {
                if ($_FILES["archivo"]["error"]!==UPLOAD_ERR_OK || !is_uploaded_file($_FILES["archivo"]["tmp_name"])) throw new RuntimeException("No se pudo recibir el archivo de respaldo.");
                $ruta=$_FILES["archivo"]["tmp_name"];
            } else $ruta=rutaRespaldoGuardado($_POST["respaldo"] ?? "");
            $anterior=restaurarRespaldo($conexion,$ruta);registrarAuditoria($conexion,"restaurar_respaldo","Se restauraron datos e imágenes. Copia previa: ".$anterior);
            vaciarSesionActual("La restauración terminó. Todas las sesiones se cerraron. Ingresá nuevamente.");header("Location: login.php");exit;
        } else throw new RuntimeException("La operación no es válida.");
    } catch (Throwable $error) {$errorPanel=get_class($error)===RuntimeException::class ? $error->getMessage() : "No se completó el respaldo o la restauración. Se conservaron las relaciones de la base.";}
}
try {$respaldos=listarRespaldos();} catch (RuntimeException $error) {$respaldos=[];$errorPanel=$error->getMessage();}
require dirname(__DIR__) . "/vistas/respaldos.php";$conexion->close();
