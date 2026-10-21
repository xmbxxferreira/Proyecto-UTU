<?php if ($confirmacionEliminarPanel !== null): ?>
    <?php
    // Solo admite las tres bajas que se solicitan desde otro formulario.
    $accionConfirmada = $confirmacionEliminarPanel["accion"];
    if ($accionConfirmada === "eliminar_linea") {
        $paginaConfirmacion = "facturas.php";
        $enlaceCancelar = "facturas.php?editar=" . (int) $confirmacionEliminarPanel["num_factura"];
        $descripcionEliminar = "la línea " . (int) $confirmacionEliminarPanel["id_detalle"] . " de la factura " . (int) $confirmacionEliminarPanel["num_factura"];
    } else {
        $paginaConfirmacion = "historias_clinicas.php";
        $enlaceCancelar = "historias_clinicas.php?editar=" . (int) $confirmacionEliminarPanel["id_mascota"];
        $descripcionEliminar = $accionConfirmada === "eliminar_historia"
            ? "la historia clínica de la mascota " . (int) $confirmacionEliminarPanel["id_mascota"]
            : "el antecedente: " . ($confirmacionEliminarPanel["descripcion"] ?? "registro seleccionado");
    }
    ?>
    <div class="modal show d-block confirmacion-eliminar-panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-confirmacion-eliminar">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="<?= escaparPanel($paginaConfirmacion) ?>">
                    <div class="modal-header">
                        <h2 id="titulo-confirmacion-eliminar" class="modal-title">Confirmar eliminación</h2>
                        <a class="btn-close" href="<?= escaparPanel($enlaceCancelar) ?>" aria-label="Cancelar eliminación"></a>
                    </div>
                    <div class="modal-body">
                        <p>¿Querés eliminar <strong><?= escaparPanel($descripcionEliminar) ?></strong>?</p>
                        <p>Esta acción no se puede deshacer. Los registros relacionados se conservan y pueden impedir la eliminación.</p>
                        <?php foreach ($confirmacionEliminarPanel as $nombreCampo => $valorCampo): ?>
                            <?php if ($nombreCampo !== "confirmar"): ?>
                                <input type="hidden" name="<?= escaparPanel($nombreCampo) ?>" value="<?= escaparPanel($valorCampo) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <input type="hidden" name="confirmar" value="si">
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="<?= escaparPanel($enlaceCancelar) ?>">Cancelar</a>
                        <button class="btn btn-danger" type="submit">Eliminar registro</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal-backdrop show fondo-confirmacion-panel"></div>
<?php endif; ?>
