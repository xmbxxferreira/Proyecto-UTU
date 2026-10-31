<?php
// Consulta de bajas y reactivación explícita por el administrador.
if (!defined("ACCESO_APLICACION")) exit;
require dirname(__DIR__) . "/datos/datos_bajas.php";
$tituloPanel="Registros dados de baja";$seccionPanel="bajas";
$descripcionPanel="Los datos y sus relaciones se conservan. Elegí qué registros querés consultar.";
require dirname(__DIR__) . "/config/panel.php";
$entidades=DatosBajas::entidades();$tabla=$_POST["tabla"] ?? $_GET["tabla"] ?? "";
if (!isset($entidades[$tabla])) $tabla="";
$consultaBajas=$tabla!=="";
if ($_SERVER["REQUEST_METHOD"]==="POST" && verificarFormularioPanel()) {
    if (($_POST["confirmar"] ?? "")!=="si") $errorPanel="Confirmá la reactivación.";
    else {
        try { DatosBajas::reactivar($conexion,$tabla,$_POST["id"] ?? ""); terminarPanel("bajas.php?tabla=".urlencode($tabla),"El registro se reactivó sin borrar su historial."); }
        catch (mysqli_sql_exception $error) { $errorPanel="No se pudo reactivar. Revisá sus relaciones."; }
    catch (RuntimeException $error) { $errorPanel=$error->getMessage(); }
    }
}
$registros=$consultaBajas ? DatosBajas::listar($conexion,$tabla)->fetch_all(MYSQLI_ASSOC) : [];
require dirname(__DIR__) . "/vistas/bajas.php";$conexion->close();
