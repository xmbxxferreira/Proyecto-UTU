<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<div class="border-start border-danger border-4 rounded bg-light p-3 mb-3">
    <span class="small text-muted d-block">
        Registro que se va a eliminar
    </span>
    <strong>
        <?= escaparPanel($nombreEliminarPanel) ?>
    </strong>
</div>
