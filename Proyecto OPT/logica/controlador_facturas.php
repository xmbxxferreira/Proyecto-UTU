<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: facturas y líneas correspondientes a productos o servicios del cliente.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_facturas.php";
require_once __DIR__ . "/inventario.php";

$tituloPanel = "Listado de facturas";
$seccionPanel = "facturas";
$descripcionPanel = "Registrá las facturas y sus líneas de productos o servicios.";
require_once dirname(__DIR__) . "/config/panel.php";

$numeroFactura = (int) ($_POST["num_factura"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar_factura" : "guardar_factura");
$esNuevo = isset($_GET["nuevo"]) || in_array($accion, ["agregar_factura", "previsualizar_factura", "preparar_factura"], true);
$vistaPreviaFactura = false;
$vistaPreviaLinea = false;
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$datos = ["cedula_cliente" => "", "nombre_veterinaria" => "Clínica Veterinaria Sienra", "fecha_factura" => date("Y-m-d"), "rut" => $configuracionApp["rut_establecimiento"], "hora" => date("H:i"), "metodo_pago" => "", "cuotas" => "1", "estado_pago" => "Pagado"];
$hayFactura = false;
if ($esNuevo && $_SERVER["REQUEST_METHOD"] === "GET") {
    $datos["cedula_cliente"] = trim($_GET["cliente"] ?? "");
}

if ($numeroFactura > 0 && !$esNuevo) {
    $consulta = DatosFacturas::buscarFactura($conexion, $numeroFactura);

    $factura = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if ($factura) {
        $datos = $factura;
        $hayFactura = true;
    } else {
        $errorPanel = "La factura ya no existe.";
    }
}

// Comprueba que cada línea tenga un producto o un servicio, pero no ambos.
// Cada línea debe indicar un producto o un servicio, pero no los dos a la vez.
// La función comprueba también cantidad, precio, IVA y pertenencia del servicio.
function leerLineaFactura($cedulaCliente)
{
    global $conexion, $errorPanel, $datos;

    $linea = [
        "sku_producto" => trim($_POST["sku_producto"] ?? ""),
        "id_servicio" => trim($_POST["id_servicio"] ?? ""),
        "cantidad" => trim($_POST["cantidad"] ?? ""),
        "detalle" => trim($_POST["detalle"] ?? ""),
        "precio_unitario" => trim($_POST["precio_unitario"] ?? ""),
        "iva" => trim($_POST["iva"] ?? ""),
        "metodo_pago" => trim($_POST["metodo_pago_linea"] ?? $datos["metodo_pago"]),
        "cuotas" => trim($_POST["cuotas_linea"] ?? $datos["cuotas"])
    ];

    if (($linea["sku_producto"] === "") === ($linea["id_servicio"] === "")) {
        $errorPanel = "Seleccioná solo un producto o solo un servicio por línea.";
    } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $linea["cantidad"]) || (float) $linea["cantidad"] <= 0 || !preg_match('/^\d{1,8}(\.\d{1,4})?$/', $linea["precio_unitario"]) || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $linea["iva"]) || (float) $linea["iva"] > 100) {
        $errorPanel = "Revisá la cantidad, el precio y el IVA porcentual (entre 0 y 100).";
    } elseif ($linea["detalle"] === "" || mb_strlen($linea["detalle"]) > 200) {
        $errorPanel = "Completá la descripción de la línea con hasta 200 caracteres.";
    } elseif ($linea["id_servicio"] !== "") {
        $consulta = DatosFacturas::buscarServicioFacturable($conexion, $linea, $cedulaCliente);

        if ($consulta->get_result()->num_rows !== 1 || (float) $linea["cantidad"] !== 1.0) {
            $errorPanel = "El servicio debe estar finalizado, pertenecer al cliente y tener cantidad 1.";
        }
        $consulta->close();
        // Al editar se excluye la propia línea de la búsqueda de servicios ya facturados.
        // Así se impide repetir el servicio sin bloquear la modificación de su línea actual.
        $idDetalleActual = (int) ($_POST["id_detalle"] ?? 0);
        $consulta = DatosFacturas::buscarServicioYaFacturado($conexion, $linea, $idDetalleActual);

        if ($consulta->get_result()->num_rows > 0) {
            $errorPanel = "Este servicio ya está facturado. Seleccioná otro servicio pendiente.";
        }
        $consulta->close();
    } else {
        $consulta = DatosFacturas::buscarProducto($conexion, $linea);

        if ($consulta->get_result()->num_rows !== 1) {
            $errorPanel = "Seleccioná un producto registrado.";
        }
        $consulta->close();
    }

    if ($linea["metodo_pago"] === "" || mb_strlen($linea["metodo_pago"])>30 || !preg_match('/^[1-9]\d{0,8}$/',$linea["cuotas"])) $errorPanel="Revisá el método de pago y las cuotas de la línea.";
    if ($linea["sku_producto"]!=="" && floor((float)$linea["cantidad"])!=(float)$linea["cantidad"]) $errorPanel="Los productos se registran en unidades enteras.";
    // El total se calcula en PHP con cantidad, precio e IVA.
    // No se confía en un importe total escrito manualmente en el navegador.
    $linea["total_linea"] = round((float) $linea["cantidad"] * (float) $linea["precio_unitario"] * (1 + (float) $linea["iva"] / 100), 2);
    if ($linea["total_linea"] > 9999999999.99) {
        $errorPanel = "El total de la línea supera el tamaño permitido.";
    }
    $linea["sku_producto"] = $linea["sku_producto"] === "" ? null : $linea["sku_producto"];
    $linea["id_servicio"] = $linea["id_servicio"] === "" ? null : $linea["id_servicio"];
    return $linea;
}

function guardarLineaFactura($numeroFactura, $linea, $idDetalle = 0)
{
    global $conexion;
    // Bloquear la factura mantiene juntas sus líneas y evita una modificación concurrente.
    DatosInventario::bloquearFactura($conexion, $numeroFactura);
    DatosInventario::comprobarDuplicado($conexion, $numeroFactura, $idDetalle, $linea["sku_producto"], $linea["id_servicio"]);
    if ($idDetalle > 0) reintegrarStockLinea($conexion, $idDetalle);
    if ($idDetalle === 0) {
        $consulta = DatosFacturas::agregarLinea($conexion, $linea, $numeroFactura);
        $idDetalle = $conexion->insert_id;
    } else {
        $consulta = DatosFacturas::modificarLinea($conexion, $linea, $numeroFactura, $idDetalle);
    }
    $consulta->close();
    DatosInventario::guardarPagoLinea($conexion, $idDetalle, $linea["metodo_pago"], (int) $linea["cuotas"]);
    descontarStockLinea($conexion, $idDetalle, $linea["sku_producto"], $linea["cantidad"]);
}

function darBajaLineaFactura($numeroFactura, $idDetalle)
{
    global $conexion, $errorPanel;
    $conexion->begin_transaction();
    try {
        DatosInventario::bloquearFactura($conexion, $numeroFactura);
        reintegrarStockLinea($conexion, $idDetalle);
        if (!eliminarRegistroPanel("detalle_factura", "id_detalle", $idDetalle)) throw new RuntimeException("La línea ya no está activa.");
        $conexion->commit(); return true;
    } catch (Throwable $error) {
        $conexion->rollback();
        $errorPanel=get_class($error)===RuntimeException::class ? $error->getMessage() : "No se pudo dar de baja la línea.";
        return false;
    }
}

// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && ($esNuevo || $hayFactura)) {
    if ($accion === "eliminar_factura") {
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirmá que querés eliminar la factura completa.";
        } else {
            // Los cambios relacionados comienzan como una única operación.
            // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
            $conexion->begin_transaction();
            try {
                DatosInventario::bloquearFactura($conexion, $numeroFactura);
                foreach (DatosInventario::lineasFactura($conexion,$numeroFactura) as $lineaBaja) reintegrarStockLinea($conexion,(int)$lineaBaja["id_detalle"]);
                $consulta = DatosFacturas::quitarLineasFactura($conexion, $numeroFactura);

                $consulta->close();
                $consulta = DatosFacturas::quitarFactura($conexion, $numeroFactura);

                $hayBaja = $consulta->affected_rows === 1;
                $consulta->close();
                if ($hayBaja) {
                    // Solo después de guardar correctamente todas las partes se confirma la operación.
                    // Esto deja juntas las filas que deben representar un mismo registro.
                    $conexion->commit();
                    terminarPanel("facturas.php", "La factura se dio de baja. Se conservó su historial y se reintegró el stock descontado.");
                }
                // Ante un error se revierten los cambios de esta operación.
                // No se dejan teléfonos, detalles o credenciales guardados a medias.
                $conexion->rollback();
                $errorPanel = "La factura ya no existe.";
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se pudo eliminar la factura.";
            } catch (RuntimeException $error) {
                $conexion->rollback();$errorPanel=$error->getMessage();
            }
        }
    } elseif (in_array($accion, ["agregar_factura", "guardar_factura", "previsualizar_factura", "preparar_factura"], true)) {
        foreach (["cedula_cliente", "nombre_veterinaria", "fecha_factura", "rut", "hora", "metodo_pago", "cuotas", "estado_pago"] as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }
        if ($datos["nombre_veterinaria"] === "" || mb_strlen($datos["nombre_veterinaria"]) > 100 || !preg_match('/^\d{12}$/', $datos["rut"]) || $datos["metodo_pago"] === "" || mb_strlen($datos["metodo_pago"]) > 30 || !preg_match('/^[1-9]\d{0,8}$/', $datos["cuotas"])) {
            $errorPanel = "Revisá el establecimiento, el RUT de 12 dígitos, el método de pago y las cuotas.";
        } elseif (!fechaValidaPanel($datos["fecha_factura"]) || !fechaValidaPanel($datos["hora"], "H:i")) {
            $errorPanel = "Ingresá una fecha y una hora válidas.";
        } elseif ($datos["fecha_factura"] . " " . $datos["hora"] > date("Y-m-d H:i")) {
            $errorPanel = "La fecha y hora de una factura emitida no pueden ser futuras.";
        }
        if (!in_array($datos["estado_pago"],["Pendiente","Pagado","Registrado"],true)) $errorPanel="Seleccioná un estado de pago válido.";
        $consulta = DatosFacturas::buscarCliente($conexion, $datos);

        if ($consulta->get_result()->num_rows !== 1) {
            $errorPanel = "Seleccioná un cliente registrado.";
        }
        $consulta->close();

        // Un cambio de cliente debe seguir siendo compatible con los servicios facturados.
        if (!$esNuevo) {
            $consulta = DatosFacturas::buscarServiciosDeOtroCliente($conexion, $numeroFactura, $datos);

            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "El cliente debe coincidir con los servicios incluidos en la factura.";
            }
            $consulta->close();
        }
        if ($esNuevo) {
            $primeraLinea = leerLineaFactura($datos["cedula_cliente"]);
        }

        if ($errorPanel === "" && $accion === "previsualizar_factura") {
            $vistaPreviaFactura = true;
        } elseif ($errorPanel === "" && $accion !== "preparar_factura") {
            // La factura nueva y su primera línea se guardan juntas.
            $conexion->begin_transaction();
            try {
                if ($esNuevo) {
                    $consulta = DatosFacturas::agregarFactura($conexion, $datos);

                } else {
                    $consulta = DatosFacturas::modificarFactura($conexion, $datos, $numeroFactura);

                }

                if ($esNuevo) {
                    $numeroFactura = $conexion->insert_id;
                    guardarLineaFactura($numeroFactura, $primeraLinea);
                }
                $consulta->close();
                DatosFacturas::guardarEstadoPago($conexion,$numeroFactura,$datos["estado_pago"]);
                $conexion->commit();
                terminarPanel("facturas.php?editar=" . $numeroFactura, "La factura se guardó correctamente.");
            } catch (Throwable $error) {
                $conexion->rollback();
                $errorPanel = get_class($error)===RuntimeException::class ? $error->getMessage() : "No se guardó la factura. Revisá sus relaciones y que el servicio no esté facturado.";
            }
        }
    } elseif (in_array($accion, ["guardar_linea", "eliminar_linea", "previsualizar_linea", "preparar_linea"], true) && $hayFactura) {
        $idDetalle = (int) ($_POST["id_detalle"] ?? 0);
        $hayLinea = $idDetalle === 0;
        if ($idDetalle > 0) {
            $consulta = DatosFacturas::buscarLineaDeFactura($conexion, $idDetalle, $numeroFactura);

            $hayLinea = $consulta->get_result()->num_rows === 1;
            $consulta->close();
        }
        if (!$hayLinea) {
            $errorPanel = "La línea seleccionada no pertenece a esta factura.";
        } elseif ($accion === "eliminar_linea" && $idDetalle > 0) {
            $consulta = DatosFacturas::contarLineasFactura($conexion, $numeroFactura);

            $cantidad = (int) $consulta->get_result()->fetch_assoc()["cantidad"];
            $consulta->close();
            if (($_POST["confirmar"] ?? "") !== "si") {
                $errorPanel = "Confirmá la baja de la línea.";
            } elseif ($cantidad <= 1) {
                $errorPanel = "La factura debe conservar al menos una línea. Para una baja completa, eliminá la factura.";
            } elseif (darBajaLineaFactura($numeroFactura, $idDetalle)) {
                terminarPanel("facturas.php?editar=" . $numeroFactura, "La línea se eliminó correctamente.");
            }
        } elseif (in_array($accion, ["guardar_linea", "previsualizar_linea", "preparar_linea"], true)) {
            $linea = leerLineaFactura($datos["cedula_cliente"]);
            if ($errorPanel === "" && $accion === "previsualizar_linea") {
                $vistaPreviaLinea = true;
            } elseif ($errorPanel === "" && $accion === "guardar_linea") {
                $conexion->begin_transaction();
                try {
                    guardarLineaFactura($numeroFactura, $linea, $idDetalle);
                    $conexion->commit();
                    terminarPanel("facturas.php?editar=" . $numeroFactura, "La línea se guardó correctamente.");
                } catch (Throwable $error) {
                    $conexion->rollback();
                    $errorPanel = get_class($error)===RuntimeException::class ? $error->getMessage() : "No se guardó la línea. Revisá el producto o el servicio.";
                }
            }
        }
    }
}

$listaFacturas = [];
$resultado = DatosFacturas::listarFacturas($conexion);
while ($fila = $resultado->fetch_assoc()) {
    if ($textoBusqueda === "" || strpos(mb_strtolower(implode(" ", array_map("strval", $fila))), mb_strtolower($textoBusqueda)) !== false) {
        $listaFacturas[] = $fila;
    }
}
// El detalle se consulta como ficha; solo una línea se edita a la vez.
$listaClientes = DatosFacturas::listarClientes($conexion)->fetch_all(MYSQLI_ASSOC);
$lineas = [];
if ($hayFactura) {
    $consulta = DatosFacturas::listarLineas($conexion, $numeroFactura);

    $lineas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();
}
$idLineaVista = (int) ($_POST["id_detalle"] ?? $_GET["linea"] ?? 0);
$editarLinea = isset($_GET["linea"]) || in_array($accion, ["guardar_linea", "previsualizar_linea", "preparar_linea"], true);
$modificarDatosFactura = isset($_GET["datos"]) || ($_SERVER["REQUEST_METHOD"] === "POST" && $accion === "guardar_factura");
$lineaFormulario = ["id_detalle" => 0, "sku_producto" => "", "id_servicio" => "", "cantidad" => "1", "detalle" => "", "precio_unitario" => "", "iva" => "", "total_linea" => 0];
foreach ($lineas as $lineaGuardada) {
    if ((int) $lineaGuardada["id_detalle"] === $idLineaVista) {
        $lineaFormulario = $lineaGuardada;
    }
}
if ($idLineaVista > 0 && (int) $lineaFormulario["id_detalle"] === 0) {
    $errorPanel = "La línea no pertenece a esta factura.";
    $editarLinea = false;
}
$tipoLineaSeleccionada = $_GET["tipo_linea"] ?? ($lineaFormulario["id_servicio"] ? "servicio" : ($lineaFormulario["sku_producto"] ? "producto" : ""));
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($esNuevo || $editarLinea)) {
    foreach (["sku_producto", "id_servicio", "cantidad", "detalle", "precio_unitario", "iva"] as $campo) {
        $lineaFormulario[$campo] = $_POST[$campo] ?? "";
    }
    $lineaFormulario["id_detalle"] = $idLineaVista;
    $lineaFormulario["metodo_pago"]=$_POST["metodo_pago_linea"] ?? $datos["metodo_pago"];
    $lineaFormulario["cuotas"]=$_POST["cuotas_linea"] ?? $datos["cuotas"];
    $tipoLineaSeleccionada = $lineaFormulario["id_servicio"] !== "" ? "servicio" : "producto";
    $lineaFormulario["total_linea"] = $primeraLinea["total_linea"] ?? $linea["total_linea"] ?? 0;
}
// Los precios nuevos se proponen desde el catálogo, nunca se reemplaza una línea histórica.
$consulta = DatosFacturas::listarProductosDisponibles($conexion, $numeroFactura, $idLineaVista);

$listaProductos = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();
$consulta = DatosFacturas::listarServiciosSinFacturar($conexion, $datos, $idLineaVista);

$listaServicios = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if (isset($_GET["tipo_linea"]) && $tipoLineaSeleccionada !== ($lineaFormulario["id_servicio"] ? "servicio" : "producto")) {
        $lineaFormulario["sku_producto"] = "";
        $lineaFormulario["id_servicio"] = "";
        $lineaFormulario["detalle"] = "";
        $lineaFormulario["precio_unitario"] = "";
    }
    if ($tipoLineaSeleccionada === "producto" && isset($_GET["producto"])) {
        $lineaFormulario["sku_producto"] = "";
        foreach ($listaProductos as $producto) {
            if ($producto["sku"] === $_GET["producto"]) {
                $lineaFormulario = array_merge($lineaFormulario, ["sku_producto" => $producto["sku"], "id_servicio" => "", "detalle" => $producto["nombre"], "precio_unitario" => $producto["precio"]]);
            }
        }
    } elseif ($tipoLineaSeleccionada === "servicio" && isset($_GET["servicio"])) {
        $lineaFormulario["id_servicio"] = "";
        foreach ($listaServicios as $servicio) {
            if ((string) $servicio["id_servicio"] === $_GET["servicio"]) {
                $lineaFormulario = array_merge($lineaFormulario, ["sku_producto" => "", "id_servicio" => $servicio["id_servicio"], "cantidad" => "1", "detalle" => "Servicio de " . $servicio["etiqueta"], "precio_unitario" => $servicio["precio"]]);
            }
        }
    }
}
$lineaFormulario["metodo_pago"]=$_POST["metodo_pago_linea"] ?? ($lineaFormulario["metodo_pago"] ?? $datos["metodo_pago"]);
$lineaFormulario["cuotas"]=$_POST["cuotas_linea"] ?? ($lineaFormulario["cuotas"] ?? $datos["cuotas"]);
$hayElementoFactura = !empty($lineaFormulario["sku_producto"]) || !empty($lineaFormulario["id_servicio"]);
// La suma se prepara con las líneas que realmente pertenecen a esta factura.
// La vista solo presenta el importe y no vuelve a consultar ni modificar la base.
$totalFactura = 0;
$tieneServiciosFactura = false;
foreach ($lineas as $lineaGuardada) {
    $totalFactura += (float) $lineaGuardada["total_linea"];
    $tieneServiciosFactura = $tieneServiciosFactura || $lineaGuardada["id_servicio"] !== null;
}
$hayVentanaPanel = $esNuevo || $hayFactura;

// Prepara el listado y los nombres antes de mostrar la página.
$listaFacturas = paginarListadoPanel($listaFacturas);
$nombreClienteFactura = nombreRegistroPanel("usuarios", $datos["cedula_cliente"]);

$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/facturas.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
