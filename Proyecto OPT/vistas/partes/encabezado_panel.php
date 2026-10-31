<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php require_once dirname(__DIR__, 2) . "/config/areas_panel.php"; $esClientePanel=$rolPanel==="cliente"; ?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <?php require __DIR__ . "/meta_actividad.php"; ?>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            <?= escaparPanel($tituloPanel) ?>
            | Clínica Veterinaria Sienra
        </title>
        <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
        <link href="assets/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/styles.css">
    </head>
    <body class="pagina-panel <?= $esClientePanel ? 'pagina-cuenta' : '' ?> <?= $confirmacionEliminarPanel !== null ? 'tiene-confirmacion-eliminar' : '' ?>">
        <!-- Encabezado compartido por las páginas del panel. -->
        <header class="encabezado-panel" <?= $hayVentanaPanel ? 'inert' : '' ?>>
            <div class="contenedor-encabezado-panel">
                <?php require __DIR__ . "/marca_y_panel.php"; ?>
                <div class="acciones-encabezado-panel">
                    <?php
                    // El portal de mascotas no necesita enlaces a sí mismo, Agenda o Tienda.
                    // El menú administrativo conserva sus iconos y sus permisos anteriores.
                    $contextoCuenta=$esClientePanel ? "mi_clinica" : "panel";
                    $mostrarCampanaCuenta=!$esClientePanel;
                    require __DIR__ . "/acciones_cuenta.php";
                    ?>
                </div>
            </div>
        </header>
        <div class="estructura-panel">
            <?php if (!$esClientePanel): ?><aside class="barra-lateral-panel" <?= $hayVentanaPanel ? 'inert' : '' ?>>
                <div class="encabezado-lateral-panel">
                    <span>
                        Panel de control
                    </span>
                    <strong>
                        <?= escaparPanel($nombresRoles[$rolPanel]) ?>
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
            </aside><?php endif; ?>
            <main id="contenido-panel" class="contenido-panel">
                <div <?= $hayVentanaPanel ? 'inert' : '' ?>>
                    <div class="encabezado-contenido-panel">
                        <h1>
                            <?= escaparPanel($tituloPanel) ?>
                        </h1>
                        <p>
                            <?= escaparPanel($descripcionPanel) ?>
                        </p>
                    </div>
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
            </div>
