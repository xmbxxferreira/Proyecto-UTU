<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<!-- Cada área se despliega con HTML, sin JavaScript propio. -->
<nav class="menu-lateral-panel" aria-label="Áreas del panel">
    <?php if (tienePermiso($rolPanel,"inicio")): ?>
    <a class="enlace-menu-panel enlace-inicio-panel <?= $seccionPanel === 'inicio' ? 'activo' : '' ?>" href="inicio_panel.php" <?= $seccionPanel === 'inicio' ? 'aria-current="page"' : '' ?>>
        Inicio del panel
    </a>
    <?php endif; ?>
    <?php foreach ($areasPanel as $claveArea => $area): ?>
        <?php if (count($area["secciones"]) === 1): ?>
            <?php $seccionDirecta = $area["secciones"][0]; ?>
            <a class="enlace-menu-panel <?= in_array($claveArea,['facturacion','administracion'],true) ? 'separacion-menu-panel' : '' ?> <?= $seccionPanel === $seccionDirecta ? 'activo' : '' ?>" href="<?= escaparPanel($seccionesPanel[$seccionDirecta]['pagina']) ?>" <?= $seccionPanel === $seccionDirecta ? 'aria-current="page"' : '' ?>>
                <?= escaparPanel($area["nombre"]) ?>
            </a>
        <?php else: ?>
        <details class="grupo-menu-panel <?= in_array($claveArea,['facturacion','administracion'],true) ? 'separacion-menu-panel' : '' ?> <?= $areaActualPanel === $claveArea ? 'grupo-activo' : '' ?>" <?= $areaActualPanel === $claveArea ? 'open' : '' ?>>
            <summary>
                <?= escaparPanel($area["nombre"]) ?>
                <span class="flecha-menu-panel" aria-hidden="true"></span>
            </summary>
            <div class="enlaces-area-panel">
                <?php foreach ($area["secciones"] as $claveSeccion): ?>
                    <?php $seccion = $seccionesPanel[$claveSeccion]; ?>
                    <a class="enlace-menu-panel <?= $seccionPanel === $claveSeccion ? 'activo' : '' ?>" href="<?= escaparPanel($seccion['pagina']) ?>" <?= $seccionPanel === $claveSeccion ? 'aria-current="page"' : '' ?>>
                        <?= escaparPanel($seccion["nombre"]) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </details>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
