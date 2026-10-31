<?php
// Los respaldos se guardan fuera de la raíz pública e incluyen datos e imágenes de productos.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_respaldos.php";
require_once __DIR__ . "/operaciones.php";
function carpetaRespaldos()
{
    global $configuracionApp;
    if (strlen($configuracionApp["clave_respaldo"])<32) throw new RuntimeException("Configurá y conservá una clave de respaldo de al menos 32 caracteres.");
    $carpeta=$configuracionApp["directorio_privado"]."/respaldos";
    if (!is_dir($carpeta) && !mkdir($carpeta,0700,true)) throw new RuntimeException("No se pudo crear la carpeta privada de respaldos.");
    return $carpeta;
}

function crearRespaldo($conexion)
{
    global $configuracionApp;
    if (!bloquearCambios($conexion)) throw new RuntimeException("Hay cambios en curso. Volvé a intentar el respaldo.");
    try {
    $carpeta=carpetaRespaldos();$copia=DatosRespaldos::leer($conexion);$copia["imagenes"]=[];
    foreach ($copia["tablas"]["producto"] as $producto) {
        $nombre=$producto["imagen"] ?? "";
        if ($nombre!=="" && preg_match('/^producto_[a-f0-9]{16}\.(jpg|png|webp)$/',$nombre)) {
            $ruta=dirname(__DIR__)."/assets/img/productos/".$nombre;
            if (!is_file($ruta)) throw new RuntimeException("Falta una imagen referenciada. Revisá los archivos de productos antes de respaldar.");
            $copia["imagenes"][$nombre]=base64_encode(file_get_contents($ruta));
        }
    }
    $copia["establecimiento"]=["nombre_establecimiento"=>$configuracionApp["nombre_establecimiento"],"rut_establecimiento"=>$configuracionApp["rut_establecimiento"],"iva_tienda"=>$configuracionApp["iva_tienda"]];
    $contenido=json_encode($copia,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $archivo="respaldo_".date("Ymd_His")."_".bin2hex(random_bytes(4)).".json.gz";
    $paquete=json_encode(["contenido"=>base64_encode($contenido),"firma"=>hash_hmac("sha256",$contenido,$configuracionApp["clave_respaldo"])],JSON_THROW_ON_ERROR);
    if (file_put_contents($carpeta."/".$archivo,gzencode($paquete,6),LOCK_EX)===false) throw new RuntimeException("No se pudo guardar el respaldo.");
    return $archivo;
    } finally {liberarCambios($conexion);}
}

function leerRespaldo($ruta)
{
    global $configuracionApp;
    if (!is_file($ruta) || filesize($ruta)>50*1024*1024) throw new RuntimeException("El respaldo no existe o supera 50 MB.");
    $json=@gzdecode(file_get_contents($ruta),100*1024*1024);
    $paquete=$json===false ? null : json_decode($json,true);
    $contenido=is_array($paquete) ? base64_decode($paquete["contenido"] ?? "",true) : false;
    if ($contenido===false || !is_string($paquete["firma"] ?? null) || !hash_equals(hash_hmac("sha256",$contenido,$configuracionApp["clave_respaldo"]),$paquete["firma"])) throw new RuntimeException("La firma del respaldo no coincide. No se modificó la base.");
    $copia=json_decode($contenido,true,64,JSON_THROW_ON_ERROR);
    if (!is_array($copia)) throw new RuntimeException("El respaldo está incompleto.");
    return $copia;
}

function restaurarRespaldo($conexion,$ruta)
{
    global $configuracionApp;
    require_once __DIR__ . "/establecimiento.php";
    if (!bloquearCambios($conexion)) throw new RuntimeException("Hay otra operación guardando datos. Esperá antes de restaurar.");
    $copia=leerRespaldo($ruta);
    // La nueva medición no impide recuperar copias firmadas de la versión anterior.
    $copia=DatosRespaldos::adaptarInicioAtencion($conexion,$copia);
    DatosRespaldos::validar($conexion,$copia);
    $imagenes=[];
    foreach ($copia["imagenes"] ?? [] as $nombre=>$codificado) {
        if (!preg_match('/^producto_[a-f0-9]{16}\.(jpg|png|webp)$/',$nombre)) throw new RuntimeException("El respaldo contiene un nombre de imagen inválido.");
        $bytes=base64_decode($codificado,true);
        $info=$bytes===false ? false : @getimagesizefromstring($bytes);
        if ($bytes===false || strlen($bytes)>2*1024*1024 || !$info || !in_array($info["mime"],["image/jpeg","image/png","image/webp"],true)) throw new RuntimeException("El respaldo contiene una imagen inválida.");
        $imagenes[$nombre]=$bytes;
    }
    // Se conserva un estado previo antes de comenzar la restauración solicitada.
    $previo=crearRespaldo($conexion);$revertir=[];
    $carpeta=dirname(__DIR__)."/assets/img/productos";
    if (!is_dir($carpeta) && !mkdir($carpeta,0755,true)) throw new RuntimeException("No se pudo preparar la carpeta de imágenes.");
    $rutaAjustes=$configuracionApp["directorio_privado"]."/ajustes_establecimiento.php";
    $ajustesAnteriores=is_file($rutaAjustes) ? file_get_contents($rutaAjustes) : null;
    $configuracionAnterior=$configuracionApp;
    $conexion->begin_transaction();
    try {
        DatosRespaldos::escribir($conexion,$copia);
        foreach ($imagenes as $nombre=>$bytes) {
            $destino=$carpeta."/".$nombre;$revertir[$nombre]=is_file($destino) ? file_get_contents($destino) : null;
            if (file_put_contents($destino,$bytes,LOCK_EX)===false) throw new RuntimeException("No se pudo restaurar una imagen.");
        }
        if (isset($copia["establecimiento"])) {
            $ajustes=$copia["establecimiento"];
            guardarAjustesEstablecimiento($ajustes["nombre_establecimiento"] ?? "",$ajustes["rut_establecimiento"] ?? "",$ajustes["iva_tienda"] ?? -1,true);
        }
        $conexion->commit();return $previo;
    } catch (Throwable $error) {
        $conexion->rollback();
        if ($ajustesAnteriores===null) @unlink($rutaAjustes);else file_put_contents($rutaAjustes,$ajustesAnteriores,LOCK_EX);
        $configuracionApp=$configuracionAnterior;
        foreach ($revertir as $nombre=>$anterior) {
            if ($anterior===null) @unlink($carpeta."/".$nombre);else file_put_contents($carpeta."/".$nombre,$anterior,LOCK_EX);
        }
        throw $error;
    }
}

function listarRespaldos()
{
    $archivos=[];
    foreach (glob(carpetaRespaldos()."/respaldo_*.json.gz") ?: [] as $ruta) if (preg_match('/^respaldo_\d{8}_\d{6}_[a-f0-9]{8}\.json\.gz$/',basename($ruta))) $archivos[]=["nombre"=>basename($ruta),"fecha"=>date("d/m/Y H:i",filemtime($ruta)),"bytes"=>filesize($ruta)];
    return array_reverse($archivos);
}

function rutaRespaldoGuardado($nombre)
{
    if (!preg_match('/^respaldo_\d{8}_\d{6}_[a-f0-9]{8}\.json\.gz$/',$nombre)) throw new RuntimeException("Elegí un respaldo de la lista.");
    $ruta=carpetaRespaldos()."/".$nombre;
    if (!is_file($ruta)) throw new RuntimeException("El respaldo no existe.");
    return $ruta;
}

function respaldarAplicacion()
{
    $carpeta=carpetaRespaldos();$ruta=$carpeta."/aplicacion_".date("Ymd_His")."_".bin2hex(random_bytes(4)).".zip";
    $zip=new ZipArchive();if ($zip->open($ruta,ZipArchive::CREATE|ZipArchive::EXCL)!==true) throw new RuntimeException("No se pudo respaldar la aplicación.");
    $raiz=dirname(__DIR__);$archivos=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz,FilesystemIterator::SKIP_DOTS));
    foreach ($archivos as $archivo) if ($archivo->isFile()) {
        $relativa=str_replace("\\","/",substr($archivo->getPathname(),strlen($raiz)+1));
        if (str_starts_with($relativa,"pruebas/") || str_ends_with($relativa,".anterior")) continue;
        $zip->addFile($archivo->getPathname(),$relativa);
    }
    if (!$zip->close()) throw new RuntimeException("No se pudo cerrar la copia de aplicación.");
    return basename($ruta);
}

function rotarRespaldos()
{
    global $configuracionApp;
    $limite=time()-(int)$configuracionApp["dias_respaldos"]*86400;
    $recientes=listarRespaldos();$conservar=$recientes[0]["nombre"] ?? "";
    foreach (glob(carpetaRespaldos()."/*") ?: [] as $ruta) if (is_file($ruta) && basename($ruta)!==$conservar && preg_match('/^(respaldo_\d{8}_\d{6}_[a-f0-9]{8}\.json\.gz|aplicacion_\d{8}_\d{6}_[a-f0-9]{8}\.zip)$/',basename($ruta)) && filemtime($ruta)<$limite) unlink($ruta);
}
