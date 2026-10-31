<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <?php require __DIR__ . "/partes/meta_actividad.php"; ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $verPago ? "Resumen del pedido" : "Mi carrito" ?> | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-panel pagina-agenda">
    <?php require __DIR__ . "/partes/encabezado_sitio.php"; ?>

    <main class="contenido-panel" id="contenido-panel">


        <div class="encabezado-contenido-panel">
            <span class="subtitulo-seccion">Carrito de <?= esc($nombreCompleto !== "" ? $nombreCompleto : $_SESSION["nombre_usuario"] ?? "") ?></span>
            <h1><?= $verPago ? "Resumen del pedido" : "Mi carrito" ?></h1>
        </div>

        <?php if ($mensaje): ?><div id="mensaje-tienda" class="alert alert-<?= esc($mensaje[0]) ?>" role="status"><?= esc($mensaje[1]) ?></div><?php endif; ?>
        <?php foreach ($avisos as $aviso): ?><div class="alert alert-warning" role="status"><?= esc($aviso) ?></div><?php endforeach; ?>

        <?php if ($items === []): ?>
            <section class="tarjeta-interna">
                <div class="estado-vacio"><strong>Tu carrito está vacío</strong><p>Mirá los productos disponibles y agregá lo que necesites.</p></div>
                <a class="btn boton-sienra" href="tienda.php">Ver productos</a>
            </section>
        <?php else: ?>
            <section class="tarjeta-interna mb-4">
                <!-- Bootstrap permite desplazar la tabla si el ancho de la pantalla no alcanza; los datos se mantienen completos. -->
                <div class="table-responsive">
                    <!-- Las filas provienen de una lista preparada; mostrar el listado no debe modificar los registros. -->
                    <table id="tabla-carrito" class="table tabla-usuarios align-middle mb-0">
                        <caption class="visually-hidden">Productos del carrito</caption>
                        <thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th class="text-end">Subtotal</th><?php if (!$verPago): ?><th></th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($item["imagen"]): ?><img class="miniatura-producto" src="<?= esc(TIENDA_RUTA_IMAGENES . $item["imagen"]) ?>" alt=""><?php else: ?><span class="miniatura-producto" aria-hidden="true">🐾</span><?php endif; ?>
                                        <strong><?= esc($item["nombre"]) ?></strong>
                                    </div>
                                </td>
                                <td><?= esc(tiendaMoneda($item["precio"])) ?></td>
                                <td>
                                    <?php if ($verPago): ?>
                                        <?= (int) $item["cantidad"] ?>
                                    <?php else: ?>
                                        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
                                        <form action="carrito.php" method="post" class="selector-cantidad">
                                            <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                                            <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="cambiar"><input type="hidden" name="sku" value="<?= esc($item["sku"]) ?>">
                                            <button name="delta" value="-1" <?= (int)$item["cantidad"]<=1 ? 'disabled' : '' ?> aria-label="Quitar una unidad de <?= esc($item["nombre"]) ?>">−</button>
                                            <output class="px-2"><?= (int) $item["cantidad"] ?></output>
                                            <button name="delta" value="1" aria-label="Agregar una unidad de <?= esc($item["nombre"]) ?>">+</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= esc(tiendaMoneda($item["subtotal"])) ?></td>
                                <?php if (!$verPago): ?>
                                <td>
                                    <form action="carrito.php" method="post" data-confirmar="¿Quitar este artículo del carrito?">
                                        <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="quitar"><input type="hidden" name="sku" value="<?= esc($item["sku"]) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Quitar</button>
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><th colspan="3" class="text-end"><?= $unidades ?> <?= $unidades === 1 ? "unidad" : "unidades" ?> · Total</th><th id="total-carrito" class="text-end fs-5"><?= esc(tiendaMoneda($total)) ?></th><?php if (!$verPago): ?><th></th><?php endif; ?></tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <?php if ($verPago): ?>
                <section class="tarjeta-interna mb-4">
                    <h2>Confirmar retiro y pago en la clínica</h2>
                    <p>Tu pedido quedará registrado y se descontarán las unidades disponibles. El pago se realiza al retirarlo en la clínica.</p>
                    <form method="post" action="carrito.php" data-confirmar="¿Confirmar este pedido para retiro y pago en la clínica?"><input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="confirmar_compra"><input type="hidden" name="confirmar" value="si"><button class="btn boton-sienra">Confirmar pedido de <?= esc(tiendaMoneda($total)) ?></button><a class="btn boton-borde-sienra ms-2" href="carrito.php">Revisar carrito</a></form>
                </section>
            <?php else: ?>
                <div class="d-flex flex-wrap gap-2 justify-content-between">
                    <div class="d-flex gap-2">
                        <a class="btn boton-borde-sienra" href="tienda.php">Seguir comprando</a>
                        <form action="carrito.php" method="post" data-confirmar="¿Vaciar todo el carrito?">
                            <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="vaciar">
                            <button class="btn btn-outline-danger" type="submit">Vaciar carrito</button>
                        </form>
                    </div>
                    <a id="boton-continuar-pago" class="btn boton-sienra" href="carrito.php?pago=1">Revisar y confirmar pedido</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
<script src="assets/js/confirmaciones.js" defer></script><?php if (isset($_SESSION["cedula_usuario"])): ?><script src="assets/js/avisos.js" defer></script><?php endif; ?>
</body>
</html>
