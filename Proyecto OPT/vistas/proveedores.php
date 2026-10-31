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
    <div class="bloque-filtros-panel">
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form class="row g-3 align-items-end" action="proveedores.php" method="get">
            <div class="col-12 col-md-8">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                <label class="form-label" for="campo-busqueda-proveedores">
                    Buscar proveedor
                </label>
                <input id="campo-busqueda-proveedores" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Nombre, correo, teléfono o identificador">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="proveedores.php">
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
                        Proveedor
                    </th>
                    <th>
                        Correo
                    </th>
                    <th>
                        Teléfonos
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaProveedores): ?>
                    <tr>
                        <td colspan="5">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($listaProveedores as $proveedor): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($proveedor["id_proveedor"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($proveedor["nombre"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($proveedor["correo"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($proveedor["telefonos"] ?? "Sin teléfonos") ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm boton-borde-sienra" href="proveedores.php?editar=<?= (int) $proveedor["id_proveedor"] ?>">
                                <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                            </a>
                            <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="proveedores.php?eliminar=<?= (int) $proveedor["id_proveedor"] ?>">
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
<?php if ($proveedorEditar): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-editar-proveedor" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="proveedores.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : 'modificar' ?>">
                    <input type="hidden" name="id_proveedor" value="<?= (int) $proveedorEditar["id_proveedor"] ?>">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-editar-proveedor">
                            <?= $esNuevo ? 'Agregar proveedor' : 'Modificar proveedor' ?>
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
                    <label class="form-label" for="campo-nombre-proveedor">
                        Nombre
                    </label>
                    <input id="campo-nombre-proveedor" class="form-control mb-3" name="nombre" maxlength="100" value="<?= escaparPanel($proveedorEditar["nombre"]) ?>" required>
                    <label class="form-label" for="campo-correo-proveedor">
                        Correo
                    </label>
                    <input id="campo-correo-proveedor" class="form-control mb-3" type="email" name="correo" maxlength="150" value="<?= escaparPanel($proveedorEditar["correo"]) ?>" required>
                    <label class="form-label" for="campo-telefonos-proveedor">
                        Teléfonos
                    </label>
                    <textarea id="campo-telefonos-proveedor" class="form-control" name="telefonos" rows="4" maxlength="5000" aria-describedby="ayuda-telefonos-proveedor"><?= escaparPanel($textoTelefonos) ?></textarea>
                    <div id="ayuda-telefonos-proveedor" class="form-text">
                        Escribí un teléfono por renglón. Si quitás uno de la lista, se eliminará al guardar.
                    </div>
                </div>
                <div class="modal-footer">
                    <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                        Cancelar
                    </a>
                    <button class="btn boton-sienra" type="submit">
                        <?= $esNuevo ? "Crear proveedor" : "Guardar cambios" ?>
                    </button>
                </div>
            
</fieldset></form>
        </div>
    </div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php if ($proveedorEliminar): ?>
<div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-proveedor" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="proveedores.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="id_proveedor" value="<?= (int) $proveedorEliminar["id_proveedor"] ?>">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="titulo-eliminar-proveedor">
                        Eliminar proveedor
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
                    ¿Querés eliminar a
                    <strong>
                        <?= escaparPanel($proveedorEliminar["nombre"]) ?>
                    </strong>
                    y sus teléfonos?
                </p>
                <p class="mb-0">
                    El proveedor quedará dado de baja. Sus lotes de productos y vacunas se conservarán.
                </p>
            </div>
            <div class="modal-footer">
                <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                    Cancelar
                </a>
                <button class="btn btn-danger" type="submit">
                    Eliminar proveedor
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
