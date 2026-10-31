<?php
// Solo los clientes tienen cierre por inactividad; los sondeos no reinician el plazo.
if (!defined("ACCESO_APLICACION")) exit;
if (isset($_SESSION["cedula_usuario"])): ?>
<meta name="token-actividad" content="<?= htmlspecialchars($_SESSION['token_actividad'],ENT_QUOTES,'UTF-8') ?>">
<?php if (($_SESSION["rol_usuario"] ?? "cliente")==="cliente"): ?>
<meta name="inactividad-cliente" content="<?= (int)$configuracionApp['inactividad'] ?>">
<?php endif; endif; ?>
