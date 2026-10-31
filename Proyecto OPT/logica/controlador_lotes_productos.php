<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: cantidades, proveedor y fechas de cada lote de inventario.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_lotes_productos.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";
require_once dirname(__DIR__) . "/datos/datos_inventario.php";

$tituloPanel = "Lotes de productos";
$seccionPanel = "lotes_productos";
$descripcionPanel = "Registrá los lotes recibidos y mantené sus cantidades y fechas.";
require_once dirname(__DIR__) . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idSeleccionado = (int) ($_POST["id_lote_producto"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
// Los datos del lote se guardan separados del producto general.
// El proveedor, las cantidades y el vencimiento pueden ser distintos en cada recepción.
$datos = [
    "sku_producto" => "",
    "id_proveedor" => "",
    "numero_lote" => "",
    "cantidad_recibida" => "",
    "cantidad_disponible" => "",
    "fecha_envio" => "", "fecha_envase" => "",
    "fecha_vencimiento" => ""
];
$hayRegistro = false;

// Los selectores muestran solamente registros existentes.
$listaProductos = DatosLotesProductos::listarProductos($conexion)->fetch_all(MYSQLI_ASSOC);
$listaProveedores = DatosLotesProductos::listarProveedores($conexion)->fetch_all(MYSQLI_ASSOC);

// Busca el registro por su clave antes de permitir cambios.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = DatosLotesProductos::buscarLote($conexion, $idSeleccionado);

    $fila = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if ($fila) {
        $datos = $fila;
        $hayRegistro = true;
    } else {
        $errorPanel = "El registro ya no existe.";
    }
}

// Alta, modificación y baja usan POST y verifican el formulario.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    if ($accion === "eliminar" && $hayRegistro) {
        if (eliminarRegistroPanel("lote_producto", "id_lote_producto", $idSeleccionado)) {
            terminarPanel("lotes_productos.php", "El registro se eliminó correctamente.");
        }
    } elseif (in_array($accion, ["agregar", "modificar"], true) && ($esNuevo || $hayRegistro)) {
        foreach (["sku_producto", "id_proveedor", "numero_lote", "cantidad_recibida", "cantidad_disponible", "fecha_envio", "fecha_vencimiento"] as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }

        if (!in_array($datos["sku_producto"], array_map("strval", array_column($listaProductos, "sku")), true)) {
            $errorPanel = "Seleccioná un valor registrado en producto.";
        }
        if (!in_array($datos["id_proveedor"], array_map("strval", array_column($listaProveedores, "id_proveedor")), true)) {
            $errorPanel = "Seleccioná un valor registrado en proveedor.";
        }
        if ($datos["numero_lote"] === "" || mb_strlen($datos["numero_lote"]) > 50) {
            $errorPanel = "Número de lote: completá un valor de hasta 50 caracteres.";
        }
        if (!preg_match('/^\d{1,10}$/', $datos["cantidad_recibida"]) || (float) $datos["cantidad_recibida"] > 2147483647) {
            $errorPanel = "Cantidad recibida: ingresá un número entero positivo o cero.";
        }
        if (!preg_match('/^\d{1,10}$/', $datos["cantidad_disponible"]) || (float) $datos["cantidad_disponible"] > 2147483647) {
            $errorPanel = "Cantidad disponible: ingresá un número entero positivo o cero.";
        }
        if (!fechaValidaPanel($datos["fecha_envio"])) {
            $errorPanel = "Fecha de envío: ingresá un valor válido.";
        }
        if ($datos["fecha_vencimiento"] !== "" && !fechaValidaPanel($datos["fecha_vencimiento"])) {
            $errorPanel = "Vencimiento (opcional): ingresá un valor válido.";
        }
        if ((int) $datos["cantidad_disponible"] > (int) $datos["cantidad_recibida"]) {
            $errorPanel = "La cantidad disponible no puede superar la recibida.";
        }
        if (fechaValidaPanel($datos["fecha_envio"]) && fechaValidaPanel($datos["fecha_vencimiento"]) && $datos["fecha_vencimiento"] < $datos["fecha_envio"]) {
            agregarAdvertenciaPanel("El lote venció antes de la fecha de envío indicada. Revisá las fechas; el registro se puede guardar.");
        }

        $datos["fecha_envase"] = trim($_POST["fecha_envase"] ?? "");
        if ($datos["fecha_envase"] !== "" && (!fechaValidaPanel($datos["fecha_envase"]) || $datos["fecha_envase"] > $datos["fecha_envio"])) $errorPanel = "La fecha de envase debe ser válida y no posterior al envío.";
        if ($errorPanel === "") {
            $datos["fecha_vencimiento"] = $datos["fecha_vencimiento"] === "" ? null : $datos["fecha_vencimiento"];

            try {
                $conexion->begin_transaction();
                $anterior=$esNuevo ? null : DatosInventario::bloquearLote($conexion,$idSeleccionado);
                // Una venta conserva la identidad del lote utilizado en su movimiento.
                if ($anterior && $anterior["sku_producto"]!==$datos["sku_producto"] && DatosInventario::tieneMovimientos($conexion,$idSeleccionado)) throw new RuntimeException("Un lote con movimientos conserva su producto. Registrá otro lote para un producto distinto.");
                if ($anterior && (int)$datos["cantidad_recibida"]<(int)$datos["cantidad_disponible"]+DatosInventario::unidadesVendidasSinReintegrar($conexion,$idSeleccionado)) throw new RuntimeException("La cantidad recibida debe contemplar las unidades disponibles y las vendidas. Revisá el ajuste para conservar los reintegros de facturas.");
                if ($esNuevo) {
                    $consulta = DatosLotesProductos::agregarLote($conexion, $datos);

                } else {
                    $consulta = DatosLotesProductos::modificarLote($conexion, $datos, $idSeleccionado);

                }

                $idGuardado=$esNuevo ? $conexion->insert_id : $idSeleccionado;
                $consulta->close();
                DatosCamposDocumento::guardarEnvase($conexion, $idGuardado, $datos["fecha_envase"]);
                $diferencia=(int)$datos["cantidad_disponible"]-(int)($anterior["cantidad_disponible"] ?? 0);
                if ($diferencia!==0) DatosInventario::registrarMovimiento($conexion,$idGuardado,null,$esNuevo ? "Entrada" : "Ajuste",$diferencia,$esNuevo ? "Recepción inicial del lote" : "Corrección de cantidad desde la ficha del lote",$_SESSION["cedula_usuario"]);
                $conexion->commit();
                if ($datos["fecha_vencimiento"] !== null && $datos["fecha_vencimiento"] < date("Y-m-d")) {
                    agregarAdvertenciaPanel("El lote de producto ya está vencido. Se guardó el registro igualmente.");
                }
                terminarPanel("lotes_productos.php", "El registro se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se pudo guardar. Revisá que los datos no estén repetidos y que sus relaciones existan.";
            } catch (RuntimeException $error) {
                $conexion->rollback();$errorPanel=$error->getMessage();
            }
        }
    } else {
        $errorPanel = "La operación seleccionada no es válida.";
    }
}

// Aplica la búsqueda con el mismo recorrido utilizado en el listado de usuarios.
$listaRegistros = [];
$resultado = DatosLotesProductos::listarLotes($conexion);

while ($fila = $resultado->fetch_assoc()) {
    $datosBusqueda = mb_strtolower(implode(" ", array_map("strval", $fila)));
    if ($textoBusqueda === "" || strpos($datosBusqueda, mb_strtolower($textoBusqueda)) !== false) {
        $listaRegistros[] = $fila;
    }
}

// El vencimiento se informa, pero no impide registrar ni corregir el lote.
if (fechaValidaPanel((string) ($datos["fecha_vencimiento"] ?? "")) && $datos["fecha_vencimiento"] < date("Y-m-d")) {
    agregarAdvertenciaPanel("Este lote ya está vencido. Podés conservar o modificar su registro.");
}
$hayVentanaPanel = $esNuevo || $hayRegistro;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaRegistros); $listaRegistros = paginarListadoPanel($listaRegistros);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/lotes_productos.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
