<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: datos generales de los productos, separados de sus lotes.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_productos.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";

$tituloPanel = "Listado de productos";
$seccionPanel = "productos";
$descripcionPanel = "Consultá los productos y su stock, y modificá sus datos generales.";
require_once dirname(__DIR__) . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
// El SKU identifica al producto y se mantiene al modificar sus datos.
// Los lotes y las líneas de factura siguen apuntando a ese mismo producto.
$skuEditar = trim($_POST["sku"] ?? $_GET["editar"] ?? "");
$skuEliminar = trim($_GET["eliminar"] ?? "");
$productoEditar = null;
$productoEliminar = null;
$esNuevo = isset($_GET["nuevo"]) || ($_POST["accion"] ?? "") === "agregar";

if ($esNuevo) {
    $productoEditar = ["sku" => "", "nombre" => "", "precio" => "", "stock_minimo" => 5];
}

if ($skuEditar !== "" && !$esNuevo) {
    $consulta = DatosProductos::buscarProducto($conexion, $skuEditar);

    $productoEditar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

// Conserva el SKU para no romper las relaciones del producto.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "eliminar" && $productoEditar) {
        if (eliminarRegistroPanel("producto", "sku", $skuEditar)) {
            terminarPanel("productos.php", "El producto fue eliminado.");
        }
        $skuEliminar = $skuEditar;
        $productoEliminar = $productoEditar;
        $productoEditar = null;
    } elseif (in_array($accion, ["agregar", "modificar"], true) && $productoEditar) {
        $nombreProducto = trim($_POST["nombre"] ?? "");
        $precioProducto = trim($_POST["precio"] ?? "");
        $minimoProducto = trim($_POST["stock_minimo"] ?? "5");
        $productoEditar["stock_minimo"] = $minimoProducto;
        $productoEditar["nombre"] = $nombreProducto;
        $productoEditar["precio"] = $precioProducto;
        $productoEditar["sku"] = $skuEditar;

        if (!preg_match("/^\d{1,9}$/", $minimoProducto)) {
            $errorPanel = "El stock mínimo debe ser un entero positivo o cero.";
        } elseif ($skuEditar === "" || mb_strlen($skuEditar) > 40) {
            $errorPanel = "Ingresá un SKU de hasta 40 caracteres.";
        } elseif ($nombreProducto === "" || mb_strlen($nombreProducto) > 100) {
            $errorPanel = "El nombre es obligatorio y admite hasta 100 caracteres.";
        } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precioProducto)) {
            $errorPanel = "El precio debe ser positivo o cero y tener como máximo dos decimales.";
        } else {
            $precioProducto = (float) $precioProducto;
            try {
                if ($esNuevo) {
                    $consulta = DatosProductos::agregarProducto($conexion, $nombreProducto, $precioProducto, $skuEditar);
                } else {
                    $consulta = DatosProductos::modificarProducto($conexion, $nombreProducto, $precioProducto, $skuEditar);
                }

                $consulta->close();
                DatosCamposDocumento::guardarMinimo($conexion, $skuEditar, (int) $minimoProducto);
                terminarPanel("productos.php", "El producto se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = "No se pudo guardar el producto. Revisá que el SKU no esté repetido.";
            }
        }
    } else {
        $errorPanel = "El producto seleccionado no existe.";
    }
}

if ($skuEliminar !== "" && !$productoEliminar) {
    $consulta = DatosProductos::buscarProductoParaEliminar($conexion, $skuEliminar);

    $productoEliminar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

// El stock se obtiene de los lotes, sin guardar una cantidad repetida.
$resultado = DatosProductos::listarProductos($conexion);
$listaProductos = [];

while ($producto = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower($producto["sku"] . " " . $producto["nombre"]);
    if ($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) {
        $listaProductos[] = $producto;
    }
}

$hayVentanaPanel = (bool) $productoEditar || (bool) $productoEliminar;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaProductos); $listaProductos = paginarListadoPanel($listaProductos);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
// Las alertas de inventario se consultan en el módulo correspondiente.
require_once dirname(__DIR__) . "/datos/datos_avisos.php";
$alertasModulo=[];
$tituloAlertasModulo="Productos con stock bajo";
foreach (DatosAvisos::productosBajos($conexion) as $productoBajo) $alertasModulo[]=$productoBajo["nombre"].": ".$productoBajo["stock"]." unidades disponibles; mínimo ".$productoBajo["stock_minimo"].".";
require dirname(__DIR__) . "/vistas/productos.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
