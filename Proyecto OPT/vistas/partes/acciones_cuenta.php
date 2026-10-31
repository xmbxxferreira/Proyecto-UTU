<?php
// Accesos compactos compartidos. Los permisos se siguen comprobando en el servidor.
if (!defined("ACCESO_APLICACION")) exit;
$rolCuenta=$_SESSION["rol_usuario"] ?? "";
// La vista indica dónde estamos. No se toma este valor desde GET ni desde POST.
// Así, los enlaces de una cuenta no se repiten en pantallas donde no hacen falta.
$contextoCuenta=$contextoCuenta ?? "panel";
$mostrarMascotasCuenta=$rolCuenta==="cliente" && $contextoCuenta==="inicio";
$mostrarPerfilCuenta=in_array($contextoCuenta,["inicio","panel"],true);
$mostrarInicioCuenta=$contextoCuenta!=="inicio";
// El cierre sigue disponible también dentro del portal personal del cliente.
$mostrarSalidaCuenta=true;
$campanaCuenta=$contextoCuenta==="panel" && !empty($mostrarCampanaCuenta) && $rolCuenta!=="cliente" && tienePermiso($rolCuenta,"avisos") && (tienePermiso($rolCuenta,"citas") || tienePermiso($rolCuenta,"llegadas"));
// El separador se usa si hay un icono u otro acceso antes de Inicio/Salida.
$separarSalidaCuenta=$mostrarMascotasCuenta || $mostrarPerfilCuenta || $campanaCuenta || in_array($contextoCuenta,["tienda","carrito"],true);
// Se usa una sola inicial, aunque el nombre tenga tildes o sea más largo.
$nombreCuenta=trim($_SESSION["nombre"] ?? $_SESSION["nombre_usuario"] ?? "");
$inicialCuenta=mb_strtoupper(mb_substr($nombreCuenta!=="" ? $nombreCuenta : "Usuario",0,1,"UTF-8"),"UTF-8");
?>
<?php if ($mostrarMascotasCuenta): ?>
<a class="btn boton-borde-sienra acceso-mascotas" href="mi_clinica.php">Mis mascotas</a>
<?php endif; ?>
<?php if ($campanaCuenta): ?>
<a class="boton-icono-cuenta campana-avisos" href="avisos.php" aria-label="Mis avisos" title="Mis avisos">
    <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
    <span id="cantidad-avisos" class="punto-avisos" hidden aria-hidden="true"></span>
</a>
<?php endif; ?>
<?php if ($mostrarPerfilCuenta): ?>
<a class="boton-icono-cuenta" href="perfil.php" aria-label="Mi perfil" title="<?= htmlspecialchars("Mi perfil: ".$nombreCuenta,ENT_QUOTES,"UTF-8") ?>">
    <span class="inicial-cuenta" aria-hidden="true"><?= htmlspecialchars($inicialCuenta,ENT_QUOTES,"UTF-8") ?></span>
</a>
<?php endif; ?>
<!-- La pantalla actual decide si necesita volver al inicio o cerrar la sesión. -->
<span class="acciones-sesion <?= $separarSalidaCuenta ? '' : 'sin-separador' ?>">
    <?php if ($mostrarInicioCuenta): ?><a class="btn boton-borde-sienra" href="index.php">Inicio</a><?php endif; ?>
    <?php if ($mostrarSalidaCuenta): ?><a class="btn boton-sienra" href="cerrar_sesion.php">Cerrar sesión</a><?php endif; ?>
</span>
