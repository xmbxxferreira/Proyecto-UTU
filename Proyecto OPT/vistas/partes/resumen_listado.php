<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<div class="resumen-listado-panel">
    <div>
        <p class="mb-0">
            Mostrando <?= $primerResultadoPanel ?>–<?= $ultimoResultadoPanel ?> de <?= $cantidadRegistros ?> resultados
        </p>
    </div>
    <span class="cantidad-listado-panel">
        <?= $cantidadRegistros ?>
        <?= $cantidadRegistros === 1 ? "registro" : "registros" ?>
    </span>
</div>
