<?php
require_once __DIR__ . "/auditoria.php";
require_once __DIR__ . "/operaciones.php";
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: catálogo público y agregado de productos al carrito.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_tienda.php";

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/config/conexion.php";
require_once dirname(__DIR__) . "/config/tienda.php";

// Productos a la venta. Todos ven el catálogo y los usuarios con sesión pueden agregar al carrito.
// El administrador, además, agrega y edita productos desde esta misma página.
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

$sesionActiva = isset($_SESSION["cedula_usuario"]);
$cedula = $_SESSION["cedula_usuario"] ?? "";
// El catálogo es público; los controles de edición solo se habilitan al administrador.
// Las acciones de guardado también comprueban ese permiso en PHP.
$esAdmin = $sesionActiva && ($_SESSION["rol_usuario"] ?? "") === "administrador";

if (empty($_SESSION["token_tienda"])) {
    $_SESSION["token_tienda"] = bin2hex(random_bytes(32));
}
// El token pertenece a la sesión y acompaña el formulario enviado.
// PHP lo compara antes de aceptar una operación que modifica información.
$token = $_SESSION["token_tienda"];
$conexion = (new ConexionBaseDatos())->conectar();
if (($_SERVER["REQUEST_METHOD"] ?? "")==="POST" && !bloquearCambios($conexion)) {http_response_code(409);exit("Hay otra operación en curso. Volvé a intentarlo en un momento.");}
comprobarSesionActual($conexion);
if (isset($_SESSION["cedula_usuario"]) && $_SERVER["REQUEST_METHOD"]==="GET") registrarAuditoria($conexion,"consulta_tienda","Se consultó el catálogo de productos.");

// Después de revalidar la sesión se vuelve a calcular el permiso de edición.
$sesionActiva = isset($_SESSION["cedula_usuario"]);
$esAdmin = $sesionActiva && tienePermiso($_SESSION["rol_usuario"], "productos", "modificar");
$formulario = ["sku" => "", "nombre" => "", "precio" => "", "descripcion" => "", "imagen" => null];
$modoFormulario = "";
$errores = [];

// ---------- Acciones ----------
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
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
        $producto = DatosTienda::buscarProductoConStock($conexion, trim($_POST["sku"] ?? ""))->get_result()->fetch_assoc();
        if (!$producto || $cantidad < 1) {
            terminar("tienda.php", "danger", "Elegí un producto y una cantidad válidos.");
        }
        $maximo = tiendaMaximo($producto["stock"]);
        // Se suma lo que ya había en el carrito antes de aceptar más unidades.
        // Enviar varias veces el formulario no permite superar el stock ni el máximo por compra.
        $enCarrito = (int) (DatosTienda::buscarCantidadEnCarrito($conexion, $cedula, $producto["sku"])->get_result()->fetch_row()[0] ?? 0);

        if ($maximo === 0) {
            terminar("tienda.php", "danger", $producto["nombre"] . " no tiene stock disponible.");
        } elseif ($enCarrito + $cantidad > $maximo) {
            terminar("tienda.php", "danger", "Solo podés llevar hasta $maximo unidades de " . $producto["nombre"] . " (ya tenés $enCarrito en el carrito).");
        }
        DatosTienda::agregarAlCarrito($conexion, $cedula, $producto["sku"], $cantidad + $enCarrito, $cantidad + $enCarrito);
        terminar("tienda.php", "success", "Agregaste $cantidad × " . $producto["nombre"] . " al carrito.");
    }

    if ($accion === "guardar_producto" && $esAdmin) {
        $modoFormulario = ($_POST["modo"] ?? "") === "editar" ? "editar" : "nuevo";
        $formulario = [
            "sku" => trim($_POST["sku"] ?? ""), "nombre" => trim($_POST["nombre"] ?? ""),
            "precio" => str_replace(",", ".", trim($_POST["precio"] ?? "")), "descripcion" => trim($_POST["descripcion"] ?? ""), "imagen" => null,
        ];
        // El producto real se busca en inventario para conservar su nombre y precio.
        // La página de tienda solo modifica su descripción e imagen.
        $actual = DatosTienda::buscarDatosProducto($conexion, $formulario["sku"])->get_result()->fetch_assoc();
        if (!$actual) {
            terminar("tienda.php", "danger", "Seleccioná un producto existente del inventario.");
        }
        $formulario["nombre"] = $actual["nombre"];
        $formulario["precio"] = $actual["precio"];
        $formulario["imagen"] = $actual["imagen"];
        if (mb_strlen($formulario["descripcion"]) > 200) {
            $errores[] = "La descripción admite hasta 200 caracteres.";
        }

        $errorImagen = "";
        $imagenNueva = tiendaGuardarImagen($_FILES["imagen"] ?? null, $errorImagen);
        if ($errorImagen !== "") {
            $errores[] = $errorImagen;
        }

        if ($errores === []) {
            $descripcion = $formulario["descripcion"] !== "" ? $formulario["descripcion"] : null;
            $quitar = ($_POST["quitar_imagen"] ?? "") === "1";
            $imagenFinal = $imagenNueva ?? ($quitar ? null : $actual["imagen"]);
            DatosTienda::modificarPresentacionProducto($conexion, $descripcion, $imagenFinal, $formulario["sku"]);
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
        $fila = DatosTienda::buscarProductoParaEditar($conexion, $_GET["editar"])->get_result()->fetch_assoc();
        if ($fila) {
            $formulario = array_merge($fila, ["descripcion" => (string) $fila["descripcion"]]);
            $modoFormulario = "editar";
        }
    }
}

$busqueda = trim((string) ($_GET["q"] ?? ""));
$productos = DatosTienda::listarCatalogo($conexion, $busqueda);
if (!$esAdmin) {
    $productos = array_values(array_filter($productos, fn($p) => tiendaMaximo($p["stock"]) > 0)); // Los clientes solo ven lo disponible.
}

$conteoCarrito = $sesionActiva ? tiendaConteoCarrito($conexion, $cedula) : 0;
$paginaSitio = "productos";

// El listado de inventario se prepara antes del HTML.
// La plantilla del selector no ejecuta una consulta por su cuenta.
$productosInventario = $esAdmin && $modoFormulario !== "" ? DatosTienda::listarInventario($conexion) : [];

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/tienda.php";
