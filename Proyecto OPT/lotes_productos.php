<?php

$tituloPanel = "Lotes de productos";
$seccionPanel = "lotes_productos";
$descripcionPanel = "Registrá los lotes recibidos y mantené sus cantidades y fechas.";
require_once __DIR__ . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idSeleccionado = (int) ($_POST["id_lote_producto"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
$datos = [
    "sku_producto" => "",
    "id_proveedor" => "",
    "numero_lote" => "",
    "cantidad_recibida" => "",
    "cantidad_disponible" => "",
    "fecha_envio" => "",
    "fecha_vencimiento" => ""
];
$hayRegistro = false;

// Los selectores muestran solamente registros existentes.
$listaProductos = $conexion->query("SELECT sku, CONCAT(nombre, ' · ', sku) AS etiqueta FROM producto ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$listaProveedores = $conexion->query("SELECT id_proveedor, nombre FROM proveedor ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

// Busca el registro por su clave antes de permitir cambios.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT * FROM lote_producto WHERE id_lote_producto = ?");
    $consulta->bind_param("i", $idSeleccionado);
    $consulta->execute();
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

        if ($errorPanel === "") {
            $datos["fecha_vencimiento"] = $datos["fecha_vencimiento"] === "" ? null : $datos["fecha_vencimiento"];

            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO lote_producto
                        (sku_producto, id_proveedor, numero_lote, cantidad_recibida, cantidad_disponible, fecha_envio, fecha_vencimiento)
                    VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $consulta->bind_param("sssssss", $datos["sku_producto"], $datos["id_proveedor"], $datos["numero_lote"], $datos["cantidad_recibida"], $datos["cantidad_disponible"], $datos["fecha_envio"], $datos["fecha_vencimiento"]);
                } else {
                    $consulta = $conexion->prepare("UPDATE lote_producto SET
                        sku_producto = ?,
                        id_proveedor = ?,
                        numero_lote = ?,
                        cantidad_recibida = ?,
                        cantidad_disponible = ?,
                        fecha_envio = ?,
                        fecha_vencimiento = ?
                    WHERE id_lote_producto = ?");
                    $consulta->bind_param("sssssssi", $datos["sku_producto"], $datos["id_proveedor"], $datos["numero_lote"], $datos["cantidad_recibida"], $datos["cantidad_disponible"], $datos["fecha_envio"], $datos["fecha_vencimiento"], $idSeleccionado);
                }
                $consulta->execute();
                $consulta->close();
                if ($datos["fecha_vencimiento"] !== null && $datos["fecha_vencimiento"] < date("Y-m-d")) {
                    agregarAdvertenciaPanel("El lote de producto ya está vencido. Se guardó el registro igualmente.");
                }
                terminarPanel("lotes_productos.php", "El registro se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = "No se pudo guardar. Revisá que los datos no estén repetidos y que sus relaciones existan.";
            }
        }
    } else {
        $errorPanel = "La operación seleccionada no es válida.";
    }
}

// Aplica la búsqueda con el mismo recorrido utilizado en el listado de usuarios.
$listaRegistros = [];
$resultado = $conexion->query("SELECT l.*, p.nombre AS producto, v.nombre AS proveedor FROM lote_producto AS l INNER JOIN producto AS p ON p.sku = l.sku_producto INNER JOIN proveedor AS v ON v.id_proveedor = l.id_proveedor ORDER BY l.id_lote_producto DESC");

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
require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaRegistros); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <?php if (!$listaProductos || !$listaProveedores): ?>
    <div class="aviso-listado-panel">
        Para registrar un lote necesitás un
        <a href="productos.php">
            producto
        </a>
        y un
        <a href="proveedores.php">
            proveedor
        </a>
        registrados.
    </div>
<?php endif; ?>
<div class="bloque-filtros-panel">
    <h3 class="titulo-filtros-panel">
        Buscar y filtrar
    </h3>
    <form id="formulario-busqueda-lotes-productos" method="get" action="lotes_productos.php" class="row g-3 align-items-end">
        <div class="col-md-8">
            <label class="form-label" for="campo-busqueda">
                Buscar lote
            </label>
            <input id="campo-busqueda" name="busqueda" type="search" class="form-control" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Producto, lote, proveedor o fecha">
        </div>
        <div class="col-6 col-md-2 d-grid">
            <button class="btn boton-sienra" type="submit">
                Filtrar
            </button>
        </div>
        <div class="col-6 col-md-2 d-grid">
            <a class="btn boton-borde-sienra" href="lotes_productos.php">
                Limpiar
            </a>
        </div>
    </form>
</div>
<?php require __DIR__ . "/partes/resumen_listado.php"; ?>
<div class="table-responsive contenedor-tabla-panel" tabindex="0" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
    <table class="table tabla-usuarios table-hover align-middle mb-0">
        <caption class="visually-hidden">
            <?= escaparPanel($datosSeccionPanel["nombre"]) ?>
        </caption>
        <thead>
            <tr>
                <th>
                    Identificador
                </th>
                <th>
                    Lote
                </th>
                <th>
                    Producto
                </th>
                <th>
                    Proveedor
                </th>
                <th>
                    Recibida
                </th>
                <th>
                    Disponible
                </th>
                <th>
                    Envío
                </th>
                <th>
                    Vencimiento
                </th>
                <th>
                    Acciones
                </th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$listaRegistros): ?>
                <tr>
                    <td colspan="9">
                        <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php foreach ($listaRegistros as $registro): ?>
                <tr>
                    <td>
                        <?= escaparPanel($registro["id_lote_producto"]) ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["numero_lote"] ?? "Sin especificar") ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["producto"] ?? "Sin especificar") ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["proveedor"] ?? "Sin especificar") ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["cantidad_recibida"] ?? "Sin especificar") ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["cantidad_disponible"] ?? "Sin especificar") ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["fecha_envio"] ?? "Sin especificar") ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["fecha_vencimiento"] ?? "Sin especificar") ?>
                            <?php if (!empty($registro["fecha_vencimiento"]) && $registro["fecha_vencimiento"] < date("Y-m-d")): ?>
                        <span class="badge text-bg-warning">
                            Vencido
                        </span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm boton-borde-sienra" href="lotes_productos.php?editar=<?= (int) $registro["id_lote_producto"] ?>">
                            Modificar
                        </a>
                        <a class="btn btn-sm btn-outline-danger" href="lotes_productos.php?eliminar=<?= (int) $registro["id_lote_producto"] ?>">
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
<?php if ($esNuevo || $hayRegistro): ?>
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="formulario-registro" method="post" action="lotes_productos.php">
                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-ventana">
                            <?= $accion === "eliminar" ? "Eliminar" : ($esNuevo ? "Agregar" : "Modificar") ?>
                            lote de producto
                        </h2>
                        <a class="btn-close" href="lotes_productos.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
                        <?php if ($errorPanel !== ""): ?>
                        <div class="alert alert-danger">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                    <?php endif; ?>
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="id_lote_producto" value="<?= $idSeleccionado ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? "agregar" : escaparPanel($accion) ?>">
                    <?php if ($accion === "eliminar"): ?>
                        <p>
                            ¿Querés eliminar este registro? La acción no se puede deshacer. Si tiene otros registros relacionados, se bloqueará la eliminación.
                        </p>
                    <?php else: ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="campo-sku-producto">
                                    Producto
                                </label>
                                <select id="campo-sku-producto" name="sku_producto" class="form-select" required>
                                    <option value="">
                                        Seleccioná una opción
                                    </option>
                                    <?php foreach ($listaProductos as $opcion): ?>
                                        <option value="<?= escaparPanel($opcion["sku"]) ?>" <?= (string) $datos["sku_producto"] === (string) $opcion["sku"] ? "selected" : "" ?>>
                                            <?= escaparPanel($opcion["etiqueta"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-id-proveedor">
                                    Proveedor
                                </label>
                                <select id="campo-id-proveedor" name="id_proveedor" class="form-select" required>
                                    <option value="">
                                        Seleccioná una opción
                                    </option>
                                    <?php foreach ($listaProveedores as $opcion): ?>
                                        <option value="<?= escaparPanel($opcion["id_proveedor"]) ?>" <?= (string) $datos["id_proveedor"] === (string) $opcion["id_proveedor"] ? "selected" : "" ?>>
                                            <?= escaparPanel($opcion["nombre"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-numero-lote">
                                    Número de lote
                                </label>
                                <input id="campo-numero-lote" name="numero_lote" class="form-control" type="text" maxlength="50" value="<?= escaparPanel($datos["numero_lote"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-cantidad-recibida">
                                    Cantidad recibida
                                </label>
                                <input id="campo-cantidad-recibida" name="cantidad_recibida" class="form-control" type="number" min="0" max="2147483647" step="1" value="<?= escaparPanel($datos["cantidad_recibida"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-cantidad-disponible">
                                    Cantidad disponible
                                </label>
                                <input id="campo-cantidad-disponible" name="cantidad_disponible" class="form-control" type="number" min="0" max="2147483647" step="1" value="<?= escaparPanel($datos["cantidad_disponible"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-fecha-envio">
                                    Fecha de envío
                                </label>
                                <input id="campo-fecha-envio" name="fecha_envio" class="form-control" type="date"  value="<?= escaparPanel($datos["fecha_envio"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-fecha-vencimiento">
                                    Vencimiento (opcional)
                                </label>
                                <input id="campo-fecha-vencimiento" name="fecha_vencimiento" class="form-control" type="date" value="<?= escaparPanel($datos["fecha_vencimiento"]) ?>">
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <a class="btn boton-borde-sienra" href="lotes_productos.php">
                        Cancelar
                    </a>
                    <button class="btn <?= $accion === "eliminar" ? "btn-danger" : "boton-sienra" ?>" type="submit">
                        <?= $accion === "eliminar" ? "Eliminar registro" : "Guardar" ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
