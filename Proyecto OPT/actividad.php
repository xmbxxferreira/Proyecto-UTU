<?php
// Mantener la sesión mientras hay actividad real en un formulario, con un token de la sesión.
define("ACCESO_APLICACION",true);
require __DIR__ . "/config/sesion.php";require __DIR__ . "/datos/conexion.php";
// Comprobar el vencimiento no debe registrar actividad antes de validar el token.
iniciarSesionSegura(false);header("Content-Type: application/json; charset=utf-8");header("Cache-Control: no-store");
if ($_SERVER["REQUEST_METHOD"]!=="POST" || !isset($_SESSION["cedula_usuario"]) || !hash_equals($_SESSION["token_actividad"],$_POST["token"] ?? "")) {http_response_code(401);echo json_encode(["activa"=>false]);exit;}
$conexion=(new ConexionBaseDatos())->conectar();comprobarSesionActual($conexion);$activa=isset($_SESSION["cedula_usuario"]);$conexion->close();
// El sondeo del cliente solo consulta. Escribir o hacer clic sí renueva la actividad.
if ($activa && ($_POST["comprobar"] ?? "")!=="1") $_SESSION["ultima_actividad"]=time();
http_response_code($activa?200:401);echo json_encode(["activa"=>$activa]);
