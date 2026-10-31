<?php
require_once __DIR__ . "/auditoria.php";
require_once __DIR__ . "/operaciones.php";
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: productos y cantidades del carrito de la cuenta que inició sesión.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_carrito.php";
require_once __DIR__ . "/compra.php";

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/config/conexion.php";
require_once dirname(__DIR__) . "/config/tienda.php";

// El cliente confirma un pedido; el pago se registra cuando lo retira en la clínica.
iniciarSesionSegura();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function esc($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function terminar($destino, $tipo, $texto)
{
    global $conexion;
    if (isset($conexion)) registrarAuditoria($conexion, $_POST["accion"] ?? "consulta", $texto);
    $_SESSION["mensaje_tienda"] = [$tipo, $texto];
    // La redirección envía al navegador a la página de destino.
    // Cuando se completa una acción, exit impide seguir ejecutando el archivo.
    header("Location: " . $destino);
    exit;
}

if (!isset($_SESSION["cedula_usuario"])) {
    header("Location: login.php");
    exit;
}

$sesionActiva = true;
// Todas las consultas del carrito se restringen a la cédula de esta sesión.
// El usuario no puede enviar otra cédula para modificar un carrito ajeno.
$cedula = $_SESSION["cedula_usuario"];
if (empty($_SESSION["token_tienda"])) {
    $_SESSION["token_tienda"] = bin2hex(random_bytes(32));
}
// El token pertenece a la sesión y acompaña el formulario enviado.
// PHP lo compara antes de aceptar una operación que modifica información.
$token = $_SESSION["token_tienda"];
$conexion = (new ConexionBaseDatos())->conectar();
if (($_SERVER["REQUEST_METHOD"] ?? "")==="POST" && !bloquearCambios($conexion)) {http_response_code(409);exit("Hay otra operación en curso. Volvé a intentarlo en un momento.");}
comprobarSesionActual($conexion);
if (isset($_SESSION["cedula_usuario"]) && $_SERVER["REQUEST_METHOD"]==="GET") registrarAuditoria($conexion,"consulta_carrito","Se consultó el carrito propio.");
if (!isset($_SESSION["cedula_usuario"])) { header("Location: login.php"); exit; }

// ---------- Acciones ----------
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $sku = trim($_POST["sku"] ?? "");

    if (!hash_equals($token, (string) ($_POST["token"] ?? ""))) {
        terminar("carrito.php", "danger", "El formulario venció. Intentá nuevamente.");
    }

    if ($accion === "confirmar_compra") {
        if (($_POST["confirmar"] ?? "")!=="si") terminar("carrito.php","danger","Confirmá el retiro y pago en la clínica.");
        try {$numero=confirmarCompra($conexion,$cedula);header("Location: mi_clinica.php?factura=".$numero);exit;}
        catch (Throwable $error) {terminar("carrito.php","danger",get_class($error)===RuntimeException::class ? $error->getMessage() : "No se pudo confirmar el pedido. Revisá el stock e intentá nuevamente.");}
    }
    if ($accion === "cambiar") {
        $fila = DatosCarrito::buscarProductoAgregado($conexion, $cedula, $sku)->get_result()->fetch_assoc();
        if ($fila) {
            $nueva = (int) $fila["cantidad"] + ((int) ($_POST["delta"] ?? 0) >= 0 ? 1 : -1);
            if ($nueva < 1) {
                terminar("carrito.php","info","Para retirar el artículo completo usá Quitar y confirmá la operación.");
            } elseif ($nueva > tiendaMaximo($fila["stock"])) {
                terminar("carrito.php", "warning", "No hay más unidades disponibles de " . $fila["nombre"] . ".");
            } else {
                DatosCarrito::cambiarCantidad($conexion, $nueva, $cedula, $sku);
            }
        }
        terminar("carrito.php", "success", "Carrito actualizado.");
    }
    if ($accion === "quitar") {
        DatosCarrito::quitarProductoSeleccionado($conexion, $cedula, $sku);
        terminar("carrito.php", "success", "Producto quitado del carrito.");
    }
    if ($accion === "vaciar") {
        DatosCarrito::vaciarCarrito($conexion, $cedula);
        terminar("carrito.php", "success", "El carrito quedó vacío.");
    }
    terminar("carrito.php", "danger", "Acción no válida.");
}

// ---------- Datos para mostrar ----------
$mensaje = $_SESSION["mensaje_tienda"] ?? null;
unset($_SESSION["mensaje_tienda"]);

$items = DatosCarrito::listarProductosDelCarrito($conexion, $cedula)->get_result()->fetch_all(MYSQLI_ASSOC);

// Si cambió el stock desde que se agregó el producto, el carrito se ajusta y se avisa.
$avisos = [];
foreach ($items as $clave => $item) {
    // Se vuelve a comparar con las existencias actuales, no con una cantidad antigua del HTML.
    // Un lote vencido no se suma al stock que puede comprar el cliente.
    $maximo = tiendaMaximo($item["stock"]);
    if ($maximo === 0) {
        DatosCarrito::quitarProductoSinStock($conexion, $cedula, $item["sku"]);
        $avisos[] = $item["nombre"] . " ya no tiene stock y se quitó del carrito.";
        unset($items[$clave]);
    } elseif ($item["cantidad"] > $maximo) {
        DatosCarrito::ajustarCantidadDisponible($conexion, $maximo, $cedula, $item["sku"]);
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

// Este indicador solo permite mostrar el resumen cuando hay productos en el carrito.
// No ejecuta un cobro ni registra por sí mismo una factura.
$verPago = isset($_GET["pago"]) && $items !== [];
$conteoCarrito = $unidades;
$paginaSitio = "carrito";
$nombreCompleto = trim(($_SESSION["nombre"] ?? "") . " " . ($_SESSION["apellido"] ?? ""));

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/carrito.php";
