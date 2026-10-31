<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: citas, propietarios de las mascotas y disponibilidad de los sectores.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_citas.php";
require_once __DIR__ . "/avisos.php";

$tituloPanel = "Citas";
$seccionPanel = "citas";
$descripcionPanel = "Consulta y modifica las citas de atención.";
require_once dirname(__DIR__) . "/config/panel.php";
require_once dirname(__DIR__) . "/config/agenda.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$vistaCitas = in_array($_GET["vista"] ?? "", ["hoy", "proximas"], true) ? $_GET["vista"] : "todas";
$fechaFiltro = trim($_GET["fecha"] ?? "");
$estadoFiltro = trim($_GET["estado"] ?? "");
$estadosCita = ["Pendiente", "Atendida", "Cancelada"];
$tiposCita = ["consulta" => "Consulta", "guarderia" => "Guardería", "acicalamiento" => "Acicalamiento", "cirugia" => "Cirugía"];
// El identificador señala qué cita se modifica o elimina; no se genera otra al editar.
// Convertirlo a entero evita tratar el contenido recibido como una expresión SQL.
$idSeleccionado = (int) ($_POST["id_cita"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accionPanel = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$citaSeleccionada = null;
$esNuevo = isset($_GET["nuevo"]) || $accionPanel === "agregar";
if ($esNuevo) {
    $accionPanel = "agregar";
    $citaSeleccionada = ["id_cita" => 0, "cedula_cliente" => "", "id_mascota" => 0, "fecha" => date("Y-m-d"), "hora" => "", "estatus" => "Pendiente", "tipo_servicio" => "consulta", "motivo" => ""];
}

// Desde la ficha del paciente se conserva su mascota y se obtiene su responsable.
if ($esNuevo && isset($_GET["mascota"])) {
    $idMascotaOrigen = (int) $_GET["mascota"];
    $consulta = DatosCitas::buscarMascotaOrigen($conexion, $idMascotaOrigen);

    if ($origenCita = $consulta->get_result()->fetch_assoc()) {
        $citaSeleccionada["cedula_cliente"] = $origenCita["cedula_cliente"];
        $citaSeleccionada["id_mascota"] = $origenCita["id_mascota"];
    }
    $consulta->close();
}

// Busca por su clave la cita que se va a modificar o eliminar.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = DatosCitas::buscarCita($conexion, $idSeleccionado);

    $citaSeleccionada = $consulta->get_result()->fetch_assoc();

    if (!$citaSeleccionada) {
        $errorPanel = "La cita no existe.";
    }
}

$tieneServicioCita = false;
$estadoServicioCita = null;
if ($idSeleccionado > 0) {
    $consulta = DatosCitas::buscarServicioDeCita($conexion, $idSeleccionado);

    $servicioDeCita = $consulta->get_result()->fetch_assoc();
    $tieneServicioCita = (bool) $servicioDeCita;
    $estadoServicioCita = $servicioDeCita["estado_servicio"] ?? null;
    $consulta->close();
}
if (!$tieneServicioCita && $citaSeleccionada && $_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET["cliente"])) {
    if ($citaSeleccionada["cedula_cliente"] !== $_GET["cliente"]) {
        $citaSeleccionada["id_mascota"] = 0;
    }
    $citaSeleccionada["cedula_cliente"] = trim($_GET["cliente"]);
}

// Las bajas y modificaciones se reciben por POST, no desde un enlace.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && $citaSeleccionada) {
    if ($accionPanel === "eliminar") {
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirma la eliminación de la cita.";
        } elseif (eliminarRegistroPanel("cita", "id_cita", $idSeleccionado)) {
            avisarCambioCita($conexion,$idSeleccionado,"dada de baja");
            terminarPanel("citas.php", "La cita se dio de baja y su historial se conservó.");
        }
    } elseif (in_array($accionPanel, ["modificar", "agregar"], true)) {
        $cedulaCliente = trim($_POST["cedula_cliente"] ?? "");
        $idMascota = (int) ($_POST["id_mascota"] ?? 0);
        $fecha = trim($_POST["fecha"] ?? "");
        $hora = trim($_POST["hora"] ?? "");
        // El alta siempre queda pendiente, aunque se envíe otro estado manualmente.
        $estatus = $esNuevo ? "Pendiente" : trim($_POST["estatus"] ?? "");
        $tipoServicio = trim($_POST["tipo_servicio"] ?? "");
        $motivo = trim($_POST["motivo"] ?? "");

        // Se conservan los valores anteriores para saber si realmente cambió el horario.
        // Una cita vinculada a un servicio no debe alterar la información de esa atención.
        $fechaHoraOriginal = $citaSeleccionada["fecha"] . " " . substr($citaSeleccionada["hora"], 0, 5);
        $tipoCitaOriginal = $citaSeleccionada["tipo_servicio"];
        $estadoCitaOriginal = $citaSeleccionada["estatus"];

        // Conserva en el formulario los valores escritos si hay un error.
        $citaSeleccionada = array_merge($citaSeleccionada, [
                "cedula_cliente" => $cedulaCliente,
                "id_mascota" => $idMascota,
                "fecha" => $fecha,
                "hora" => $hora,
                "estatus" => $estatus,
                "motivo" => $motivo,
                "tipo_servicio" => $tipoServicio
            ]);

        if (!fechaValidaPanel($fecha) || !fechaValidaPanel($hora, "H:i")) {
            $errorPanel = "Ingresa una fecha y una hora válidas.";
        } elseif ($tieneServicioCita && $fecha . " " . $hora !== $fechaHoraOriginal) {
            $errorPanel = "La cita ya tiene un servicio realizado. Se conserva su fecha y hora para no alterar el historial.";
        } elseif (($esNuevo || $fecha . " " . $hora !== $fechaHoraOriginal) && $fecha . " " . $hora < date("Y-m-d H:i")) {
            $errorPanel = "No se puede agendar ni trasladar una cita a una fecha y hora que ya pasaron.";
        } elseif ($tieneServicioCita && ($estatus !== ($estadoServicioCita === "Finalizado" ? "Atendida" : "Pendiente") || $tipoServicio !== $tipoCitaOriginal)) {
            $errorPanel = "La cita conserva su tipo y su estado se determina desde el servicio vinculado.";
        } elseif (!isset($tiposCita[$tipoServicio])) {
            $errorPanel = "Seleccioná un tipo de atención válido.";
        } elseif (!in_array($estatus, $estadosCita, true) || $motivo === "" || mb_strlen($motivo) > 200) {
            $errorPanel = "Completa el estado y el motivo respetando su longitud máxima.";
        } else {
            $consulta = DatosCitas::comprobarMascotaDeCliente($conexion, $idMascota, $cedulaCliente);

            if ($consulta->get_result()->num_rows === 0) {
                $errorPanel = "La mascota debe pertenecer al cliente seleccionado.";
            }

            // Una cita atendida mantiene la mascota y el cliente de su servicio.
            $consulta = DatosCitas::buscarCambioDePaciente($conexion, $idSeleccionado, $idMascota, $cedulaCliente);

            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "Esta cita ya tiene un servicio. No se puede cambiar su cliente ni su mascota.";
            }
        }

        if ($errorPanel === "") {
            // El bloqueo reúne la comprobación del horario y su guardado.
            // Así dos solicitudes simultáneas no pueden ocupar el mismo bloque por separado.
            $bloqueoAgenda = (int)DatosCitas::bloquearAgenda($conexion)->fetch_row()[0] === 1;
            if (!$bloqueoAgenda) {
                $errorPanel = "La agenda está ocupada. Intentá nuevamente.";
            } else {
                try {
                    $recursoCita = $tipoServicio === "acicalamiento" ? "peluqueria" : "veterinario";
                    $duracionesCita = ["consulta"=>30,"acicalamiento"=>90,"cirugia"=>120,"guarderia"=>60];
                    $mismaAtencion = !$esNuevo && $tipoServicio === $tipoCitaOriginal;
                    $duracionCita = $mismaAtencion ? max(1,(int)($citaSeleccionada["duracion_minutos"] ?? $duracionesCita[$tipoServicio])) : $duracionesCita[$tipoServicio];
                    $tipoCatalogo = $mismaAtencion ? ($citaSeleccionada["id_tipo_servicio"] ?? null) : null;
                    $servicioHorario = ["recurso"=>$recursoCita,"duracion_minutos"=>$duracionCita];
                    $cambiaHorario = $esNuevo || $fecha . " " . $hora !== $fechaHoraOriginal || !$mismaAtencion || ($estadoCitaOriginal === "Cancelada" && $estatus !== "Cancelada");
                    if (!$tieneServicioCita && $estatus !== "Cancelada" && $cambiaHorario && !in_array($hora, agendaLibres($conexion,$fecha,$servicioHorario,$idSeleccionado),true)) {
                        $errorPanel = "El horario no está disponible para ese sector. Consultá los bloques libres en la agenda.";
                    }
                    if ($errorPanel === "" && !$tieneServicioCita && $estatus !== "Cancelada") {
                        $desdeMascota = agendaMinutos($hora)*60;
                        $hastaMascota = $desdeMascota+($duracionCita+AGENDA_MARGEN)*60;
                        $choque = DatosCitas::buscarSuperposicionMascota($conexion, $idMascota, $fecha, $idSeleccionado, $hastaMascota, $desdeMascota);

                        if ($choque->get_result()->num_rows) $errorPanel = "La mascota ya tiene una cita que se superpone con ese horario.";
                    }
                    if ($errorPanel === "") {
                        $conexion->begin_transaction();
                        if ($esNuevo) {
                            $consulta = DatosCitas::agregarCita($conexion, $cedulaCliente, $idMascota, $fecha, $hora, $estatus, $motivo, $tipoServicio, $duracionCita, $tipoCatalogo);

                        } else {
                            $consulta = DatosCitas::modificarCita($conexion, $cedulaCliente, $idMascota, $fecha, $hora, $estatus, $motivo, $tipoServicio, $duracionCita, $tipoCatalogo, $idSeleccionado);

                        }

                        $idAviso=$esNuevo ? $conexion->insert_id : $idSeleccionado;
                        avisarCambioCita($conexion,$idAviso,$esNuevo ? "registrada" : "actualizada");
                        $conexion->commit();
                        DatosCitas::liberarAgendaGuardada($conexion);
                        terminarPanel("citas.php", "La cita se guardó correctamente.");
                    }
                } catch (mysqli_sql_exception $error) {
                    $conexion->rollback();
                    $errorPanel = "No se pudo guardar la cita. Revisá el cliente, la mascota y el horario.";
                } finally {
                    DatosCitas::liberarAgenda($conexion);
                }
            }
        }
    }
}

$listaCitas = [];
$resultado = DatosCitas::listarCitas($conexion);

while ($cita = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower(implode(" ", $cita));

    $coincideVista = $vistaCitas === "todas" || ($vistaCitas === "hoy" && $cita["fecha"] === date("Y-m-d")) || ($vistaCitas === "proximas" && $cita["fecha"] . " " . substr($cita["hora"], 0, 5) >= date("Y-m-d H:i") && $cita["estatus"] === "Pendiente");
    $coincideFecha = $fechaFiltro === "" || $cita["fecha"] === $fechaFiltro;
    $coincideEstado = $estadoFiltro === "" || $cita["estatus"] === $estadoFiltro;
    if (($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) && $coincideVista && $coincideFecha && $coincideEstado) {
        $listaCitas[] = $cita;
    }
}

$listaClientes = DatosCitas::listarClientes($conexion)->fetch_all(MYSQLI_ASSOC);
$clienteFormulario = $citaSeleccionada["cedula_cliente"] ?? "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $clienteFormulario = trim($_POST["cedula_cliente"] ?? $clienteFormulario);
}

// Muestra la ficha del cliente sin copiar sus datos personales en la tabla de citas.
// La ficha se consulta por la cédula elegida, pero no se duplica dentro de cita.
// El formulario muestra datos personales actuales sin volver a guardarlos al reservar.
$datosClienteCita = null;
$telefonosClienteCita = [];
if ($citaSeleccionada && $accionPanel !== "eliminar" && $clienteFormulario !== "") {
    $consulta = DatosCitas::buscarFichaCliente($conexion, $clienteFormulario);

    $datosClienteCita = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if ($datosClienteCita) {
        $consulta = DatosCitas::listarTelefonosCliente($conexion, $clienteFormulario);

        $telefonosClienteCita = array_column($consulta->get_result()->fetch_all(MYSQLI_ASSOC), "telefono");
        $consulta->close();
    } elseif ($errorPanel === "") {
        $errorPanel = "Seleccioná un cliente registrado.";
    }
}
$consulta = DatosCitas::listarMascotasCliente($conexion, $clienteFormulario);

$listaMascotas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();
if ($esNuevo && $_SERVER["REQUEST_METHOD"] === "GET" && $listaMascotas && (int) $citaSeleccionada["id_mascota"] === 0) {
    $citaSeleccionada["id_mascota"] = $listaMascotas[0]["id_mascota"];
}
$hayVentanaPanel = $esNuevo || (bool) $citaSeleccionada;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaCitas); $listaCitas = paginarListadoPanel($listaCitas);
// El nombre se obtiene antes del HTML para que la vista no consulte la base.
// La plantilla solamente recibe esta variable y la imprime con escape.
$nombreClienteCita = nombreRegistroPanel("usuarios", $clienteFormulario);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/citas.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
