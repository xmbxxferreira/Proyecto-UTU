<?php if (!defined("ACCESO_APLICACION")) exit; ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Confirmar cierre de sesión | Sienra</title><link href="assets/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/styles.css" rel="stylesheet"></head>
<body class="pagina-panel pagina-confirmar-salida">
<?php require __DIR__ . "/partes/encabezado_cuenta.php"; ?>
<main class="confirmacion-salida"><section class="tarjeta-interna"><h1 class="h3">¿Estás seguro de que querés cerrar sesión?</h1><p>Podés cancelar y seguir trabajando en tu cuenta.</p>
<?php if ($errorSalida): ?><p class="alert alert-danger"><?= htmlspecialchars($errorSalida,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<form method="post" class="d-flex flex-wrap justify-content-end gap-3 mt-4"><input type="hidden" name="token_salida" value="<?= htmlspecialchars($_SESSION['token_salida'],ENT_QUOTES,'UTF-8') ?>"><a class="btn boton-borde-sienra" href="<?= $volver ?>">Cancelar</a><button class="btn boton-sienra" type="submit">Sí, cerrar sesión</button></form></section></main></body></html>
