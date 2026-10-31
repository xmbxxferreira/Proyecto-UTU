<?php
// Cabecera de las pantallas de cuenta que no utilizan el menú del panel.
if (!defined("ACCESO_APLICACION")) exit;
?>
<header class="encabezado-panel">
    <div class="contenedor-encabezado-panel">
        <?php require __DIR__ . "/marca_y_panel.php"; ?>
        <div class="acciones-encabezado-panel">
            <?php $contextoCuenta="cuenta"; require __DIR__ . "/acciones_cuenta.php"; ?>
        </div>
    </div>
</header>
