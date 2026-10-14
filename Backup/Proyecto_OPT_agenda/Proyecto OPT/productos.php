<?php

$tituloPanel = "Listado de productos";
$seccionPanel = "productos";
$descripcionPanel = "Consultá los productos y su stock, y modificá sus datos generales.";
require_once __DIR__ . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$skuEditar = trim($_POST["sku"] ?? $_GET["editar"] ?? "");
$skuEliminar = trim($_GET["eliminar"] ?? "");
$productoEditar = null;
$productoEliminar = null;
$esNuevo = isset($_GET["nuevo"]) || ($_POST["accion"] ?? "") === "agregar";

if ($esNuevo) {
    $productoEditar = ["sku" => "", "nombre" => "", "precio" => ""];
}

if ($skuEditar !== "" && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT sku, nombre, precio FROM producto WHERE sku = ?");
    $consulta->bind_param("s", $skuEditar);
    $consulta->execute();
    $productoEditar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

// Conserva el SKU para no romper las relaciones del producto.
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
        $productoEditar["nombre"] = $nombreProducto;
        $productoEditar["precio"] = $precioProducto;
        $productoEditar["sku"] = $skuEditar;

        if ($skuEditar === "" || mb_strlen($skuEditar) > 40) {
            $errorPanel = "Ingresá un SKU de hasta 40 caracteres.";
        } elseif ($nombreProducto === "" || mb_strlen($nombreProducto) > 100) {
            $errorPanel = "El nombre es obligatorio y admite hasta 100 caracteres.";
        } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precioProducto)) {
            $errorPanel = "El precio debe ser positivo o cero y tener como máximo dos decimales.";
        } else {
            $precioProducto = (float) $precioProducto;
            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO producto (nombre, precio, sku) VALUES (?, ?, ?)");
                } else {
                    $consulta = $conexion->prepare("UPDATE producto SET nombre = ?, precio = ? WHERE sku = ?");
                }
                $consulta->bind_param("sds", $nombreProducto, $precioProducto, $skuEditar);
                $consulta->execute();
                $consulta->close();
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
    $consulta = $conexion->prepare("SELECT sku, nombre, precio FROM producto WHERE sku = ?");
    $consulta->bind_param("s", $skuEliminar);
    $consulta->execute();
    $productoEliminar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

// El stock se obtiene de los lotes, sin guardar una cantidad repetida.
$resultado = $conexion->query("SELECT
    p.sku,
    p.nombre,
    p.precio,
    COALESCE((SELECT SUM(l.cantidad_disponible) FROM lote_producto AS l WHERE l.sku_producto = p.sku), 0) AS stock
FROM producto AS p
ORDER BY p.nombre");
$listaProductos = [];

while ($producto = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower($producto["sku"] . " " . $producto["nombre"]);
    if ($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) {
        $listaProductos[] = $producto;
    }
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaProductos); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form class="row g-3 align-items-end" action="productos.php" method="get">
            <div class="col-12 col-md-8">
                <label class="form-label" for="campo-busqueda-productos">
                    Buscar producto
                </label>
                <input id="campo-busqueda-productos" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="SKU o nombre">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="productos.php">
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
                        SKU
                    </th>
                    <th>
                        Producto
                    </th>
                    <th>
                        Precio
                    </th>
                    <th>
                        Stock disponible
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaProductos): ?>
                    <tr>
<td colspan="5">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($listaProductos as $producto): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($producto["sku"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($producto["nombre"]) ?>
                        </td>
                        <td>
                            $ <?= number_format((float) $producto["precio"], 2, ",", ".") ?>
                        </td>
                        <td>
                            <?= escaparPanel($producto["stock"]) ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm boton-borde-sienra" href="productos.php?editar=<?= urlencode($producto["sku"]) ?>">
                                Modificar
                            </a>
                            <a class="btn btn-sm btn-outline-danger" href="productos.php?eliminar=<?= urlencode($producto["sku"]) ?>">
                                Eliminar
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($productoEditar): ?>
    <div class="modal show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-editar-producto">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="productos.php" method="post">
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : 'modificar' ?>">
                    <?php if (!$esNuevo): ?>
                        <input type="hidden" name="sku" value="<?= escaparPanel($productoEditar["sku"]) ?>">
                    <?php endif; ?>
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-editar-producto">
                            <?= $esNuevo ? 'Agregar producto' : 'Modificar producto' ?>
                        </h2>
                        <a class="btn-close" href="productos.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($esNuevo): ?>
                            <label class="form-label" for="campo-sku-producto">
                                SKU
                            </label>
                            <input id="campo-sku-producto" name="sku" class="form-control mb-3" maxlength="40" value="<?= escaparPanel($productoEditar['sku']) ?>" required>
                        <?php else: ?>
                            <p>
                                SKU:
                                <strong>
                                    <?= escaparPanel($productoEditar["sku"]) ?>
                                </strong>
                            </p>
                        <?php endif; ?>
                        <label class="form-label" for="campo-nombre-producto">
                            Nombre
                        </label>
                        <input id="campo-nombre-producto" class="form-control mb-3" name="nombre" maxlength="100" value="<?= escaparPanel($productoEditar["nombre"]) ?>" required>
                        <label class="form-label" for="campo-precio-producto">
                            Precio
                        </label>
                        <input id="campo-precio-producto" class="form-control" type="number" name="precio" min="0" max="99999999.99" step="0.01" value="<?= escaparPanel($productoEditar["precio"]) ?>" required>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="productos.php">
                            Cancelar
                        </a>
                        <button class="btn boton-sienra" type="submit">
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal-backdrop show">
    </div>
    <?php endif; ?>
<?php if ($productoEliminar): ?>
    <div class="modal show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-producto">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="productos.php" method="post">
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="sku" value="<?= escaparPanel($productoEliminar["sku"]) ?>">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-eliminar-producto">
                            Eliminar producto
                        </h2>
                        <a class="btn-close" href="productos.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <p>
                            ¿Querés eliminar el producto
                            <strong>
                                <?= escaparPanel($productoEliminar["nombre"]) ?>
                            </strong>
                            ?
                        </p>
                        <p class="mb-0">
                            No se eliminarán productos relacionados con lotes o facturas.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="productos.php">
                            Cancelar
                        </a>
                        <button class="btn btn-danger" type="submit">
                            Eliminar producto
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
