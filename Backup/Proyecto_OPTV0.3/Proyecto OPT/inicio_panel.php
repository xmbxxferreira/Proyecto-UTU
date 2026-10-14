<?php

$tituloPanel = "Panel de control";
$seccionPanel = "inicio";
$descripcionPanel = "Elegí el área en la que necesitás trabajar.";
require_once __DIR__ . "/config/panel.php";
require_once __DIR__ . "/config/areas_panel.php";

// Cuenta los registros reales; los nombres de tabla provienen de la lista fija.
$cantidadesPanel = [];

foreach ($seccionesPanel as $claveSeccion => $seccion) {
    $resultadoCantidad = $conexion->query("SELECT COUNT(*) AS cantidad FROM " . $seccion["tabla"]);
    $cantidadesPanel[$claveSeccion] = (int) $resultadoCantidad->fetch_assoc()["cantidad"];
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
<!-- Las tarjetas reúnen las funciones de una misma área. -->
<section class="inicio-areas-panel" aria-label="Áreas de administración">
    <?php foreach ($areasPanel as $claveArea => $area): ?>
        <article class="tarjeta-area-panel">
            <div class="titulo-area-panel">
                <span class="etiqueta-panel">Área de trabajo</span>
                <h2><?= escaparPanel($area["nombre"]) ?></h2>
                <p><?= escaparPanel($area["descripcion"]) ?></p>
            </div>
            <div class="accesos-area-panel">
                <?php foreach ($area["secciones"] as $claveSeccion): ?>
                    <?php $seccion = $seccionesPanel[$claveSeccion]; ?>
                    <a class="acceso-area-panel" href="<?= escaparPanel($seccion['pagina']) ?>">
                        <span>
                            <strong><?= escaparPanel($seccion["nombre"]) ?></strong>
                            <small><?= escaparPanel($seccion["descripcion"]) ?></small>
                        </span>
                        <span class="contador-area-panel" aria-label="<?= $cantidadesPanel[$claveSeccion] ?> <?= $cantidadesPanel[$claveSeccion] === 1 ? 'registro' : 'registros' ?>">
                            <?= $cantidadesPanel[$claveSeccion] ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
