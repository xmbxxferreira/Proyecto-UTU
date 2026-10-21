<?php

require_once __DIR__ . "/config/sesion.php";
require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/config/tienda.php";

// Productos a la venta. Todos ven el catálogo y los usuarios con sesión pueden agregar al carrito.
// El administrador, además, agrega y edita productos desde esta misma página.
iniciarSesionSegura();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function esc($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function consulta($conexion, $sql, $valores = [])
{
    $sentencia = $conexion->prepare($sql);
    if ($valores) {
        $sentencia->bind_param(str_repeat("s", count($valores)), ...$valores);
    }
    $sentencia->execute();
    return $sentencia;
}

function terminar($destino, $tipo, $texto)
{
    $_SESSION["mensaje_tienda"] = [$tipo, $texto];
    header("Location: " . $destino);
    exit;
}

$sesionActiva = isset($_SESSION["cedula_usuario"]);
$cedula = $_SESSION["cedula_usuario"] ?? "";
$esAdmin = $sesionActiva && ($_SESSION["rol_usuario"] ?? "") === "administrador";

if (empty($_SESSION["token_tienda"])) {
    $_SESSION["token_tienda"] = bin2hex(random_bytes(32));
}
$token = $_SESSION["token_tienda"];
$conexion = (new ConexionBaseDatos())->conectar();

$formulario = ["sku" => "", "nombre" => "", "precio" => "", "descripcion" => "", "imagen" => null];
$modoFormulario = "";
$errores = [];

// ---------- Acciones ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    if (!$sesionActiva) {
        header("Location: login.php");
        exit;
    }
    if (!hash_equals($token, (string) ($_POST["token"] ?? ""))) {
        terminar("tienda.php", "danger", "El formulario venció. Intentá nuevamente.");
    }

    if ($accion === "agregar") {
        $cantidad = (int) ($_POST["cantidad"] ?? 0);
        $producto = consulta($conexion, tiendaConsultaProductos() . " WHERE p.sku = ?", [trim($_POST["sku"] ?? "")])->get_result()->fetch_assoc();
        if (!$producto || $cantidad < 1) {
            terminar("tienda.php", "danger", "Elegí un producto y una cantidad válidos.");
        }
        $maximo = tiendaMaximo($producto["stock"]);
        $enCarrito = (int) (consulta($conexion, "SELECT cantidad FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?", [$cedula, $producto["sku"]])->get_result()->fetch_row()[0] ?? 0);

        if ($maximo === 0) {
            terminar("tienda.php", "danger", $producto["nombre"] . " no tiene stock disponible.");
        } elseif ($enCarrito + $cantidad > $maximo) {
            terminar("tienda.php", "danger", "Solo podés llevar hasta $maximo unidades de " . $producto["nombre"] . " (ya tenés $enCarrito en el carrito).");
        }
        consulta($conexion, "INSERT INTO carrito_item (cedula_usuario, sku_producto, cantidad) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE cantidad = ?",
            [$cedula, $producto["sku"], $cantidad + $enCarrito, $cantidad + $enCarrito]);
        terminar("tienda.php", "success", "Agregaste $cantidad × " . $producto["nombre"] . " al carrito.");
    }

    if ($accion === "guardar_producto" && $esAdmin) {
        $modoFormulario = ($_POST["modo"] ?? "") === "editar" ? "editar" : "nuevo";
        $formulario = [
            "sku" => trim($_POST["sku"] ?? ""), "nombre" => trim($_POST["nombre"] ?? ""),
            "precio" => str_replace(",", ".", trim($_POST["precio"] ?? "")), "descripcion" => trim($_POST["descripcion"] ?? ""), "imagen" => null,
        ];
        $actual = null;
        if ($modoFormulario === "editar") {
            $actual = consulta($conexion, "SELECT imagen FROM producto WHERE sku = ?", [$formulario["sku"]])->get_result()->fetch_assoc();
            if (!$actual) {
                terminar("tienda.php", "danger", "El producto ya no existe.");
            }
            $formulario["imagen"] = $actual["imagen"];
        }

        if ($modoFormulario === "nuevo" && !preg_match('/^[A-Za-z0-9._-]{1,40}$/', $formulario["sku"])) {
            $errores[] = "El código (SKU) admite letras, números, punto, guion y guion bajo, hasta 40 caracteres.";
        }
        if ($formulario["nombre"] === "" || mb_strlen($formulario["nombre"]) > 100) {
            $errores[] = "El nombre es obligatorio y admite hasta 100 caracteres.";
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $formulario["precio"])) {
            $errores[] = "El precio debe ser un número positivo con hasta dos decimales.";
        }
        if (mb_strlen($formulario["descripcion"]) > 200) {
            $errores[] = "La descripción admite hasta 200 caracteres.";
        }
        if ($modoFormulario === "nuevo" && $errores === [] && consulta($conexion, "SELECT 1 FROM producto WHERE sku = ?", [$formulario["sku"]])->get_result()->num_rows > 0) {
            $errores[] = "Ya existe un producto con ese código.";
        }

        $errorImagen = "";
        $imagenNueva = tiendaGuardarImagen($_FILES["imagen"] ?? null, $errorImagen);
        if ($errorImagen !== "") {
            $errores[] = $errorImagen;
        }

        if ($errores === []) {
            $descripcion = $formulario["descripcion"] !== "" ? $formulario["descripcion"] : null;
            if ($modoFormulario === "nuevo") {
                consulta($conexion, "INSERT INTO producto (sku, nombre, precio, descripcion, imagen) VALUES (?, ?, ?, ?, ?)",
                    [$formulario["sku"], $formulario["nombre"], $formulario["precio"], $descripcion, $imagenNueva]);
                terminar("tienda.php", "success", "Producto agregado. Cargá su stock desde los lotes de productos del panel.");
            }
            $quitar = ($_POST["quitar_imagen"] ?? "") === "1";
            $imagenFinal = $imagenNueva ?? ($quitar ? null : $actual["imagen"]);
            consulta($conexion, "UPDATE producto SET nombre = ?, precio = ?, descripcion = ?, imagen = ? WHERE sku = ?",
                [$formulario["nombre"], $formulario["precio"], $descripcion, $imagenFinal, $formulario["sku"]]);
            if ($imagenFinal !== $actual["imagen"]) {
                tiendaBorrarImagen($actual["imagen"]);
            }
            terminar("tienda.php", "success", "Producto actualizado correctamente.");
        }
        tiendaBorrarImagen($imagenNueva); // Si hubo errores, no se conserva la imagen recién subida.
    }

    if (!$errores) {
        terminar("tienda.php", "danger", "No tenés permiso para esa acción.");
    }
}

// ---------- Datos para mostrar ----------
$mensaje = $_SESSION["mensaje_tienda"] ?? null;
unset($_SESSION["mensaje_tienda"]);

if ($esAdmin && $modoFormulario === "") {
    if (isset($_GET["nuevo"])) {
        $modoFormulario = "nuevo";
    } elseif (isset($_GET["editar"]) && is_string($_GET["editar"])) {
        $fila = consulta($conexion, "SELECT sku, nombre, precio, descripcion, imagen FROM producto WHERE sku = ?", [$_GET["editar"]])->get_result()->fetch_assoc();
        if ($fila) {
            $formulario = array_merge($fila, ["descripcion" => (string) $fila["descripcion"]]);
            $modoFormulario = "editar";
        }
    }
}

$busqueda = trim((string) ($_GET["q"] ?? ""));
$sql = tiendaConsultaProductos();
$parametros = [];
if ($busqueda !== "") {
    $sql .= " WHERE p.nombre LIKE ? OR p.sku LIKE ?";
    $parametros = ["%$busqueda%", "%$busqueda%"];
}
$productos = consulta($conexion, $sql . " ORDER BY p.nombre", $parametros)->get_result()->fetch_all(MYSQLI_ASSOC);
if (!$esAdmin) {
    $productos = array_values(array_filter($productos, fn($p) => tiendaMaximo($p["stock"]) > 0)); // Los clientes solo ven lo disponible.
}

$conteoCarrito = $sesionActiva ? tiendaConteoCarrito($conexion, $cedula) : 0;
$paginaSitio = "productos";
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Productos | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-panel pagina-agenda">
    <?php require __DIR__ . "/partes/encabezado_sitio.php"; ?>

    <main class="contenido-panel" id="contenido-panel">
        <div class="encabezado-contenido-panel">
            <span class="subtitulo-seccion">Tienda de la clínica</span>
            <h1>Productos</h1>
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
            <form action="tienda.php" method="post" enctype="multipart/form-data" class="row g-3">
                <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="guardar_producto">
                <input type="hidden" name="modo" value="<?= esc($modoFormulario) ?>">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="p-sku">Código (SKU)</label>
                    <?php if ($modoFormulario === "editar"): ?>
                        <input type="hidden" name="sku" value="<?= esc($formulario["sku"]) ?>"><input id="p-sku" class="form-control" value="<?= esc($formulario["sku"]) ?>" disabled>
                    <?php else: ?>
                        <input id="p-sku" name="sku" class="form-control" maxlength="40" value="<?= esc($formulario["sku"]) ?>" required>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-5"><label class="form-label" for="p-nombre">Nombre</label><input id="p-nombre" name="nombre" class="form-control" maxlength="100" value="<?= esc($formulario["nombre"]) ?>" required></div>
                <div class="col-12 col-md-3"><label class="form-label" for="p-precio">Precio ($)</label><input id="p-precio" name="precio" type="number" step="0.01" min="0" class="form-control" value="<?= esc($formulario["precio"]) ?>" required></div>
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

    <script>
        // Botones + y − del selector de cantidad.
        document.querySelectorAll(".selector-cantidad").forEach(function (selector) {
            var campo = selector.querySelector("input");
            selector.addEventListener("click", function (evento) {
                var boton = evento.target.closest("button[data-paso]");
                if (!boton) { return; }
                var minimo = parseInt(campo.min, 10) || 1, maximo = parseInt(campo.max, 10) || 99;
                var valor = (parseInt(campo.value, 10) || minimo) + parseInt(boton.dataset.paso, 10);
                campo.value = Math.max(minimo, Math.min(maximo, valor));
            });
        });
    </script>
</body>
</html>
