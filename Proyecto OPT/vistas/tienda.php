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
    <title>Productos | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-panel pagina-agenda">
    <?php require __DIR__ . "/partes/encabezado_sitio.php"; ?>

    <main class="contenido-panel" id="contenido-panel">


        <div class="encabezado-contenido-panel">
            <span class="subtitulo-seccion">Tienda de la clínica</span>
            <h1>Tienda online</h1>
            <p>Alimento, accesorios y cuidado para tu mascota. Elegí la cantidad y agregá al carrito.</p>
        </div>

        <?php if ($mensaje): ?>
            <div id="mensaje-tienda" class="alert alert-<?= esc($mensaje[0]) ?>" role="status">
                <?= esc($mensaje[1]) ?>
                <?php if ($mensaje[0] === "success" && str_contains($mensaje[1], "al carrito")): ?> <a href="carrito.php">Ver carrito</a><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($errores !== []): ?>
            <div class="alert alert-danger" role="alert"><?php foreach ($errores as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <?php if ($esAdmin && $modoFormulario !== ""): ?>
        <!-- ===== Administrador: agregar o editar un producto ===== -->
        <section class="tarjeta-interna mb-4" id="formulario-producto">
            <h2><?= $modoFormulario === "nuevo" ? "Agregar producto" : "Editar producto" ?></h2>
            <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
            <form action="tienda.php" method="post" enctype="multipart/form-data" class="row g-3">
                <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="guardar_producto">
                <input type="hidden" name="modo" value="<?= esc($modoFormulario) ?>">
                <div class="col-12">
                    <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                    <label class="form-label" for="p-sku">Producto del inventario</label>
                    <select id="p-sku" name="sku" class="form-select" required>
                        <option value="">Seleccioná un producto</option>
                        <?php foreach ($productosInventario as $opcionProducto): ?>
                            <option value="<?= esc($opcionProducto['sku']) ?>" <?= $formulario['sku'] === $opcionProducto['sku'] ? 'selected' : '' ?>><?= esc($opcionProducto['nombre'] . ' · ' . $opcionProducto['sku'] . ' · ' . tiendaMoneda($opcionProducto['precio'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-text">El nombre, SKU, precio y stock se toman del inventario. <a href="productos.php?nuevo=1">Crear producto en inventario</a></p>
                </div>
                <div class="col-12"><label class="form-label" for="p-descripcion">Descripción (opcional)</label><input id="p-descripcion" name="descripcion" class="form-control" maxlength="200" value="<?= esc($formulario["descripcion"]) ?>"></div>
                <div class="col-12 col-md-8">
                    <label class="form-label" for="p-imagen">Imagen (JPG, PNG o WEBP, hasta 2 MB)</label>
                    <input id="p-imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
                    <?php if ($modoFormulario === "editar" && $formulario["imagen"]): ?>
                        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="p-quitar" name="quitar_imagen" value="1"><label class="form-check-label" for="p-quitar">Quitar la imagen actual</label></div>
                    <?php endif; ?>
                </div>
                <?php if ($modoFormulario === "editar" && $formulario["imagen"]): ?>
                    <div class="col-12 col-md-4"><img class="rounded" style="max-height:6rem" src="<?= esc(TIENDA_RUTA_IMAGENES . $formulario["imagen"]) ?>" alt="Imagen actual de <?= esc($formulario["nombre"]) ?>"></div>
                <?php endif; ?>
                <div class="col-12 d-flex gap-2 justify-content-end">
                    <a class="btn boton-borde-sienra" href="tienda.php">Cancelar</a>
                    <button class="btn boton-sienra" type="submit"><?= $modoFormulario === "nuevo" ? "Agregar producto" : "Guardar cambios" ?></button>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <form method="get" action="tienda.php" class="row g-2 mb-4">
            <div class="col"><label class="visually-hidden" for="q">Buscar producto</label><input id="q" name="q" type="search" class="form-control" placeholder="Buscar producto" value="<?= esc($busqueda) ?>"></div>
            <div class="col-auto"><button class="btn boton-borde-sienra" type="submit">Buscar</button></div>
            <?php if ($esAdmin): ?><div class="col-auto"><a class="btn boton-sienra" href="tienda.php?nuevo=1#formulario-producto">Agregar producto</a></div><?php endif; ?>
        </form>

        <?php if ($productos === []): ?>
            <div class="tarjeta-interna"><div class="estado-vacio"><strong>No hay productos disponibles</strong><?= $busqueda !== "" ? "<p>Probá con otra búsqueda.</p>" : "" ?></div></div>
        <?php endif; ?>

        <div class="cuadricula-productos">
            <?php foreach ($productos as $p): $maximo = tiendaMaximo($p["stock"]); ?>
                <article class="tarjeta-producto">
                    <?php if ($p["imagen"]): ?>
                        <img class="imagen-producto" src="<?= esc(TIENDA_RUTA_IMAGENES . $p["imagen"]) ?>" alt="<?= esc($p["nombre"]) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="imagen-producto" aria-hidden="true">🐾</div>
                    <?php endif; ?>
                    <div class="cuerpo-producto">
                        <h2 class="h5 mb-0"><?= esc($p["nombre"]) ?></h2>
                        <?php if ($p["descripcion"]): ?><p class="mb-0 text-muted small"><?= esc($p["descripcion"]) ?></p><?php endif; ?>
                        <div class="precio-producto"><?= esc(tiendaMoneda($p["precio"])) ?></div>

                        <?php if ($maximo === 0): ?>
                            <span class="insignia-rol align-self-start">Sin stock</span>
                        <?php else: ?>
                            <?php if ($maximo <= 5): ?><span class="small text-danger">¡Quedan solo <?= $maximo ?>!</span><?php endif; ?>
                            <?php if ($sesionActiva): ?>
                                <form action="tienda.php" method="post" class="mt-auto d-flex flex-wrap gap-2 align-items-center">
                                    <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="agregar"><input type="hidden" name="sku" value="<?= esc($p["sku"]) ?>">
                                    <div class="selector-cantidad">
                                        <button type="button" data-paso="-1" aria-label="Quitar una unidad de <?= esc($p["nombre"]) ?>">−</button>
                                        <input type="number" name="cantidad" value="1" min="1" max="<?= $maximo ?>" aria-label="Cantidad de <?= esc($p["nombre"]) ?>">
                                        <button type="button" data-paso="1" aria-label="Agregar una unidad de <?= esc($p["nombre"]) ?>">+</button>
                                    </div>
                                    <button class="btn boton-sienra flex-grow-1" type="submit">Agregar al carrito</button>
                                </form>
                            <?php else: ?>
                                <a class="btn boton-borde-sienra mt-auto" href="login.php">Ingresá para comprar</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($esAdmin): ?>
                            <div class="d-flex justify-content-between align-items-center small border-top pt-2">
                                <span>Stock: <strong><?= (int) $p["stock"] ?></strong></span>
                                <a href="tienda.php?editar=<?= esc(urlencode($p["sku"])) ?>#formulario-producto">Editar</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($esAdmin): ?><p class="mt-4 text-muted">El stock sale de los lotes de productos (sin contar los vencidos). <a href="lotes_productos.php">Gestionar lotes</a></p><?php endif; ?>
    </main>

    <script src="assets/js/tienda.js" defer></script>
<?php if (isset($_SESSION["cedula_usuario"])): ?><script src="assets/js/avisos.js" defer></script><?php endif; ?>
</body>
</html>

