<?php
// La marca y el acceso de trabajo ocupan siempre el lado izquierdo de la cabecera.
// Mostrar el enlace no sustituye la comprobación de permisos de la página del panel.
if (!defined("ACCESO_APLICACION")) exit;
$rolCabecera=$_SESSION["rol_usuario"] ?? "";
?>
<div class="marca-y-panel">
    <a class="marca-sienra" href="index.php">
        <span class="logo-marca"><img src="assets/img/logo-sienra-provisional.png" alt="Logo de Clínica Veterinaria Sienra"></span>
        <span class="texto-marca"><span>Clínica Veterinaria</span><strong>Sienra</strong></span>
    </a>
    <?php if (isset($_SESSION["cedula_usuario"]) && $rolCabecera!=="cliente" && tienePermiso($rolCabecera,"inicio")): ?>
        <a class="enlace-panel-administrador" href="inicio_panel.php">Panel de control</a>
    <?php endif; ?>
</div>
