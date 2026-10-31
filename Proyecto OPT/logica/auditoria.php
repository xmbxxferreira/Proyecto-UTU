<?php
// Las páginas informan la acción y las claves, sin copiar datos privados del formulario.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
require_once dirname(__DIR__) . "/datos/datos_auditoria.php";
function registrarAuditoria($conexion, $accion, $contenido, $tabla = "", $registro = "", $cedula = null)
{
    $cedula = $cedula ?? ($_SESSION["cedula_usuario"] ?? null);
    $url = mb_substr(parse_url($_SERVER["REQUEST_URI"] ?? "consola", PHP_URL_PATH) ?: "consola", 0, 512);
    $ip = mb_substr($_SERVER["REMOTE_ADDR"] ?? "consola", 0, 45);
    DatosAuditoria::agregar($conexion, $cedula, mb_substr($accion,0,60), mb_substr($contenido,0,1000), $tabla, (string) $registro, $url, $ip);
}
