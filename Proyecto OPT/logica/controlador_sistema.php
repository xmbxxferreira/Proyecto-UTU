<?php
// El soporte ve el estado técnico sin consultar datos personales ni registros médicos.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_tareas.php";
$tituloPanel="Estado del sistema";$seccionPanel="sistema";$descripcionPanel="Revisá la conexión, los componentes y la ejecución de las tareas programadas.";
require dirname(__DIR__) . "/config/panel.php";
if ($_SERVER["REQUEST_METHOD"]==="POST" && verificarFormularioPanel()) {
    if (($_POST["accion"] ?? "")==="ejecutar_tareas" && $rolPanel==="administrador") {
        require_once __DIR__ . "/tareas.php";$resultados=ejecutarTareas($conexion,true);
        terminarPanel("sistema.php",implode(" ",$resultados));
    }
    elseif (($_POST["accion"] ?? "")==="guardar_establecimiento" && $rolPanel==="administrador") {
        require_once __DIR__ . "/establecimiento.php";
        try {guardarAjustesEstablecimiento(trim($_POST["nombre"] ?? ""),trim($_POST["rut"] ?? ""),$_POST["iva"] ?? "");terminarPanel("sistema.php","Los datos del establecimiento se guardaron.");}
        catch (RuntimeException $error) {$errorPanel=$error->getMessage();}
    }
    elseif (($_POST["accion"] ?? "")==="verificar") {DatosTareas::registrar($conexion,"verificacion_sistema",1,"La base de datos respondió correctamente.");terminarPanel("sistema.php","La conexión respondió correctamente.");}
    else $errorPanel="No tenés permiso para ejecutar esa operación.";
}
$componentes=[];foreach (["mysqli","gd","mbstring","fileinfo","openssl","zip"] as $extension) $componentes[$extension]=extension_loaded($extension);
$tareas=DatosTareas::listar($conexion);$correoConfigurado=$configuracionApp["correo_host"]!=="" && $configuracionApp["correo_remitente"]!=="";
require dirname(__DIR__) . "/vistas/sistema.php";$conexion->close();
