<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php if ($confirmacionEliminarPanel !== null): ?>

    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block confirmacion-eliminar-panel" role="dialog" aria-modal="true" aria-labelledby="titulo-confirmacion-eliminar">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
                <form method="post" action="<?= escaparPanel($paginaConfirmacion) ?>">
                    <div class="modal-header">
                        <h2 id="titulo-confirmacion-eliminar" class="modal-title">Confirmar eliminación</h2>
                        <a class="btn-close" href="<?= escaparPanel($enlaceCancelar) ?>" aria-label="Cancelar eliminación"></a>
                    </div>
                    <div class="modal-body">
                        <p>¿Querés eliminar <strong><?= escaparPanel($descripcionEliminar) ?></strong>?</p>
                        <p>La baja conserva los datos y sus relaciones. El administrador puede consultar los registros dados de baja.</p>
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
