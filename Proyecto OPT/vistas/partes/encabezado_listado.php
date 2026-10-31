<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<!-- El alta queda separada de los filtros del listado. -->
<div class="encabezado-listado-panel">
    <?php if ($datosSeccionPanel["alta"] !== "" && puedePanel("crear")): ?>
        <a id="boton-agregar-<?= escaparPanel($seccionPanel) ?>" class="btn boton-sienra" href="<?= escaparPanel($datosSeccionPanel['alta']) ?>">
            <span aria-hidden="true">
                +
            </span>
            <?= escaparPanel($datosSeccionPanel["boton"]) ?>
        </a>
    <?php endif; ?>
</div>
