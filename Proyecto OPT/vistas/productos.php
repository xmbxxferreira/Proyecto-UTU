<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php require __DIR__ . "/partes/encabezado_panel.php"; ?>
<section class="tarjeta-interna" <?= $hayVentanaPanel ? 'inert' : '' ?>>

    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <?php require __DIR__ . "/partes/avisos_modulo.php"; ?>
    <div class="bloque-filtros-panel">
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form class="row g-3 align-items-end" action="productos.php" method="get">
            <div class="col-12 col-md-8">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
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
    <!-- Bootstrap permite desplazar la tabla si el ancho de la pantalla no alcanza; los datos se mantienen completos. -->
    <div class="table-responsive contenedor-tabla-panel" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <!-- Las filas provienen de una lista preparada; mostrar el listado no debe modificar los registros. -->
        <table class="table tabla-usuarios table-hover align-middle mb-0">
            <caption class="visually-hidden">
                <?= escaparPanel($datosSeccionPanel["nombre"]) ?>
            </caption>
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
                            <?= escaparPanel($producto["stock"]) ?> <?php if ((int)$producto['stock']<=(int)$producto['stock_minimo']): ?><span class="badge text-bg-warning">Stock bajo</span><?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm boton-borde-sienra" href="productos.php?editar=<?= urlencode($producto["sku"]) ?>">
                                <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                            </a>
                            <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="productos.php?eliminar=<?= urlencode($producto["sku"]) ?>">
                                Eliminar
                            </a><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/partes/paginacion_panel.php"; ?>
</section>
<?php if ($productoEditar): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-editar-producto" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="productos.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : 'modificar' ?>">
                    <?php if (!$esNuevo): ?>
                        <input type="hidden" name="sku" value="<?= escaparPanel($productoEditar["sku"]) ?>">
                    <?php endif; ?>
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-editar-producto">
                            <?= $esNuevo ? 'Agregar producto' : 'Modificar producto' ?>
                        </h2>
                        <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($estaEliminandoPanel): require __DIR__ . "/partes/resumen_eliminar.php"; endif; ?>
                        <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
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
                    <div class="mt-3"><label for="stock-minimo" class="form-label">Stock mínimo para avisos</label><input id="stock-minimo" name="stock_minimo" type="number" min="0" max="999999999" class="form-control" value="<?= (int) ($productoEditar['stock_minimo'] ?? 5) ?>" required></div>
                </div>
                <div class="modal-footer">
                    <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                        Cancelar
                    </a>
                    <button class="btn boton-sienra" type="submit">
                        <?= $esNuevo ? "Crear producto" : "Guardar cambios" ?>
                    </button>
                </div>

</fieldset></form>
        </div>
    </div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php if ($productoEliminar): ?>
<div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-producto" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="productos.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="sku" value="<?= escaparPanel($productoEliminar["sku"]) ?>">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="titulo-eliminar-producto">
                        Eliminar producto
                    </h2>
                    <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                    </a>
                </div>
                <div class="modal-body">
                    <?php if ($estaEliminandoPanel): require __DIR__ . "/partes/resumen_eliminar.php"; endif; ?>
                    <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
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
                    El producto quedará dado de baja. Sus lotes y facturas se conservarán.
                </p>
            </div>
            <div class="modal-footer">
                <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                    Cancelar
                </a>
                <button class="btn btn-danger" type="submit">
                    Eliminar producto
                </button>
            </div>
        
</fieldset></form>
    </div>
</div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
