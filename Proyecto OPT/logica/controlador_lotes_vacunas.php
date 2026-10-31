<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: identificación, proveedor y vencimiento de cada lote de vacunas.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_lotes_vacunas.php";

$tituloPanel = "Lotes de vacunas";
$seccionPanel = "lotes_vacunas";
$descripcionPanel = "Registrá cada partida de vacunas, su proveedor y su vencimiento.";
require_once dirname(__DIR__) . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idSeleccionado = (int) ($_POST["id_lote_vacuna"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
// El número de lote identifica una partida, no la cantidad de vacunas.
// El lote conserva su proveedor y vencimiento para identificar qué se administró.
$datos = [
    "id_vacuna" => "",
    "id_proveedor" => "",
    "numero_lote" => "",
    "fecha_vencimiento" => ""
];
$hayRegistro = false;

// Los selectores muestran solamente registros existentes.
$listaVacunas = DatosLotesVacunas::listarVacunas($conexion)->fetch_all(MYSQLI_ASSOC);
$listaProveedores = DatosLotesVacunas::listarProveedores($conexion)->fetch_all(MYSQLI_ASSOC);

// Busca el registro por su clave antes de permitir cambios.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = DatosLotesVacunas::buscarLote($conexion, $idSeleccionado);

    $fila = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if ($fila) {
        $datos = $fila;
        $hayRegistro = true;
    } else {
        $errorPanel = "El registro ya no existe.";
    }
}

// Alta, modificación y baja usan POST y verifican el formulario.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    if ($accion === "eliminar" && $hayRegistro) {
        if (eliminarRegistroPanel("lote_vacuna", "id_lote_vacuna", $idSeleccionado)) {
            terminarPanel("lotes_vacunas.php", "El registro se eliminó correctamente.");
        }
    } elseif (in_array($accion, ["agregar", "modificar"], true) && ($esNuevo || $hayRegistro)) {
        foreach (["id_vacuna", "id_proveedor", "numero_lote", "fecha_vencimiento"] as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }

        if (!in_array($datos["id_vacuna"], array_map("strval", array_column($listaVacunas, "id_vacuna")), true)) {
            $errorPanel = "Seleccioná un valor registrado en vacuna.";
        }
        // Otro no se guarda como proveedor: primero debe existir su registro.
        if ($datos["id_proveedor"] === "otro") {
            $errorPanel = "Registrá primero al proveedor y después seleccionalo en este lote.";
        } elseif (!in_array($datos["id_proveedor"], array_map("strval", array_column($listaProveedores, "id_proveedor")), true)) {
            $errorPanel = "Seleccioná un proveedor registrado.";
        }
        if ($datos["numero_lote"] === "" || mb_strlen($datos["numero_lote"]) > 50) {
            $errorPanel = "Número de lote: completá un valor de hasta 50 caracteres.";
        }
        if (!fechaValidaPanel($datos["fecha_vencimiento"])) {
            $errorPanel = "Fecha de vencimiento: ingresá un valor válido.";
        }
        if (!$esNuevo && $errorPanel === "") {
            $consulta = DatosLotesVacunas::listarAplicacionesDelLote($conexion, $idSeleccionado);

            $aplicacionesLote = $consulta->get_result();
            while ($aplicacionLote = $aplicacionesLote->fetch_assoc()) {
                if ((string) $aplicacionLote["id_vacuna"] !== $datos["id_vacuna"]) {
                    $errorPanel = "Un lote utilizado no puede cambiar de vacuna.";
                }
                if ($aplicacionLote["fecha_administracion"] > $datos["fecha_vencimiento"]) {
                    agregarAdvertenciaPanel("El vencimiento indicado es anterior a una aplicación ya registrada. Revisá las fechas; se permite guardar el dato.");
                }
            }
            $consulta->close();
        }

        if ($errorPanel === "") {

            try {
                if ($esNuevo) {
                    $consulta = DatosLotesVacunas::agregarLote($conexion, $datos);

                } else {
                    $consulta = DatosLotesVacunas::modificarLote($conexion, $datos, $idSeleccionado);

                }

                $consulta->close();
                if ($datos["fecha_vencimiento"] < date("Y-m-d")) {
                    agregarAdvertenciaPanel("El lote de vacuna ya está vencido. Se guardó el registro igualmente.");
                }
                terminarPanel("lotes_vacunas.php", "El registro se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = "No se pudo guardar. Revisá que los datos no estén repetidos y que sus relaciones existan.";
            }
        }
    } else {
        $errorPanel = "La operación seleccionada no es válida.";
    }
}

// Aplica la búsqueda con el mismo recorrido utilizado en el listado de usuarios.
$listaRegistros = [];
$resultado = DatosLotesVacunas::listarLotes($conexion);

while ($fila = $resultado->fetch_assoc()) {
    $datosBusqueda = mb_strtolower(implode(" ", array_map("strval", $fila)));
    if ($textoBusqueda === "" || strpos($datosBusqueda, mb_strtolower($textoBusqueda)) !== false) {
        $listaRegistros[] = $fila;
    }
}

// El vencimiento se informa, pero no impide registrar ni corregir el lote.
if (fechaValidaPanel((string) ($datos["fecha_vencimiento"] ?? "")) && $datos["fecha_vencimiento"] < date("Y-m-d")) {
    agregarAdvertenciaPanel("Este lote ya está vencido. Podés conservar o modificar su registro.");
}
$hayVentanaPanel = $esNuevo || $hayRegistro;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaRegistros); $listaRegistros = paginarListadoPanel($listaRegistros);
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
require dirname(__DIR__) . "/vistas/lotes_vacunas.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
