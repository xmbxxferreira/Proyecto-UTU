<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php
// Encabezado de las páginas públicas de la tienda. Necesita: $sesionActiva, $conteoCarrito y $paginaSitio.
?>
<a class="visually-hidden-focusable" href="#contenido-panel">Ir al contenido</a>
<header class="encabezado-panel">
    <div class="contenedor-encabezado-panel">
        <?php require __DIR__ . "/marca_y_panel.php"; ?>
        <div class="acciones-encabezado-panel">
            <?php if ($sesionActiva): ?>
                <?php if ($paginaSitio!=="carrito"): ?>
                <a class="btn <?= $paginaSitio === 'carrito' ? 'boton-sienra' : 'boton-borde-sienra' ?> d-inline-flex align-items-center gap-2" href="carrito.php" <?= $paginaSitio === 'carrito' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M2 3h3l3 12h11l3-8H6"></path>
                        <circle cx="9" cy="20" r="1"></circle>
                        <circle cx="19" cy="20" r="1"></circle>
                    </svg>
                    Ver carrito <span class="badge text-bg-light"><?= (int) $conteoCarrito ?></span>
                </a>
                <?php else: ?>
                <!-- Al estar dentro del carrito, el acceso útil es volver al catálogo. -->
                <a class="btn boton-borde-sienra" href="tienda.php">Tienda online</a>
                <?php endif; ?>
                <?php $contextoCuenta=$paginaSitio==="carrito" ? "carrito" : "tienda"; require __DIR__ . "/acciones_cuenta.php"; ?>
            <?php else: ?>
                <a class="btn boton-borde-sienra" href="index.php">Inicio</a>
                <a class="btn boton-borde-sienra" href="login.php">Ingresar</a>
                <a class="btn boton-sienra" href="registro.php">Registrarse</a>
            <?php endif; ?>
        </div>
    </div>
</header>

