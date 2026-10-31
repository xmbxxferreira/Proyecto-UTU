<?php
require_once __DIR__ . "/operaciones.php";
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: consulta de horarios y reservas de cada cliente.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_agenda.php";
require_once __DIR__ . "/avisos.php";
require_once __DIR__ . "/auditoria.php";

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/config/conexion.php";
require_once dirname(__DIR__) . "/config/agenda.php";

// Agenda de la clínica. La ve cualquier persona, pero cada rol puede hacer cosas distintas:
//  - Visitante: consulta servicios, duraciones y horarios libres.
//  - Cliente: reserva, cancela y registra sus mascotas.
//  - Administrador: consulta horarios; gestiona las citas desde el panel.
iniciarSesionSegura();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function esc($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

// Conserva el mensaje en la sesión y vuelve a la página indicada después de la acción.

function terminar($destino, $tipo, $texto)
{
    global $conexion;
    if (isset($conexion)) registrarAuditoria($conexion, $_POST["accion"] ?? "consulta", $texto);
    $_SESSION["mensaje_agenda"] = [$tipo, $texto];
    // La redirección envía al navegador a la página de destino.
    // Cuando se completa una acción, exit impide seguir ejecutando el archivo.
    header("Location: " . $destino);
    exit;
}

$sesionActiva = isset($_SESSION["cedula_usuario"]);
$cedula = $_SESSION["cedula_usuario"] ?? "";
$rol = $_SESSION["rol_usuario"] ?? "cliente";
$esPersonal = $sesionActiva && $rol !== "cliente";
$esCliente = $sesionActiva && !$esPersonal;

if (empty($_SESSION["token_agenda"])) {
    $_SESSION["token_agenda"] = bin2hex(random_bytes(32));
}
// El token pertenece a la sesión y acompaña el formulario enviado.
// PHP lo compara antes de aceptar una operación que modifica información.
$token = $_SESSION["token_agenda"];

$conexion = (new ConexionBaseDatos())->conectar();
if (($_SERVER["REQUEST_METHOD"] ?? "")==="POST" && !bloquearCambios($conexion)) {http_response_code(409);exit("Hay otra operación en curso. Volvé a intentarlo en un momento.");}
comprobarSesionActual($conexion);
if (isset($_SESSION["cedula_usuario"]) && $_SERVER["REQUEST_METHOD"]==="GET") registrarAuditoria($conexion,"consulta_agenda","Se consultó la agenda.");
$sesionActiva = isset($_SESSION["cedula_usuario"]);
$cedula = $_SESSION["cedula_usuario"] ?? "";
$rol = $_SESSION["rol_usuario"] ?? "cliente";
$esPersonal = $sesionActiva && $rol !== "cliente";
$esCliente = $sesionActiva && !$esPersonal;
// Comprueba el permiso vigente; no hay excepción de reserva administrativa.
if ($esPersonal) {
    $permisoActual = DatosAgenda::buscarPermiso($conexion, $cedula)->get_result()->fetch_row()[0] ?? "";
    $esPersonal = isset($nombresRoles[$permisoActual]) && $permisoActual !== "cliente";
}
$puedeReservar = $esCliente;
// La reserva pública usa la identidad de la cuenta cliente que inició sesión.
// No acepta que se elija otro propietario por un campo enviado desde el navegador.
$clienteElegido = $esCliente ? $cedula : "";
$servicios = DatosAgenda::listarServiciosActivos($conexion)->fetch_all(MYSQLI_ASSOC);
$serviciosOnline = array_values(array_filter($servicios, "agendaServicioOnline"));
$servicioPorId = array_column($servicios, null, "id_tipo_servicio");
$hoy = date("Y-m-d");
$limite = date("Y-m-d", strtotime("+" . AGENDA_DIAS . " days"));

// ---------- Acciones (formularios POST) ----------
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    if ($accion==="estado" && (!$esPersonal || !tienePermiso($rol,"citas","modificar"))) {http_response_code(403);exit("Tu cargo no permite modificar citas.");}
    if (!$sesionActiva) {
        header("Location: login.php");
        exit;
    }
    if (!hash_equals($token, (string) ($_POST["token"] ?? ""))) {
        terminar("agenda.php", "danger", "El formulario venció. Intentá nuevamente.");
    }

    if ($accion === "reservar" && !$puedeReservar) {
        terminar("agenda.php", "info", "Como administrador no podés reservar desde esta agenda. Gestioná las citas desde el panel de control.");
    }
    if ($accion === "reservar" && $puedeReservar) {
        $servicio = $servicioPorId[(int) ($_POST["servicio"] ?? 0)] ?? null;
        $fecha = $_POST["fecha"] ?? "";
        $hora = $_POST["hora"] ?? "";
        $idMascota = (int) ($_POST["id_mascota"] ?? 0);
        $nota = trim($_POST["motivo"] ?? "");
        $volver = "agenda.php?servicio=" . (int) ($_POST["servicio"] ?? 0) . "&fecha=" . urlencode($fecha) . "#reservar";

        $clienteReserva = $clienteElegido;
        // Se comprueba el propietario en la base antes de reservar con una mascota.
        // El select del formulario ayuda a elegir, pero no reemplaza esta comprobación.
        $esMia = DatosAgenda::comprobarMascotaPropia($conexion, $idMascota, $clienteReserva)->get_result()->num_rows > 0;
        // Se cuentan las citas futuras del cliente para aplicar el límite de reservas.
        // Las citas pasadas no deben ocupar ese límite.
        $activas = (int) DatosAgenda::contarCitasActivas($conexion, $clienteReserva)->get_result()->fetch_row()[0];

        if ($clienteReserva === "") {
            terminar($volver, "danger", "Elegí explícitamente el cliente para esta prueba. No se asignan mascotas al administrador.");
        } elseif (!$servicio || !agendaServicioOnline($servicio) || !agendaFechaValida($fecha) || $fecha < $hoy || $fecha > $limite) {
            terminar("agenda.php", "danger", "Elegí un servicio y una fecha válidos.");
        } elseif (!$esMia) {
            terminar($volver, "danger", "Elegí una de tus mascotas.");
        } elseif ($activas >= AGENDA_MAX_ACTIVAS) {
            terminar($volver, "danger", "Ya tenés " . AGENDA_MAX_ACTIVAS . " citas pendientes. Cancelá o esperá a atender una para pedir otra.");
        } elseif (mb_strlen($nota) > 150) {
            terminar($volver, "danger", "El comentario puede tener hasta 150 caracteres.");
        }

        // El bloqueo evita que dos clientes reserven el mismo horario a la vez.
        if ((int) DatosAgenda::bloquearAgenda($conexion)->fetch_row()[0] !== 1) {
            terminar($volver, "danger", "La agenda está ocupada. Intentá nuevamente.");
        }
        try {
            $inicioReserva = agendaMinutos($hora) * 60;
            $finReserva = $inicioReserva + ((int)$servicio["duracion_minutos"] + AGENDA_MARGEN) * 60;
            $choqueMascota = DatosAgenda::buscarSuperposicionMascota($conexion, $idMascota, $fecha, $finReserva, $inicioReserva)->get_result()->num_rows > 0;
            if ($choqueMascota) {
                $resultado = ["danger", "La mascota ya tiene una cita en ese horario. Elegí otro bloque."];
            } elseif (!in_array($hora, agendaLibres($conexion, $fecha, $servicio), true)) {
                $resultado = ["danger", "Ese horario se acaba de ocupar. Elegí otro."];
            } else {
                $motivo = $servicio["nombre"] . ($nota !== "" ? " - " . $nota : "");
                $conexion->begin_transaction();
                DatosAgenda::agregarReserva($conexion, $clienteReserva, $idMascota, $fecha, $hora . ":00", $motivo, (stripos($servicio["nombre"], "cirug") !== false ? "cirugia" : (stripos($servicio["nombre"], "acical") !== false ? "acicalamiento" : (stripos($servicio["nombre"], "guarder") !== false ? "guarderia" : "consulta"))), $servicio["id_tipo_servicio"], $servicio["duracion_minutos"]);
                avisarCambioCita($conexion,$conexion->insert_id,"reservada");
                registrarAuditoria($conexion,"reservar_cita","Se reservó una cita desde la agenda.");
                $conexion->commit();
                $resultado = ["success", "Cita reservada para el " . date("d/m/Y", strtotime($fecha)) . " a las $hora. La reserva quedó registrada."];
            }
        } catch (Throwable $fallo) {
            $conexion->rollback();$resultado=["danger","No se pudo guardar la reserva. Volvé a consultar los horarios."];
        } finally {
            DatosAgenda::liberarAgenda($conexion);
        }
        terminar($resultado[0] === "success" ? "agenda.php" : $volver, $resultado[0], $resultado[1]);
    }

    if ($accion === "leer_aviso" && $esCliente) {
        DatosAvisos::marcarLeido($conexion,$cedula,(int)($_POST["id_aviso"] ?? 0));
        terminar("agenda.php#avisos-agenda","success","El recordatorio se marcó como leído.");
    }

    if ($accion === "cancelar" && $esCliente) {
        $horas = (int) AGENDA_CANCELAR_HORAS;
        $cancelada = DatosAgenda::cancelarReservaPropia($conexion, $horas, (int) ($_POST["id_cita"] ?? 0), $cedula)->affected_rows > 0;
        if ($cancelada) {avisarCambioCita($conexion,(int)($_POST["id_cita"] ?? 0),"cancelada");registrarAuditoria($conexion,"cancelar_cita","El cliente canceló una cita.");}
        terminar("agenda.php", $cancelada ? "success" : "danger", $cancelada ? "Cita cancelada correctamente." : "Solo se puede cancelar con al menos " . AGENDA_CANCELAR_HORAS . " horas de anticipación. Llamá a la clínica.");
    }

    if ($accion === "mascota" && $esCliente) {
        $m = [];
        foreach (["nombre", "tipo", "raza", "color", "peso", "sexo", "fecha_nacimiento"] as $campo) {
            $m[$campo] = trim($_POST[$campo] ?? "");
        }
        if (in_array("", $m, true)) {
            terminar("agenda.php", "danger", "Atención, se deben completar todos los datos de la mascota.");
        } elseif (mb_strlen($m["nombre"]) > 50 || mb_strlen($m["raza"]) > 50 || mb_strlen($m["color"]) > 40) {
            terminar("agenda.php", "danger", "Algún dato de la mascota es demasiado largo.");
        } elseif (!is_numeric($m["peso"]) || $m["peso"] <= 0 || $m["peso"] > 999) {
            terminar("agenda.php", "danger", "Ingresá un peso válido en kilos.");
        } elseif (!in_array($m["tipo"], ["perro", "gato", "ave", "roedor", "otro"], true) || !in_array($m["sexo"], ["macho", "hembra"], true)) {
            terminar("agenda.php", "danger", "Tipo o sexo no válidos.");
        } elseif (!agendaFechaValida($m["fecha_nacimiento"]) || $m["fecha_nacimiento"] > $hoy) {
            terminar("agenda.php", "danger", "Ingresá una fecha de nacimiento válida.");
        }
        // La mascota y su historia clínica se guardan juntas.
        // Los cambios relacionados comienzan como una única operación.
        // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
        $conexion->begin_transaction();
        $nueva = DatosAgenda::agregarMascota($conexion, $cedula, $m["nombre"], $m["raza"], $m["color"], $m["peso"], $m["tipo"], $m["sexo"], $m["fecha_nacimiento"]);
        DatosAgenda::agregarHistoria($conexion, $nueva->insert_id);
        // Solo después de guardar correctamente todas las partes se confirma la operación.
        // Esto deja juntas las filas que deben representar un mismo registro.
        $conexion->commit();
        terminar("agenda.php", "success", "Mascota registrada correctamente.");
    }

    if ($accion === "estado" && $esPersonal && tienePermiso($rol,"citas","modificar")) {
        $dia = agendaFechaValida($_POST["dia"] ?? "") ? $_POST["dia"] : $hoy;
        $nuevo = $_POST["nuevo"] ?? "";
        if (!in_array($nuevo, ["Pendiente", "Atendida", "Cancelada"], true)) {
            terminar("agenda.php?dia=$dia", "danger", "Estado no válido.");
        }
        // Una cita con servicio conserva el estado correspondiente a esa atención.
        $estadoServicio = DatosAgenda::buscarEstadoServicio($conexion, (int) ($_POST["id_cita"] ?? 0))->get_result()->fetch_row()[0] ?? null;
        if ($estadoServicio !== null && $nuevo !== ($estadoServicio === "Finalizado" ? "Atendida" : "Pendiente")) {
            terminar("agenda.php?dia=$dia", "danger", "El estado de esta cita se determina desde el servicio vinculado.");
        }
        DatosAgenda::modificarEstadoCita($conexion, $nuevo, (int) ($_POST["id_cita"] ?? 0));
        avisarCambioCita($conexion,(int)($_POST["id_cita"] ?? 0),"con estado ".$nuevo);
        terminar("agenda.php?dia=$dia", "success", "Cita actualizada: $nuevo.");
    }

    terminar("agenda.php", "danger", "No tenés permiso para esa acción.");
}

// ---------- Datos para mostrar ----------
$mensaje = $_SESSION["mensaje_agenda"] ?? null;
unset($_SESSION["mensaje_agenda"]);

$servicioElegido = $servicioPorId[(int) ($_GET["servicio"] ?? 0)] ?? null;
if ($servicioElegido && !agendaServicioOnline($servicioElegido)) $servicioElegido = null;
$fechaElegida = (string) ($_GET["fecha"] ?? "");
$fechaOk = agendaFechaValida($fechaElegida) && $fechaElegida >= $hoy && $fechaElegida <= $limite;
$libres = [];
$avisoFecha = "";
if ($servicioElegido && $fechaOk) {
    $libres = agendaLibres($conexion, $fechaElegida, $servicioElegido);
    if (agendaHorario($fechaElegida, $servicioElegido["recurso"]) === []) {
        $avisoFecha = "La clínica no atiende los domingos.";
    } elseif ($libres === []) {
        $avisoFecha = "No quedan horarios libres para ese día. Probá con otra fecha.";
    }
} elseif ($servicioElegido && $fechaElegida !== "") {
    $avisoFecha = "Elegí una fecha entre hoy y los próximos " . AGENDA_DIAS . " días.";
}

$mascotas = $citas = [];
if ($puedeReservar && $clienteElegido !== "") {
    $mascotas = DatosAgenda::listarMascotasPropias($conexion, $clienteElegido)->get_result()->fetch_all(MYSQLI_ASSOC);
}
// El filtro de visitas es independiente del servicio o fecha que se está reservando.
// Solamente admite identificadores que estén en la lista de mascotas de esta cuenta.
$idMascotaCitas=0;
$errorFiltroCitas="";
$mascotaCitasRecibida=trim($_GET["mascota_citas"] ?? "");
if ($esCliente && $mascotaCitasRecibida!=="") {
    foreach ($mascotas as $mascotaPropia) {
        if ((string)$mascotaPropia["id_mascota"]===$mascotaCitasRecibida) {
            $idMascotaCitas=(int)$mascotaPropia["id_mascota"];
            break;
        }
    }
    // Un identificador ajeno no se reemplaza por otra mascota ni consulta su historial.
    if ($idMascotaCitas===0) $errorFiltroCitas="Elegí una mascota de tu cuenta para consultar sus citas.";
}
if ($esCliente && $errorFiltroCitas==="") {
    // La capa de datos agrega el filtro a la consulta y mantiene la condición de dueño.
    $consultaCitasPropias=DatosAgenda::listarCitasPropias($conexion,$cedula,$idMascotaCitas);
    $citas=$consultaCitasPropias->get_result()->fetch_all(MYSQLI_ASSOC);
    $consultaCitasPropias->close();
}
$avisosAgenda=[];
if ($esCliente) {
    // La generación no se repite mientras otra operación de mantenimiento tiene el bloqueo.
    if (bloquearCambios($conexion,0)) {
        try { generarAvisosPendientes($conexion); } finally { liberarCambios($conexion); }
    }
    $consultaAvisos=DatosAvisos::listar($conexion,$cedula,true);
    $avisosAgenda=$consultaAvisos->get_result()->fetch_all(MYSQLI_ASSOC);$consultaAvisos->close();
}
$datosCliente = null;
if ($puedeReservar && $clienteElegido !== "") {
    $datosCliente = DatosAgenda::buscarDatosCliente($conexion, $clienteElegido)->get_result()->fetch_assoc();
}
$vacia = $mascotas === [];

// Prepara los bloques de atención; la vista solo muestra su disponibilidad.
// Las reglas calculan los bloques antes de generar la plantilla.
// La vista recibe la hora y si está disponible; no necesita ejecutar consultas SQL.
$bloquesHorarios = [];
if ($servicioElegido && $fechaOk) {
    // Se muestran solamente las franjas habilitadas, sin bloques durante el descanso.
    foreach (agendaHorario($fechaElegida, $servicioElegido["recurso"]) as $franja) {
        for ($minuto=$franja[0]; $minuto+(int)$servicioElegido["duracion_minutos"]<=$franja[1]; $minuto+=agendaPaso($servicioElegido["recurso"])) {
            $hora = agendaHora($minuto);
            $bloquesHorarios[] = ["hora"=>$hora, "tieneDisponible"=>in_array($hora, $libres, true)];
        }
    }
}

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/agenda.php";
