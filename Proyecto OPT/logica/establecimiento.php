<?php
// Solo se escriben ajustes del establecimiento, nunca código o claves enviados por un formulario.
if (!defined("ACCESO_APLICACION")) exit;
function guardarAjustesEstablecimiento($nombre,$rut,$iva,$permitirRutVacio=false)
{
    global $configuracionApp;
    if (trim($nombre)==="" || mb_strlen($nombre)>100 || (!preg_match('/^\d{12}$/',$rut) && !($permitirRutVacio && $rut==="")) || !is_numeric($iva) || (float)$iva<0 || (float)$iva>100) throw new RuntimeException("Revisá el nombre, el RUT de 12 dígitos y el IVA incluido entre 0 y 100.");
    $valores=["nombre_establecimiento"=>trim($nombre),"rut_establecimiento"=>$rut,"iva_tienda"=>round((float)$iva,2)];
    $carpeta=$configuracionApp["directorio_privado"];if (!is_dir($carpeta)) mkdir($carpeta,0700,true);
    $contenido="<?php\nif (!defined('ACCESO_APLICACION')) { http_response_code(403); exit; }\nreturn ".var_export($valores,true).";\n";
    if (file_put_contents($carpeta."/ajustes_establecimiento.php",$contenido,LOCK_EX)===false) throw new RuntimeException("No se pudieron guardar los datos del establecimiento.");
    $configuracionApp=array_replace($configuracionApp,$valores);
}
