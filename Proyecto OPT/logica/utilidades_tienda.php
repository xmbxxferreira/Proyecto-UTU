<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: reglas y elementos compartidos de la aplicación.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

require_once dirname(__DIR__) . "/datos/datos_utilidades_tienda.php";

// Reglas y ayudas de la tienda de productos y del carrito.
const TIENDA_MAX_UNIDADES = 20;                                   // Máximo de unidades de un mismo producto por compra.
const TIENDA_CARPETA_IMAGENES = __DIR__ . "/../assets/img/productos";
const TIENDA_RUTA_IMAGENES = "assets/img/productos/";

function tiendaMoneda($valor)
{
    return "$" . number_format((float) $valor, 2, ",", ".");
}

// Productos con su stock disponible: suma de los lotes que no están vencidos.

// Cuántas unidades puede llevar una persona: el stock, con un tope por compra.
function tiendaMaximo($stock)
{
    return max(0, min((int) $stock, TIENDA_MAX_UNIDADES));
}

// Cantidad total de unidades en el carrito (para el contador del encabezado).
function tiendaConteoCarrito($conexion, $cedula)
{
    try {
        $sentencia = DatosUtilidadesTienda::contarUnidadesCarrito($conexion, $cedula);

        $total = (int) $sentencia->get_result()->fetch_row()[0];
        $sentencia->close();
        return $total;
    } catch (Throwable $error) {
        return 0; // Si todavía no se creó la tabla del carrito, el sitio sigue funcionando.
    }
}

// Valida y guarda la imagen subida. Devuelve el nombre del archivo, o null si no hay imagen o hay un error.
function tiendaGuardarImagen($archivo, &$error)
{
    if (!$archivo || $archivo["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($archivo["error"] !== UPLOAD_ERR_OK || $archivo["size"] > 2 * 1024 * 1024) {
        $error = "La imagen no se pudo subir. Debe pesar hasta 2 MB.";
        return null;
    }
    $tipos = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo["tmp_name"]);
    if (!isset($tipos[$mime]) || !@getimagesize($archivo["tmp_name"])) {
        $error = "La imagen debe ser un archivo JPG, PNG o WEBP.";
        return null;
    }
    if (!is_dir(TIENDA_CARPETA_IMAGENES) && !mkdir(TIENDA_CARPETA_IMAGENES, 0755, true)) {
        $error = "No se pudo crear la carpeta de imágenes.";
        return null;
    }
    $dimensiones=getimagesize($archivo["tmp_name"]);
    if (!is_uploaded_file($archivo["tmp_name"]) || $dimensiones[0]*$dimensiones[1]>16000000) {
        $error="La imagen es demasiado grande. Usá una versión más pequeña.";return null;
    }
    $imagen=@imagecreatefromstring(file_get_contents($archivo["tmp_name"]));
    if (!$imagen) {$error="No se pudo leer la imagen.";return null;}
    // Un máximo de 1600 píxeles alcanza para la ficha y reduce el espacio utilizado.
    if (max($dimensiones[0],$dimensiones[1])>1600) {
        $escala=1600/max($dimensiones[0],$dimensiones[1]);
        $reducida=imagescale($imagen,max(1,(int)round($dimensiones[0]*$escala)),max(1,(int)round($dimensiones[1]*$escala)));
        imagedestroy($imagen);$imagen=$reducida;
    }
    if (!$imagen) {$error="No se pudo reducir la imagen.";return null;}
    imagepalettetotruecolor($imagen);imagesavealpha($imagen,true);
    $nombre="producto_".bin2hex(random_bytes(8)).".webp";
    $guardada=imagewebp($imagen,TIENDA_CARPETA_IMAGENES."/".$nombre,85);imagedestroy($imagen);
    if (!$guardada) {$error="No se pudo guardar la imagen.";return null;}
    return $nombre;
}

function tiendaBorrarImagen($nombre)
{
    // Solo borra archivos con el nombre que genera la tienda.
    if ($nombre && preg_match('/^producto_[a-f0-9]{16}\.(jpg|png|webp)$/', $nombre)) {
        @unlink(TIENDA_CARPETA_IMAGENES . "/" . $nombre);
    }
}
