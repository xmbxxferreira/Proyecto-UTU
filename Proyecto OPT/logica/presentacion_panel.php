<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: reglas y elementos compartidos de la aplicación.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

require_once dirname(__DIR__) . "/datos/datos_presentacion_panel.php";

// Conserva los filtros de cada listado mientras se abre un formulario.
require_once dirname(__DIR__) . "/config/areas_panel.php";
$paginaListadoPanel = $datosSeccionPanel["pagina"] ?? "inicio_panel.php";
$hayVentanaPanel = false;
$camposFiltroPanel = ["busqueda", "rol", "vista", "fecha", "estado", "pagina"];
$clavesEliminarPanel = ["usuarios" => "cedula", "mascotas" => "id_mascota", "historias" => "id_mascota", "citas" => "id_cita", "servicios" => "id_servicio", "vacunas" => "id_vacuna", "lotes_vacunas" => "id_lote_vacuna", "vacunaciones" => "id_vacunacion", "productos" => "sku", "proveedores" => "id_proveedor", "lotes_productos" => "id_lote_producto", "facturas" => "num_factura"];
$estaEliminandoPanel = isset($_GET["eliminar"]) || in_array($_POST["accion"] ?? "", ["eliminar", "eliminar_factura"], true);
$idEliminarPanel = $_GET["eliminar"] ?? ($_POST[$clavesEliminarPanel[$seccionPanel] ?? ""] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "GET" && basename($_SERVER["SCRIPT_NAME"]) === $paginaListadoPanel && !isset($_GET["nuevo"]) && !isset($_GET["editar"]) && !isset($_GET["eliminar"])) {
    $_SESSION["filtros_panel"][$seccionPanel] = [];
    foreach ($camposFiltroPanel as $campoFiltro) {
        if (isset($_GET[$campoFiltro]) && $_GET[$campoFiltro] !== "") {
            $_SESSION["filtros_panel"][$seccionPanel][$campoFiltro] = $_GET[$campoFiltro];
        }
    }
}

function enlaceRegresoPanel($pagina = null)
{
    global $paginaListadoPanel, $seccionPanel;
    $pagina = $pagina ?? $paginaListadoPanel;
    $filtros = $_SESSION["filtros_panel"][$seccionPanel] ?? [];
    return $pagina . ($filtros ? "?" . http_build_query($filtros) : "");
}

// Divide los resultados en páginas de diez sin cambiar las consultas de cada módulo.
function paginarListadoPanel($registros)
{
    global $paginaActualPanel, $totalPaginasPanel, $cantidadRegistros, $primerResultadoPanel, $ultimoResultadoPanel, $seccionPanel;
    $cantidadRegistros = count($registros);
    $totalPaginasPanel = max(1, (int) ceil($cantidadRegistros / 10));
    $paginaPedida = $_GET["pagina"] ?? ($_SESSION["filtros_panel"][$seccionPanel]["pagina"] ?? 1);
    $paginaActualPanel = min($totalPaginasPanel, max(1, (int) $paginaPedida));
    $primerResultadoPanel = $cantidadRegistros ? ($paginaActualPanel - 1) * 10 + 1 : 0;
    $ultimoResultadoPanel = min($cantidadRegistros, $paginaActualPanel * 10);
    $_SESSION["filtros_panel"][$seccionPanel]["pagina"] = $paginaActualPanel;
    return array_slice($registros, ($paginaActualPanel - 1) * 10, 10);
}

function enlacePaginaPanel($numero)
{
    global $paginaListadoPanel, $seccionPanel;
    $filtros = $_SESSION["filtros_panel"][$seccionPanel] ?? [];
    $filtros["pagina"] = $numero;
    return $paginaListadoPanel . "?" . http_build_query($filtros);
}

// Identifica por nombre lo que se va a eliminar; los identificadores siempre se parametrizan.
function nombreRegistroPanel($seccion, $identificador)
{
    global $conexion;
    return DatosPresentacionPanel::buscarNombreRegistro($conexion, $seccion, $identificador);
}
