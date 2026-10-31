<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: catálogo de vacunas, separado de lotes y aplicaciones.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_vacunas.php";

$tituloPanel = "Listado de vacunas";
$seccionPanel = "vacunas";
$descripcionPanel = "Consultá, modificá o eliminá las vacunas del catálogo.";
require_once dirname(__DIR__) . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idEditar = (int) ($_POST["id_vacuna"] ?? $_GET["editar"] ?? 0);
$idEliminar = (int) ($_GET["eliminar"] ?? 0);
$vacunaEditar = null;
$vacunaEliminar = null;
$esNuevo = isset($_GET["nuevo"]) || ($_POST["accion"] ?? "") === "agregar";
if ($esNuevo) {
    $vacunaEditar = ["id_vacuna" => 0, "nombre_vacuna" => ""];
}

// Busca el registro antes de permitir una modificación.
if ($idEditar > 0 && !$esNuevo) {
    $consulta = DatosVacunas::buscarVacuna($conexion, $idEditar);

    $vacunaEditar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

// Las modificaciones y eliminaciones se reciben solamente por POST.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "eliminar" && $vacunaEditar) {
        if (eliminarRegistroPanel("vacuna", "id_vacuna", $idEditar)) {
            terminarPanel("vacunas.php", "La vacuna fue eliminada.");
        }
        $idEliminar = $idEditar;
        $vacunaEliminar = $vacunaEditar;
        $vacunaEditar = null;
    } elseif (in_array($accion, ["modificar", "agregar"], true) && $vacunaEditar) {
        // El catálogo contiene el nombre general de la vacuna.
        // Sus lotes y las aplicaciones a pacientes se registran en tablas relacionadas.
        $nombreVacuna = trim($_POST["nombre_vacuna"] ?? "");
        $vacunaEditar["nombre_vacuna"] = $nombreVacuna;

        if ($nombreVacuna === "" || mb_strlen($nombreVacuna) > 100) {
            $errorPanel = "El nombre es obligatorio y admite hasta 100 caracteres.";
        } else {
            try {
                if ($esNuevo) {
                    $consulta = DatosVacunas::agregarVacuna($conexion, $nombreVacuna);

                } else {
                    $consulta = DatosVacunas::modificarVacuna($conexion, $nombreVacuna, $idEditar);

                }

                $consulta->close();
                terminarPanel("vacunas.php", "La vacuna se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = "No se pudo modificar la vacuna. Revisá que el nombre no esté repetido.";
            }
        }
    } else {
        $errorPanel = "La vacuna seleccionada no existe.";
    }
}

// Obtiene el nombre para mostrar la confirmación de eliminación.
if ($idEliminar > 0 && !$vacunaEliminar) {
    $consulta = DatosVacunas::buscarVacunaParaEliminar($conexion, $idEliminar);

    $vacunaEliminar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

$resultado = DatosVacunas::listarVacunas($conexion);
$listaVacunas = [];

while ($vacuna = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower($vacuna["id_vacuna"] . " " . $vacuna["nombre_vacuna"]);
    if ($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) {
        $listaVacunas[] = $vacuna;
    }
}

$hayVentanaPanel = (bool) $vacunaEditar || (bool) $vacunaEliminar;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaVacunas); $listaVacunas = paginarListadoPanel($listaVacunas);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
// Las alertas de inventario se consultan en el módulo correspondiente.
require_once dirname(__DIR__) . "/datos/datos_avisos.php";
$alertasModulo=[];
$tituloAlertasModulo="Vacunas próximas a vencer";
$consultaAvisos=DatosAvisos::lotesPorVencer($conexion,(int)$configuracionApp["aviso_vencimiento_dias"]);
foreach ($consultaAvisos->get_result() as $lotePorVencer) $alertasModulo[]=$lotePorVencer["nombre_vacuna"].", lote ".$lotePorVencer["numero_lote"].": vence el ".date("d/m/Y",strtotime($lotePorVencer["fecha_vencimiento"])).".";
$consultaAvisos->close();
require dirname(__DIR__) . "/vistas/vacunas.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
