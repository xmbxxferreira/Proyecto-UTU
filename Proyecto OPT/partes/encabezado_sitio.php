<?php
// Encabezado de las páginas públicas de la tienda. Necesita: $sesionActiva, $conteoCarrito y $paginaSitio.
?>
<a class="saltar-contenido-panel" href="#contenido-panel">Ir al contenido</a>
<header class="encabezado-panel">
    <div class="contenedor-encabezado-panel">
        <a class="marca-sienra" href="index.php">
            <span class="logo-marca"><img src="assets/img/logo-sienra-provisional.png" alt="Logo de Veterinaria Sienra"></span>
            <span class="texto-marca"><span>Clínica Veterinaria</span><strong>Sienra</strong></span>
        </a>
        <div class="acciones-encabezado-panel">
            <a class="btn boton-borde-sienra" href="index.php">Inicio</a>
            <a class="btn <?= $paginaSitio === "productos" ? "boton-sienra" : "boton-borde-sienra" ?>" href="tienda.php">Productos</a>
            <a class="btn boton-borde-sienra" href="agenda.php">Agenda</a>
            <?php if ($sesionActiva): ?>
                <a class="btn <?= $paginaSitio === "carrito" ? "boton-sienra" : "boton-borde-sienra" ?>" href="carrito.php">
                    🛒 Carrito<?php if ($conteoCarrito > 0): ?> <span class="badge text-bg-secondary"><?= (int) $conteoCarrito ?></span><?php endif; ?>
                </a>
                <a class="btn boton-borde-sienra" href="perfil.php">Mi perfil</a>
                <a class="btn boton-borde-sienra" href="cerrar_sesion.php">Cerrar sesión</a>
            <?php else: ?>
                <a class="btn boton-borde-sienra" href="login.php">Ingresar</a>
                <a class="btn boton-sienra" href="registro.php">Registrarse</a>
            <?php endif; ?>
        </div>
    </div>
</header>
