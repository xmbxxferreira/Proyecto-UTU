<?php

require_once __DIR__ . "/sesion.php";
require_once __DIR__ . "/conexion.php";

// Los formularios del panel reciben valores simples, no arreglos enviados como campos.
foreach (array_merge($_GET, $_POST) as $valorRecibido) {
    if (!is_string($valorRecibido)) {
        http_response_code(400);
        exit("La solicitud contiene un campo inválido.");
    }
}

// Comprueba el permiso actual antes de mostrar o modificar los registros.
iniciarSesionSegura();

if (!isset($_SESSION["cedula_usuario"])) {
    header("Location: login.php");
    exit;
}

$objetoConexion = new ConexionBaseDatos();
$conexion = $objetoConexion->conectar();
$cedulaSesion = $_SESSION["cedula_usuario"];
$consultaPermiso = $conexion->prepare("SELECT permiso FROM empleado WHERE cedula_empleado = ?");
$consultaPermiso->bind_param("s", $cedulaSesion);
$consultaPermiso->execute();
$empleadoSesion = $consultaPermiso->get_result()->fetch_assoc();
$consultaPermiso->close();

if (!$empleadoSesion || $empleadoSesion["permiso"] !== "administrador") {
    $conexion->close();
    header("Location: index.php");
    exit;
}

// El token identifica los formularios abiertos por esta sesión.
if (!isset($_SESSION["token_panel"])) {
    $_SESSION["token_panel"] = bin2hex(random_bytes(32));
}

$errorPanel = "";
$confirmacionEliminarPanel = null;
$advertenciasPanel = $_SESSION["advertencias_panel"] ?? [];
unset($_SESSION["advertencias_panel"]);
$mensajePanel = $_SESSION["mensaje_panel"] ?? "";
unset($_SESSION["mensaje_panel"]);

function escaparPanel($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function verificarFormularioPanel()
{
    global $errorPanel, $confirmacionEliminarPanel;

    $tokenRecibido = $_POST["token_panel"] ?? "";

    if (!is_string($tokenRecibido) || !hash_equals($_SESSION["token_panel"], $tokenRecibido)) {
        $errorPanel = "El formulario venció. Volvé a abrirlo e intentá nuevamente.";
        return false;
    }

    // Las bajas dentro de otra ventana pasan primero por una confirmación.
    $accion = $_POST["accion"] ?? "";
    if (in_array($accion, ["eliminar_historia", "eliminar_registro", "eliminar_linea"], true) && ($_POST["confirmar"] ?? "") !== "si") {
        $confirmacionEliminarPanel = $_POST;
        return false;
    }

    return true;
}

// Redirige después de guardar para evitar repetir la operación al actualizar.
function terminarPanel($pagina, $mensaje)
{
    global $advertenciasPanel;

    // Conserva los avisos después de guardar; no se confunden con errores.
    $_SESSION["advertencias_panel"] = $advertenciasPanel;
    $_SESSION["mensaje_panel"] = $mensaje;
    header("Location: " . $pagina);
    exit;
}

function agregarAdvertenciaPanel($mensaje)
{
    global $advertenciasPanel;

    if (!in_array($mensaje, $advertenciasPanel, true)) {
        $advertenciasPanel[] = $mensaje;
    }
}

function fechaValidaPanel($valor, $formato = "Y-m-d")
{
    $fecha = DateTime::createFromFormat("!" . $formato, $valor);
    return $fecha !== false && $fecha->format($formato) === $valor;
}

function esEmpleadoVeterinarioPanel($cedula)
{
    global $conexion;

    $sentencia = $conexion->prepare("SELECT permiso FROM empleado WHERE cedula_empleado = ?");
    $sentencia->bind_param("s", $cedula);
    $sentencia->execute();
    $empleado = $sentencia->get_result()->fetch_assoc();
    $sentencia->close();

    return $empleado && in_array($empleado["permiso"], ["veterinario", "administrador"], true);
}

// Solo admite tablas conocidas; las claves foráneas protegen sus dependencias.
function eliminarRegistroPanel($tabla, $campo, $valor)
{
    global $conexion, $errorPanel;

    $clavesTablas = [
        "mascota" => "id_mascota",
        "historia_clinica" => "id_mascota",
        "mascota_alergia" => "id_alergia",
        "mascota_condicion" => "id_condicion",
        "antecedente_cirugia" => "id_antecedente",
        "vacunacion" => "id_vacunacion",
        "proveedor" => "id_proveedor",
        "producto" => "sku",
        "lote_producto" => "id_lote_producto",
        "vacuna" => "id_vacuna",
        "lote_vacuna" => "id_lote_vacuna",
        "cita" => "id_cita",
        "servicio" => "id_servicio",
        "factura" => "num_factura",
        "detalle_factura" => "id_detalle"
    ];

    if (($clavesTablas[$tabla] ?? "") !== $campo) {
        $errorPanel = "El registro seleccionado no es válido.";
        return false;
    }

    try {
        $sentencia = $conexion->prepare("DELETE FROM " . $tabla . " WHERE " . $campo . " = ?");
        $sentencia->bind_param("s", $valor);
        $sentencia->execute();
        $hayEliminacion = $sentencia->affected_rows === 1;
        $sentencia->close();

        if (!$hayEliminacion) {
            $errorPanel = "El registro ya no existe.";
        }

        return $hayEliminacion;
    } catch (mysqli_sql_exception $error) {
        $errorPanel = "No se puede eliminar: tiene otros registros relacionados.";
        return false;
    }
}
