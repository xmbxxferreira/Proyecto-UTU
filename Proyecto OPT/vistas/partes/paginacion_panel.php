<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php if (($totalPaginasPanel ?? 1) > 1): ?>
    <nav class="d-flex flex-wrap gap-2 align-items-center justify-content-end mt-3" aria-label="Páginas del listado">
        <?php if ($paginaActualPanel > 1): ?>
            <a class="btn btn-sm boton-borde-sienra" href="<?= escaparPanel(enlacePaginaPanel($paginaActualPanel - 1)) ?>">
                Anterior
            </a>
        <?php endif; ?>
        <span class="small">
            Página <?= $paginaActualPanel ?> de <?= $totalPaginasPanel ?>
        </span>
        <?php if ($paginaActualPanel < $totalPaginasPanel): ?>
            <a class="btn btn-sm boton-borde-sienra" href="<?= escaparPanel(enlacePaginaPanel($paginaActualPanel + 1)) ?>">
                Siguiente
            </a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
