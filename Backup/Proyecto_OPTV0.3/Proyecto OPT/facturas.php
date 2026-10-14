<?php

$tituloPanel = "Listado de facturas";
$seccionPanel = "facturas";
$descripcionPanel = "Registrá las facturas y sus líneas de productos o servicios.";
require_once __DIR__ . "/config/panel.php";

$numeroFactura = (int) ($_POST["num_factura"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar_factura" : "guardar_factura");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar_factura";
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$datos = ["cedula_cliente" => "", "nombre_veterinaria" => "Clínica Veterinaria Sienra", "fecha_factura" => date("Y-m-d"), "rut" => "", "hora" => date("H:i"), "metodo_pago" => "", "cuotas" => "1"];
$hayFactura = false;

if ($numeroFactura > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT * FROM factura WHERE num_factura = ?");
    $consulta->bind_param("i", $numeroFactura);
    $consulta->execute();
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
function leerLineaFactura($cedulaCliente)
{
    global $conexion, $errorPanel;

    $linea = [
        "sku_producto" => trim($_POST["sku_producto"] ?? ""),
        "id_servicio" => trim($_POST["id_servicio"] ?? ""),
        "cantidad" => trim($_POST["cantidad"] ?? ""),
        "detalle" => trim($_POST["detalle"] ?? ""),
        "precio_unitario" => trim($_POST["precio_unitario"] ?? ""),
        "iva" => trim($_POST["iva"] ?? "")
    ];

    if (($linea["sku_producto"] === "") === ($linea["id_servicio"] === "")) {
        $errorPanel = "Seleccioná solo un producto o solo un servicio por línea.";
    } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $linea["cantidad"]) || (float) $linea["cantidad"] <= 0 || !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $linea["precio_unitario"]) || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $linea["iva"]) || (float) $linea["iva"] > 100) {
        $errorPanel = "Revisá la cantidad, el precio y el IVA porcentual (entre 0 y 100).";
    } elseif ($linea["detalle"] === "" || mb_strlen($linea["detalle"]) > 200) {
        $errorPanel = "Completá la descripción de la línea con hasta 200 caracteres.";
    } elseif ($linea["id_servicio"] !== "") {
        $consulta = $conexion->prepare("SELECT s.id_servicio FROM servicio AS s INNER JOIN cita AS c ON c.id_cita = s.id_cita WHERE s.id_servicio = ? AND c.cedula_cliente = ?");
        $consulta->bind_param("ss", $linea["id_servicio"], $cedulaCliente);
        $consulta->execute();
        if ($consulta->get_result()->num_rows !== 1 || (float) $linea["cantidad"] !== 1.0) {
            $errorPanel = "El servicio debe pertenecer al cliente y tener cantidad 1.";
        }
        $consulta->close();
    } else {
        $consulta = $conexion->prepare("SELECT sku FROM producto WHERE sku = ?");
        $consulta->bind_param("s", $linea["sku_producto"]);
        $consulta->execute();
        if ($consulta->get_result()->num_rows !== 1) {
            $errorPanel = "Seleccioná un producto registrado.";
        }
        $consulta->close();
    }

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

    if ($idDetalle === 0) {
        $consulta = $conexion->prepare("INSERT INTO detalle_factura
            (sku_producto, id_servicio, cantidad, detalle, precio_unitario, iva, total_linea, num_factura)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $consulta->bind_param("ssssssdi", $linea["sku_producto"], $linea["id_servicio"], $linea["cantidad"], $linea["detalle"], $linea["precio_unitario"], $linea["iva"], $linea["total_linea"], $numeroFactura);
    } else {
        $consulta = $conexion->prepare("UPDATE detalle_factura SET
            sku_producto = ?, id_servicio = ?, cantidad = ?, detalle = ?, precio_unitario = ?, iva = ?, total_linea = ?
        WHERE num_factura = ? AND id_detalle = ?");
        $consulta->bind_param("ssssssdii", $linea["sku_producto"], $linea["id_servicio"], $linea["cantidad"], $linea["detalle"], $linea["precio_unitario"], $linea["iva"], $linea["total_linea"], $numeroFactura, $idDetalle);
    }
    $consulta->execute();
    $consulta->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && ($esNuevo || $hayFactura)) {
    if ($accion === "eliminar_factura") {
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirmá que querés eliminar la factura completa.";
        } else {
            $conexion->begin_transaction();
            try {
                $consulta = $conexion->prepare("DELETE FROM detalle_factura WHERE num_factura = ?");
                $consulta->bind_param("i", $numeroFactura);
                $consulta->execute();
                $consulta->close();
                $consulta = $conexion->prepare("DELETE FROM factura WHERE num_factura = ?");
                $consulta->bind_param("i", $numeroFactura);
                $consulta->execute();
                $hayBaja = $consulta->affected_rows === 1;
                $consulta->close();
                if ($hayBaja) {
                    $conexion->commit();
                    terminarPanel("facturas.php", "La factura y sus líneas se eliminaron.");
                }
                $conexion->rollback();
                $errorPanel = "La factura ya no existe.";
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se pudo eliminar la factura.";
            }
        }
    } elseif (in_array($accion, ["agregar_factura", "guardar_factura"], true)) {
        foreach (["cedula_cliente", "nombre_veterinaria", "fecha_factura", "rut", "hora", "metodo_pago", "cuotas"] as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }
        if ($datos["nombre_veterinaria"] === "" || mb_strlen($datos["nombre_veterinaria"]) > 100 || !preg_match('/^\d{12}$/', $datos["rut"]) || $datos["metodo_pago"] === "" || mb_strlen($datos["metodo_pago"]) > 30 || !preg_match('/^[1-9]\d{0,8}$/', $datos["cuotas"])) {
            $errorPanel = "Revisá el establecimiento, el RUT de 12 dígitos, el método de pago y las cuotas.";
        } elseif (!fechaValidaPanel($datos["fecha_factura"]) || !fechaValidaPanel($datos["hora"], "H:i")) {
            $errorPanel = "Ingresá una fecha y una hora válidas.";
        }
        $consulta = $conexion->prepare("SELECT cedula_cliente FROM cliente WHERE cedula_cliente = ?");
        $consulta->bind_param("s", $datos["cedula_cliente"]);
        $consulta->execute();
        if ($consulta->get_result()->num_rows !== 1) {
            $errorPanel = "Seleccioná un cliente registrado.";
        }
        $consulta->close();

        // Un cambio de cliente debe seguir siendo compatible con los servicios facturados.
        if (!$esNuevo) {
            $consulta = $conexion->prepare("SELECT d.id_detalle FROM detalle_factura AS d INNER JOIN servicio AS s ON s.id_servicio = d.id_servicio INNER JOIN cita AS c ON c.id_cita = s.id_cita WHERE d.num_factura = ? AND c.cedula_cliente <> ?");
            $consulta->bind_param("is", $numeroFactura, $datos["cedula_cliente"]);
            $consulta->execute();
            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "El cliente debe coincidir con los servicios incluidos en la factura.";
            }
            $consulta->close();
        }
        if ($esNuevo) {
            $primeraLinea = leerLineaFactura($datos["cedula_cliente"]);
        }

        if ($errorPanel === "") {
            // La factura nueva y su primera línea se guardan juntas.
            $conexion->begin_transaction();
            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO factura (cedula_cliente, nombre_veterinaria, fecha_factura, rut, hora, metodo_pago, cuotas) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $consulta->bind_param("sssssss", $datos["cedula_cliente"], $datos["nombre_veterinaria"], $datos["fecha_factura"], $datos["rut"], $datos["hora"], $datos["metodo_pago"], $datos["cuotas"]);
                } else {
                    $consulta = $conexion->prepare("UPDATE factura SET cedula_cliente = ?, nombre_veterinaria = ?, fecha_factura = ?, rut = ?, hora = ?, metodo_pago = ?, cuotas = ? WHERE num_factura = ?");
                    $consulta->bind_param("sssssssi", $datos["cedula_cliente"], $datos["nombre_veterinaria"], $datos["fecha_factura"], $datos["rut"], $datos["hora"], $datos["metodo_pago"], $datos["cuotas"], $numeroFactura);
                }
                $consulta->execute();
                if ($esNuevo) {
                    $numeroFactura = $conexion->insert_id;
                    guardarLineaFactura($numeroFactura, $primeraLinea);
                }
                $consulta->close();
                $conexion->commit();
                terminarPanel("facturas.php?editar=" . $numeroFactura, "La factura se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se guardó la factura. Revisá sus relaciones y que el servicio no esté facturado.";
            }
        }
    } elseif (in_array($accion, ["guardar_linea", "eliminar_linea"], true) && $hayFactura) {
        $idDetalle = (int) ($_POST["id_detalle"] ?? 0);
        $hayLinea = $idDetalle === 0;
        if ($idDetalle > 0) {
            $consulta = $conexion->prepare("SELECT id_detalle FROM detalle_factura WHERE id_detalle = ? AND num_factura = ?");
            $consulta->bind_param("ii", $idDetalle, $numeroFactura);
            $consulta->execute();
            $hayLinea = $consulta->get_result()->num_rows === 1;
            $consulta->close();
        }
        if (!$hayLinea) {
            $errorPanel = "La línea seleccionada no pertenece a esta factura.";
        } elseif ($accion === "eliminar_linea" && $idDetalle > 0) {
            $consulta = $conexion->prepare("SELECT COUNT(*) AS cantidad FROM detalle_factura WHERE num_factura = ?");
            $consulta->bind_param("i", $numeroFactura);
            $consulta->execute();
            $cantidad = (int) $consulta->get_result()->fetch_assoc()["cantidad"];
            $consulta->close();
            if (($_POST["confirmar"] ?? "") !== "si") {
                $errorPanel = "Confirmá la baja de la línea.";
            } elseif ($cantidad <= 1) {
                $errorPanel = "La factura debe conservar al menos una línea. Para una baja completa, eliminá la factura.";
            } elseif (eliminarRegistroPanel("detalle_factura", "id_detalle", $idDetalle)) {
                terminarPanel("facturas.php?editar=" . $numeroFactura, "La línea se eliminó correctamente.");
            }
        } elseif ($accion === "guardar_linea") {
            $linea = leerLineaFactura($datos["cedula_cliente"]);
            if ($errorPanel === "") {
                try {
                    guardarLineaFactura($numeroFactura, $linea, $idDetalle);
                    terminarPanel("facturas.php?editar=" . $numeroFactura, "La línea se guardó correctamente.");
                } catch (mysqli_sql_exception $error) {
                    $errorPanel = "No se guardó la línea. Un producto no se repite en la misma factura y un servicio solo se factura una vez.";
                }
            }
        }
    }
}

$listaFacturas = [];
$resultado = $conexion->query("SELECT f.*, CONCAT(u.nombre, ' ', u.apellido) AS cliente,
    COALESCE((SELECT SUM(total_linea) FROM detalle_factura WHERE num_factura = f.num_factura), 0) AS total
    FROM factura AS f INNER JOIN usuario AS u ON u.cedula = f.cedula_cliente ORDER BY f.num_factura DESC");
while ($fila = $resultado->fetch_assoc()) {
    if ($textoBusqueda === "" || strpos(mb_strtolower(implode(" ", array_map("strval", $fila))), mb_strtolower($textoBusqueda)) !== false) {
        $listaFacturas[] = $fila;
    }
}
$listaClientes = $conexion->query("SELECT c.cedula_cliente, CONCAT(u.nombre, ' ', u.apellido) AS nombre FROM cliente AS c INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente ORDER BY u.nombre")->fetch_all(MYSQLI_ASSOC);
$listaProductos = $conexion->query("SELECT sku, nombre FROM producto ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$listaServicios = $conexion->query("SELECT s.id_servicio, CONCAT(s.id_servicio, ' · ', m.nombre, ' · cliente ', c.cedula_cliente) AS etiqueta FROM servicio AS s INNER JOIN cita AS c ON c.id_cita = s.id_cita INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota ORDER BY s.id_servicio DESC")->fetch_all(MYSQLI_ASSOC);
$lineas = [];
if ($hayFactura) {
    $consulta = $conexion->prepare("SELECT * FROM detalle_factura WHERE num_factura = ? ORDER BY id_detalle");
    $consulta->bind_param("i", $numeroFactura);
    $consulta->execute();
    $lineas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();
}
require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaFacturas); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form class="row g-3 align-items-end" method="get">
            <div class="col-md-8">
                <label for="campo-buscar-factura" class="form-label">
                    Buscar factura o cliente
                </label>
                <input id="campo-buscar-factura" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Número de factura, cliente o fecha">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
                <a class="btn boton-borde-sienra" href="facturas.php">
                    Limpiar
                </a>
            </div>
        </form>
    </div>
    <?php require __DIR__ . "/partes/resumen_listado.php"; ?>
    <div class="table-responsive contenedor-tabla-panel" tabindex="0" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <table class="table tabla-usuarios table-hover align-middle mb-0">
            <caption class="visually-hidden"><?= escaparPanel($datosSeccionPanel["nombre"]) ?></caption>
            <thead>
                <tr>
                    <th>
                        Factura
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Fecha
                    </th>
                    <th>
                        Método de pago
                    </th>
                    <th>
                        Cuotas
                    </th>
                    <th>
                        Total
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaFacturas): ?>
                    <tr>
<td colspan="7">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($listaFacturas as $fila): ?>
                    <tr>
                        <td>
                            <?= (int) $fila['num_factura'] ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['cliente']) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['fecha_factura']) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['metodo_pago']) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['cuotas']) ?>
                        </td>
                        <td>
                            $ <?= number_format((float) $fila['total'], 2, ',', '.') ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="facturas.php?editar=<?= (int) $fila['num_factura'] ?>">
                                    Ver y modificar
                                </a>
                                <a class="btn btn-sm btn-outline-danger" href="facturas.php?eliminar=<?= (int) $fila['num_factura'] ?>">
                                    Eliminar
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($hayFactura || $esNuevo): ?>
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-factura">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="titulo-factura" class="modal-title">
                        <?= $accion === 'eliminar_factura' ? 'Eliminar factura' : ($esNuevo ? 'Agregar factura' : 'Factura ' . $numeroFactura) ?>
                    </h2>
                    <a class="btn-close" href="facturas.php" aria-label="Cerrar">
                    </a>
                </div>
                <div class="modal-body">
                    <?php if ($errorPanel !== ''): ?>
                        <div class="alert alert-danger">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($mensajePanel !== ''): ?>
                        <div class="alert alert-success">
                            <?= escaparPanel($mensajePanel) ?>
                        </div>
                    <?php endif; ?>
                    <form id="formulario-factura" method="post" action="facturas.php">
                        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                        <input type="hidden" name="num_factura" value="<?= $numeroFactura ?>">
                        <input type="hidden" name="accion" value="<?= $accion === 'eliminar_factura' ? 'eliminar_factura' : ($esNuevo ? 'agregar_factura' : 'guardar_factura') ?>">
                        <?php if ($accion === 'eliminar_factura'): ?>
                            <p>
                                Se eliminarán esta factura y todas sus líneas. Los productos, servicios y registros clínicos se conservarán.
                            </p>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="confirmar" value="si" required>
                                Confirmo la eliminación completa.
                            </label>
                            <button class="btn btn-danger mt-3" type="submit">
                                Eliminar factura
                            </button>
                        <?php else: ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="selector-cliente-factura" class="form-label">
                                        Cliente
                                    </label>
                                    <select id="selector-cliente-factura" class="form-select" name="cedula_cliente" required>
                                        <option value="">
                                            Seleccioná un cliente
                                        </option>
                                        <?php foreach ($listaClientes as $cliente): ?>
                                            <option value="<?= escaparPanel($cliente['cedula_cliente']) ?>" <?= $datos['cedula_cliente'] === $cliente['cedula_cliente'] ? 'selected' : '' ?>>
                                                <?= escaparPanel($cliente['nombre'] . ' · ' . $cliente['cedula_cliente']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php foreach (['nombre_veterinaria' => ['Establecimiento', 'text', 100], 'rut' => ['RUT', 'text', 12], 'fecha_factura' => ['Fecha', 'date', 10], 'hora' => ['Hora', 'time', 5], 'metodo_pago' => ['Método de pago', 'text', 30], 'cuotas' => ['Cantidad de cuotas', 'number', 9]] as $campo => $opciones): ?>
                                    <div class="col-md-6">
                                        <label for="campo-<?= $campo ?>" class="form-label">
                                            <?= $opciones[0] ?>
                                        </label>
                                        <input id="campo-<?= $campo ?>" class="form-control" name="<?= $campo ?>" type="<?= $opciones[1] ?>" maxlength="<?= $opciones[2] ?>" <?= $campo === 'cuotas' ? 'min="1" step="1"' : '' ?> value="<?= escaparPanel($campo === 'hora' ? substr($datos[$campo], 0, 5) : $datos[$campo]) ?>" required>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($esNuevo): ?>
                                <h3 class="h5 mt-4">
                                    Primera línea
                                </h3>
                                <?php $lineaFormulario = ['id_detalle' => 0, 'sku_producto' => '', 'id_servicio' => '', 'cantidad' => '1', 'detalle' => '', 'precio_unitario' => '', 'iva' => '']; require __DIR__ . '/partes/campos_linea_factura.php'; ?>
                <?php endif; ?>
                                <button class="btn boton-sienra mt-3" type="submit">
                                    <?= $esNuevo ? 'Crear factura con su primera línea' : 'Guardar datos generales' ?>
                                </button>
                            <?php endif; ?>
                        </form>
                        <?php if ($hayFactura && $accion !== 'eliminar_factura'): ?>
                            <h3 class="h5 mt-4">
                                Detalle de la factura
                            </h3>
                            <p>
                                El total se calcula con cantidad × precio unitario × (1 + IVA / 100). No se modifica el stock desde este formulario.
                            </p>
                            <?php $lineas[] = ['id_detalle' => 0, 'sku_producto' => '', 'id_servicio' => '', 'cantidad' => '1', 'detalle' => '', 'precio_unitario' => '', 'iva' => '', 'total_linea' => 0]; ?>
            <?php foreach ($lineas as $lineaFormulario): ?>
                            <form class="border rounded p-3 mb-3" action="facturas.php" method="post">
                                <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                                <input type="hidden" name="num_factura" value="<?= $numeroFactura ?>">
                                <input type="hidden" name="id_detalle" value="<?= (int) $lineaFormulario['id_detalle'] ?>">
                                <h4 class="h6">
                                    <?= (int) $lineaFormulario['id_detalle'] === 0 ? 'Agregar línea' : 'Línea ' . (int) $lineaFormulario['id_detalle'] . ' · Total $ ' . escaparPanel($lineaFormulario['total_linea']) ?>
                                </h4>
                                <?php require __DIR__ . '/partes/campos_linea_factura.php'; ?>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <button class="btn btn-sm boton-sienra" name="accion" value="guardar_linea" type="submit">
                                        Guardar línea
                                    </button>
                                    <?php if ((int) $lineaFormulario['id_detalle'] > 0): ?>
                                        <label class="form-check">
                                            <input class="form-check-input" type="checkbox" name="confirmar" value="si">
                                            Confirmar baja
                                        </label>
                                        <button class="btn btn-sm btn-outline-danger" name="accion" value="eliminar_linea" type="submit" formnovalidate>
                                            Eliminar línea
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </form>
                            <?php endforeach; ?>
        <?php endif; ?>
                        </div>
                        <div class="modal-footer">
                            <a class="btn boton-borde-sienra" href="facturas.php">
                                Cerrar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-backdrop show">
            </div>
            <?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
