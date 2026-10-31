<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: reglas y elementos compartidos de la aplicación.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

require_once dirname(__DIR__) . "/datos/datos_seguridad_panel.php";

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/datos/conexion.php";
require_once __DIR__ . "/auditoria.php";
require_once __DIR__ . "/permisos_panel.php";
require_once __DIR__ . "/operaciones.php";

// Los formularios del panel reciben valores simples, no arreglos enviados como campos.
foreach (array_merge($_GET, $_POST) as $valorRecibido) {
    if (!is_string($valorRecibido)) {
        http_response_code(400);
        exit("La solicitud contiene un campo inválido.");
    }
}

// Comprueba el permiso actual antes de mostrar o modificar los registros.
iniciarSesionSegura();

if (($_GET["sondeo"] ?? "")==="1" && !isset($_SESSION["cedula_usuario"])) {
    http_response_code(401);header("Content-Type: application/json; charset=utf-8");echo json_encode(["sesion_vencida"=>true]);exit;
}
if (!isset($_SESSION["cedula_usuario"])) {
    // La redirección envía al navegador a la página de destino.
    // Cuando se completa una acción, exit impide seguir ejecutando el archivo.
    header("Location: login.php");
    exit;
}

$objetoConexion = new ConexionBaseDatos();
$conexion = $objetoConexion->conectar();
comprobarSesionActual($conexion);
if (($_GET["sondeo"] ?? "")==="1" && !isset($_SESSION["cedula_usuario"])) {
    http_response_code(401);header("Content-Type: application/json; charset=utf-8");echo json_encode(["sesion_vencida"=>true]);exit;
}
if (!isset($_SESSION["cedula_usuario"])) { header("Location: login.php"); exit; }
$cedulaSesion = $_SESSION["cedula_usuario"];
$consultaPermiso = DatosSeguridadPanel::buscarPermiso($conexion, $cedulaSesion);

$empleadoSesion = $consultaPermiso->get_result()->fetch_assoc();
$consultaPermiso->close();

$rolPanel = $empleadoSesion["permiso"] ?? "cliente";
if (!isset($nombresRoles[$rolPanel]) || !tienePermiso($rolPanel, $seccionPanel)) {
    registrarAuditoria($conexion, "acceso_rechazado", "Acceso a una sección sin permiso: " . $seccionPanel);
    http_response_code(403);
    exit("No tenés permiso para abrir esta sección. Volvé al inicio del sitio.");
}
$_SESSION["rol_usuario"] = $rolPanel;
$soloLecturaPanel = !tienePermiso($rolPanel, $seccionPanel, "modificar");
// También se comprueba el alta o la baja cuando se intenta abrir directamente una dirección.
if ((isset($_GET["nuevo"]) || basename($_SERVER["SCRIPT_NAME"]) === "agregar_usuario.php") && !tienePermiso($rolPanel, $seccionPanel, "crear")) {
    http_response_code(403); exit("No tenés permiso para dar de alta en esta sección.");
}
if (isset($_GET["eliminar"]) && !tienePermiso($rolPanel, $seccionPanel, "eliminar")) {
    http_response_code(403); exit("No tenés permiso para dar de baja en esta sección.");
}
if (($_GET["sondeo"] ?? "")!=="1") registrarAuditoria($conexion, $_SERVER["REQUEST_METHOD"]==="POST" ? "solicitud_".($_POST["accion"] ?? "guardar") : "consulta", "Se abrió la sección " . $seccionPanel . ".");

// El token identifica los formularios abiertos por esta sesión.
if (!isset($_SESSION["token_panel"])) {
    $_SESSION["token_panel"] = bin2hex(random_bytes(32));
}

$errorPanel = "";
$confirmacionEliminarPanel = null;
// Una consulta automática no consume los mensajes destinados a la próxima página completa.
// Así una pestaña de sala de espera abierta no borra la confirmación de otro formulario.
$esSondeoPanel=($_GET["sondeo"] ?? "")==="1";
$advertenciasPanel = $esSondeoPanel ? [] : ($_SESSION["advertencias_panel"] ?? []);
$mensajePanel = $esSondeoPanel ? "" : ($_SESSION["mensaje_panel"] ?? "");
if (!$esSondeoPanel) unset($_SESSION["advertencias_panel"],$_SESSION["mensaje_panel"]);

function escaparPanel($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function verificarFormularioPanel()
{
    global $errorPanel, $confirmacionEliminarPanel, $rolPanel, $seccionPanel, $conexion;

    $accionPermiso = $_POST["accion"] ?? "modificar";
    $operacion = strpos($accionPermiso, "eliminar") !== false ? "eliminar" : ((strpos($accionPermiso, "agregar") !== false || strpos($accionPermiso, "crear") !== false || isset($_GET["nuevo"]) || basename($_SERVER["SCRIPT_NAME"]) === "agregar_usuario.php") ? "crear" : "modificar");
    if (!tienePermiso($rolPanel, $seccionPanel, $operacion)) {
        http_response_code(403);
        $errorPanel = "Tu cargo no tiene permiso para realizar esta operación.";
        return false;
    }
    // La clave enviada debe coincidir con la que PHP guardó en esta sesión.
    // Conocer la dirección del formulario no alcanza para enviar una acción válida.
    $tokenRecibido = $_POST["token_panel"] ?? "";

    // hash_equals compara este valor de seguridad; no es la verificación de una contraseña.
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

    if (!bloquearCambios($conexion)) {
        $errorPanel="Hay otra operación en curso. Esperá un momento y volvé a guardar.";
        return false;
    }
    return true;
}

// Redirige después de guardar para evitar repetir la operación al actualizar.
function terminarPanel($pagina, $mensaje)
{
    global $advertenciasPanel, $paginaListadoPanel, $conexion, $seccionPanel;
    registrarAuditoria($conexion, $_POST["accion"] ?? "guardar", $mensaje, $seccionPanel, $_POST["cedula"] ?? $_POST["id_cita"] ?? $_POST["id_servicio"] ?? $_POST["num_factura"] ?? $_POST["sku"] ?? "");

    // Conserva los avisos después de guardar; no se confunden con errores.
    $_SESSION["advertencias_panel"] = $advertenciasPanel;
    $_SESSION["mensaje_panel"] = $mensaje;
    if ($pagina === $paginaListadoPanel) {
        $pagina = enlaceRegresoPanel();
    }
    header("Location: " . $pagina);
    exit;
}

require_once __DIR__ . "/presentacion_panel.php";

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

function esEmpleadoResponsablePanel($cedula, $tipoServicio = "consulta")
{
    global $conexion;
    $sentencia = DatosSeguridadPanel::buscarCargo($conexion, $cedula);

    $empleado = $sentencia->get_result()->fetch_assoc();
    $sentencia->close();
    $permisos = ["acicalamiento" => "peluquero", "guarderia" => "tecnico", "consulta" => "veterinario", "cirugia" => "veterinario"];
    // El rol es el mismo que habilita el trabajo en el sistema. El texto del cargo no concede permisos.
    // Así Soporte técnico no se confunde con el técnico responsable de una estadía.
    return $empleado && isset($permisos[$tipoServicio]) && $empleado["permiso"]===$permisos[$tipoServicio];
}

function esEmpleadoVeterinarioPanel($cedula)
{
    return esEmpleadoResponsablePanel($cedula);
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
        $sentencia = DatosSeguridadPanel::quitarRegistro($conexion, $tabla, $campo, $valor);

        $hayEliminacion = $sentencia->affected_rows === 1;
        $sentencia->close();

        if (!$hayEliminacion) {
            $errorPanel = "El registro ya no existe.";
        }

        return $hayEliminacion;
    } catch (mysqli_sql_exception $error) {
        $motivosRelacionados = [
            "mascota" => "La mascota tiene historia clínica, citas o vacunaciones. Se conservan sus registros relacionados.",
            "cita" => "La cita tiene un servicio registrado. No se elimina para conservar la atención.",
            "vacuna" => "La vacuna tiene lotes registrados. Consultalos antes de intentar eliminarla.",
            "lote_vacuna" => "El lote tiene vacunaciones aplicadas. Se conserva para mantener el historial.",
            "producto" => "El producto tiene lotes o líneas de factura. No se elimina mientras esté relacionado.",
            "proveedor" => "El proveedor tiene lotes de productos o vacunas relacionados. Se conserva esa información."
        ];
        $errorPanel = $motivosRelacionados[$tabla] ?? "No se puede eliminar: tiene otros registros relacionados.";
        return false;
    }
}
