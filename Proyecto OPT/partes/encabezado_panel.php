<?php require_once __DIR__ . "/../config/areas_panel.php"; ?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            <?= escaparPanel($tituloPanel) ?>
            | Clínica Veterinaria Sienra
        </title>
        <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/styles.css">
    </head>
    <body class="pagina-panel <?= $confirmacionEliminarPanel !== null ? 'tiene-confirmacion-eliminar' : '' ?>">
        <!-- Encabezado compartido por las páginas del panel. -->
        <a class="saltar-contenido-panel" href="#contenido-panel">
            Ir al contenido
        </a>
        <header class="encabezado-panel">
            <div class="contenedor-encabezado-panel">
                <a class="marca-sienra" href="index.php">
                    <span class="logo-marca">
                        <img src="assets/img/logo-sienra-provisional.png" alt="Logo de Veterinaria Sienra">
                    </span>
                    <span class="texto-marca">
                        <span>
                            Clínica Veterinaria
                        </span>
                        <strong>
                            Sienra
                        </strong>
                    </span>
                </a>
                <div class="acciones-encabezado-panel">
                    <a class="btn boton-borde-sienra" href="index.php">
                        Ir al sitio
                    </a>
                    <a class="btn boton-borde-sienra" href="perfil.php">
                        Mi perfil
                    </a>
                    <a class="btn boton-sienra" href="cerrar_sesion.php">
                        Cerrar sesión
                    </a>
                </div>
            </div>
        </header>
        <div class="estructura-panel">
            <aside class="barra-lateral-panel">
                <div class="encabezado-lateral-panel">
                    <span>
                        Panel de control
                    </span>
                    <strong>
                        Administración
                    </strong>
                </div>
                <!-- Los registros dependientes se editan desde su entidad principal. -->
                <div class="d-none d-md-block">
                    <?php require __DIR__ . "/menu_panel.php"; ?>
                </div>
                <!-- En el celular, el menú completo se abre solo cuando hace falta. -->
                <details class="menu-movil-panel d-md-none">
                    <summary>
                        Elegir área de trabajo
                    </summary>
                    <?php require __DIR__ . "/menu_panel.php"; ?>
                </details>
            </aside>
            <main id="contenido-panel" class="contenido-panel">
                <nav class="ruta-panel" aria-label="Ubicación actual">
                    <a href="inicio_panel.php">
                        Panel de control
                    </a>
                    <?php if ($seccionPanel !== "inicio"): ?>
                        <span aria-hidden="true">
                            /
                        </span>
                        <span>
                            <?= escaparPanel($nombreAreaPanel) ?>
                        </span>
                        <span aria-hidden="true">
                            /
                        </span>
                        <span aria-current="page">
                            <?= escaparPanel($tituloPanel) ?>
                        </span>
                    <?php endif; ?>
                </nav>
                <div class="encabezado-contenido-panel">
                    <span class="subtitulo-seccion">
                        <?= escaparPanel($nombreAreaPanel) ?>
                    </span>
                    <h1>
                        <?= escaparPanel($tituloPanel) ?>
                    </h1>
                    <p>
                        <?= escaparPanel($descripcionPanel) ?>
                    </p>
                </div>
                <?php if ($datosSeccionPanel && count($areasPanel[$areaActualPanel]["secciones"]) > 1): ?>
                    <nav class="accesos-relacionados-panel" aria-label="Otras funciones de <?= escaparPanel($nombreAreaPanel) ?>">
                        <span>
                            En esta área
                        </span>
                        <?php foreach ($areasPanel[$areaActualPanel]["secciones"] as $claveSeccion): ?>
                            <?php $seccion = $seccionesPanel[$claveSeccion]; ?>
                        <a class="<?= $seccionPanel === $claveSeccion ? 'activo' : '' ?>" href="<?= escaparPanel($seccion['pagina']) ?>" <?= $seccionPanel === $claveSeccion ? 'aria-current="page"' : '' ?>>
                            <?= escaparPanel($seccion["nombre"]) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <?php endif; ?>
                <?php require __DIR__ . "/advertencias_panel.php"; ?>
                <?php if ($errorPanel !== ""): ?>
                <div class="alert alert-danger" role="alert">
                    <?= escaparPanel($errorPanel) ?>
                </div>
                <?php endif; ?>
            <?php if ($mensajePanel !== ""): ?>
                <div class="alert alert-success" role="status">
                    <?= escaparPanel($mensajePanel) ?>
                </div>
            <?php endif; ?>
