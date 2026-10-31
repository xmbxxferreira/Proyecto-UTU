<?php
// El monitor consulta únicamente si la aplicación puede conectarse.
define("ACCESO_APLICACION",true);
require __DIR__ . "/datos/conexion.php";
$conexion=(new ConexionBaseDatos())->conectar();$conexion->query("SELECT 1");$conexion->close();
header("Content-Type: application/json; charset=utf-8");header("Cache-Control: no-store");echo json_encode(["estado"=>"disponible"]);
