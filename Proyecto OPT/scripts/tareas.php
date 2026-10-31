<?php
// Ejecutar desde cron o desde el Programador de tareas de Windows, nunca desde una URL.
if (PHP_SAPI!=="cli") {http_response_code(403);exit("Solo consola.");}
define("ACCESO_APLICACION",true);
require dirname(__DIR__) . "/config/sesion.php";
require dirname(__DIR__) . "/datos/conexion.php";
require dirname(__DIR__) . "/logica/tareas.php";
$conexion=(new ConexionBaseDatos())->conectar();
foreach (ejecutarTareas($conexion,in_array("--forzar",$argv,true),$huboError) as $resultado) echo $resultado."\n";
$conexion->close();
exit($huboError ? 1 : 0);
