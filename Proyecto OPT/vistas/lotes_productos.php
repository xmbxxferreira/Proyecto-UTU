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
    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
    <form id="formulario-busqueda-lotes-productos" method="get" action="lotes_productos.php" class="row g-3 align-items-end">
        <div class="col-md-8">
            <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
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
                            <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                        </a>
                        <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="lotes_productos.php?eliminar=<?= (int) $registro["id_lote_producto"] ?>">
                            Eliminar
                        </a><?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . "/partes/paginacion_panel.php"; ?>
</section>
<?php if ($esNuevo || $hayRegistro): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="formulario-registro" method="post" action="lotes_productos.php">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-ventana">
                            <?= $accion === "eliminar" ? "Eliminar" : ($esNuevo ? "Agregar" : "Modificar") ?>
                            lote de producto
                        </h2>
                        <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($estaEliminandoPanel): require __DIR__ . "/partes/resumen_eliminar.php"; endif; ?>
                        <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
                        <?php if ($errorPanel !== ""): ?>
                        <div class="alert alert-danger">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                    <?php endif; ?>
                    <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="id_lote_producto" value="<?= $idSeleccionado ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? "agregar" : escaparPanel($accion) ?>">
                    <?php if ($accion === "eliminar"): ?>
                        <p>
                            ¿Querés dar de baja este registro? Los datos y sus relaciones se conservarán.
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
                                <label for="fecha-envase" class="form-label">Fecha de envase (opcional)</label>
                                <input id="fecha-envase" name="fecha_envase" type="date" class="form-control" value="<?= escaparPanel($datos['fecha_envase'] ?? '') ?>">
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
                    <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                        Cancelar
                    </a>
                    <button class="btn <?= $accion === "eliminar" ? "btn-danger" : "boton-sienra" ?>" type="submit">
                        <?= $accion === "eliminar" ? "Eliminar registro" : "Guardar" ?>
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
