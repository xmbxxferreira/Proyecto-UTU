<!-- Cada área se despliega con HTML, sin JavaScript propio. -->
<nav class="menu-lateral-panel" aria-label="Áreas del panel">
    <a class="enlace-menu-panel enlace-inicio-panel <?= $seccionPanel === 'inicio' ? 'activo' : '' ?>" href="inicio_panel.php" <?= $seccionPanel === 'inicio' ? 'aria-current="page"' : '' ?>>
        Inicio del panel
    </a>
    <?php foreach ($areasPanel as $claveArea => $area): ?>
        <details class="grupo-menu-panel <?= $areaActualPanel === $claveArea ? 'grupo-activo' : '' ?>" <?= $areaActualPanel === $claveArea ? 'open' : '' ?>>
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
    <?php endforeach; ?>
</nav>
