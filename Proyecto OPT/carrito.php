<?php

require_once __DIR__ . "/config/sesion.php";
require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/config/tienda.php";

// Carrito de compras de cada usuario. El pago real no está implementado: el último paso es un resumen del pedido.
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

if (!isset($_SESSION["cedula_usuario"])) {
    header("Location: login.php");
    exit;
}

$sesionActiva = true;
$cedula = $_SESSION["cedula_usuario"];
if (empty($_SESSION["token_tienda"])) {
    $_SESSION["token_tienda"] = bin2hex(random_bytes(32));
}
$token = $_SESSION["token_tienda"];
$conexion = (new ConexionBaseDatos())->conectar();

// ---------- Acciones ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $sku = trim($_POST["sku"] ?? "");

    if (!hash_equals($token, (string) ($_POST["token"] ?? ""))) {
        terminar("carrito.php", "danger", "El formulario venció. Intentá nuevamente.");
    }

    if ($accion === "cambiar") {
        $fila = consulta($conexion, "SELECT i.cantidad, p.nombre,
                COALESCE((SELECT SUM(l.cantidad_disponible) FROM lote_producto AS l WHERE l.sku_producto = p.sku AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento >= CURDATE())), 0) AS stock
            FROM carrito_item AS i INNER JOIN producto AS p ON p.sku = i.sku_producto WHERE i.cedula_usuario = ? AND i.sku_producto = ?", [$cedula, $sku])->get_result()->fetch_assoc();
        if ($fila) {
            $nueva = (int) $fila["cantidad"] + ((int) ($_POST["delta"] ?? 0) >= 0 ? 1 : -1);
            if ($nueva < 1) {
                consulta($conexion, "DELETE FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?", [$cedula, $sku]);
            } elseif ($nueva > tiendaMaximo($fila["stock"])) {
                terminar("carrito.php", "warning", "No hay más unidades disponibles de " . $fila["nombre"] . ".");
            } else {
                consulta($conexion, "UPDATE carrito_item SET cantidad = ? WHERE cedula_usuario = ? AND sku_producto = ?", [$nueva, $cedula, $sku]);
            }
        }
        terminar("carrito.php", "success", "Carrito actualizado.");
    }
    if ($accion === "quitar") {
        consulta($conexion, "DELETE FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?", [$cedula, $sku]);
        terminar("carrito.php", "success", "Producto quitado del carrito.");
    }
    if ($accion === "vaciar") {
        consulta($conexion, "DELETE FROM carrito_item WHERE cedula_usuario = ?", [$cedula]);
        terminar("carrito.php", "success", "El carrito quedó vacío.");
    }
    terminar("carrito.php", "danger", "Acción no válida.");
}

// ---------- Datos para mostrar ----------
$mensaje = $_SESSION["mensaje_tienda"] ?? null;
unset($_SESSION["mensaje_tienda"]);

$items = consulta($conexion, "SELECT i.sku_producto AS sku, i.cantidad, p.nombre, p.precio, p.imagen,
        COALESCE((SELECT SUM(l.cantidad_disponible) FROM lote_producto AS l WHERE l.sku_producto = p.sku AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento >= CURDATE())), 0) AS stock
    FROM carrito_item AS i INNER JOIN producto AS p ON p.sku = i.sku_producto
    WHERE i.cedula_usuario = ? ORDER BY p.nombre", [$cedula])->get_result()->fetch_all(MYSQLI_ASSOC);

// Si cambió el stock desde que se agregó el producto, el carrito se ajusta y se avisa.
$avisos = [];
foreach ($items as $clave => $item) {
    $maximo = tiendaMaximo($item["stock"]);
    if ($maximo === 0) {
        consulta($conexion, "DELETE FROM carrito_item WHERE cedula_usuario = ? AND sku_producto = ?", [$cedula, $item["sku"]]);
        $avisos[] = $item["nombre"] . " ya no tiene stock y se quitó del carrito.";
        unset($items[$clave]);
    } elseif ($item["cantidad"] > $maximo) {
        consulta($conexion, "UPDATE carrito_item SET cantidad = ? WHERE cedula_usuario = ? AND sku_producto = ?", [$maximo, $cedula, $item["sku"]]);
        $avisos[] = "Solo quedan $maximo unidades de " . $item["nombre"] . ": ajustamos tu carrito.";
        $items[$clave]["cantidad"] = $maximo;
    }
}

$total = 0;
$unidades = 0;
foreach ($items as $clave => $item) {
    $items[$clave]["subtotal"] = round((float) $item["precio"] * (int) $item["cantidad"], 2);
    $total += $items[$clave]["subtotal"];
    $unidades += (int) $item["cantidad"];
}

$verPago = isset($_GET["pago"]) && $items !== [];
$conteoCarrito = $unidades;
$paginaSitio = "carrito";
$nombreCompleto = trim(($_SESSION["nombre"] ?? "") . " " . ($_SESSION["apellido"] ?? ""));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $verPago ? "Resumen del pedido" : "Mi carrito" ?> | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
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
                <div class="table-responsive">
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
                                        <form action="carrito.php" method="post" class="selector-cantidad">
                                            <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="cambiar"><input type="hidden" name="sku" value="<?= esc($item["sku"]) ?>">
                                            <button name="delta" value="-1" aria-label="Quitar una unidad de <?= esc($item["nombre"]) ?>">−</button>
                                            <output class="px-2"><?= (int) $item["cantidad"] ?></output>
                                            <button name="delta" value="1" aria-label="Agregar una unidad de <?= esc($item["nombre"]) ?>">+</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= esc(tiendaMoneda($item["subtotal"])) ?></td>
                                <?php if (!$verPago): ?>
                                <td>
                                    <form action="carrito.php" method="post">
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
                    <h2>Siguiente paso: pago</h2>
                    <p class="mb-3">El pago en línea todavía no está disponible. Tu pedido queda guardado en el carrito y podés retirarlo y abonarlo en la clínica.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn boton-sienra" type="button" disabled>Pagar <?= esc(tiendaMoneda($total)) ?> (próximamente)</button>
                        <a class="btn boton-borde-sienra" href="carrito.php">Volver al carrito</a>
                    </div>
                </section>
            <?php else: ?>
                <div class="d-flex flex-wrap gap-2 justify-content-between">
                    <div class="d-flex gap-2">
                        <a class="btn boton-borde-sienra" href="tienda.php">Seguir comprando</a>
                        <form action="carrito.php" method="post" onsubmit="return confirm('¿Vaciar todo el carrito?');">
                            <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="vaciar">
                            <button class="btn btn-outline-danger" type="submit">Vaciar carrito</button>
                        </form>
                    </div>
                    <a id="boton-continuar-pago" class="btn boton-sienra" href="carrito.php?pago=1">Continuar al pago</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
