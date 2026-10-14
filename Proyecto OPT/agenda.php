<?php

require_once __DIR__ . "/config/sesion.php";
require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/config/agenda.php";

// Agenda de la clínica. La ve cualquier persona, pero cada rol puede hacer cosas distintas:
//  - Visitante: consulta servicios, duraciones y horarios libres.
//  - Cliente: reserva, cancela y registra sus mascotas.
//  - Personal (administrador, recepcionista, veterinario): ve el día, maneja la sala de espera y anota clientes sin turno.
iniciarSesionSegura();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function esc($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

// Ejecuta una consulta preparada; todos los datos viajan como parámetros.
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
    $_SESSION["mensaje_agenda"] = [$tipo, $texto];
    header("Location: " . $destino);
    exit;
}

$sesionActiva = isset($_SESSION["cedula_usuario"]);
$cedula = $_SESSION["cedula_usuario"] ?? "";
$rol = $_SESSION["rol_usuario"] ?? "cliente";
$esPersonal = $sesionActiva && in_array($rol, ["administrador", "recepcionista", "veterinario"], true);
$esCliente = $sesionActiva && !$esPersonal;

if (empty($_SESSION["token_agenda"])) {
    $_SESSION["token_agenda"] = bin2hex(random_bytes(32));
}
$token = $_SESSION["token_agenda"];

$conexion = (new ConexionBaseDatos())->conectar();
$servicios = $conexion->query("SELECT * FROM tipo_servicio WHERE activo = 1 ORDER BY id_tipo_servicio")->fetch_all(MYSQLI_ASSOC);
$servicioPorId = array_column($servicios, null, "id_tipo_servicio");
$hoy = date("Y-m-d");
$limite = date("Y-m-d", strtotime("+" . AGENDA_DIAS . " days"));

// ---------- Acciones (formularios POST) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    if (!$sesionActiva) {
        header("Location: login.php");
        exit;
    }
    if (!hash_equals($token, (string) ($_POST["token"] ?? ""))) {
        terminar("agenda.php", "danger", "El formulario venció. Intentá nuevamente.");
    }

    if ($accion === "reservar" && $esCliente) {
        $servicio = $servicioPorId[(int) ($_POST["servicio"] ?? 0)] ?? null;
        $fecha = $_POST["fecha"] ?? "";
        $hora = $_POST["hora"] ?? "";
        $idMascota = (int) ($_POST["id_mascota"] ?? 0);
        $nota = trim($_POST["motivo"] ?? "");
        $volver = "agenda.php?servicio=" . (int) ($_POST["servicio"] ?? 0) . "&fecha=" . urlencode($fecha) . "#reservar";

        $esMia = consulta($conexion, "SELECT 1 FROM mascota WHERE id_mascota = ? AND cedula_cliente = ?", [$idMascota, $cedula])->get_result()->num_rows > 0;
        $activas = (int) consulta($conexion, "SELECT COUNT(*) FROM cita WHERE cedula_cliente = ? AND estatus IN ('Pendiente', 'Confirmada') AND TIMESTAMP(fecha, hora) >= NOW()", [$cedula])->get_result()->fetch_row()[0];

        if (!$servicio || !agendaFechaValida($fecha) || $fecha < $hoy || $fecha > $limite) {
            terminar("agenda.php", "danger", "Elegí un servicio y una fecha válidos.");
        } elseif (!$esMia) {
            terminar($volver, "danger", "Elegí una de tus mascotas.");
        } elseif ($activas >= AGENDA_MAX_ACTIVAS) {
            terminar($volver, "danger", "Ya tenés " . AGENDA_MAX_ACTIVAS . " citas pendientes. Cancelá o esperá a atender una para pedir otra.");
        } elseif (mb_strlen($nota) > 150) {
            terminar($volver, "danger", "El comentario puede tener hasta 150 caracteres.");
        }

        // El bloqueo evita que dos clientes reserven el mismo horario a la vez.
        $conexion->query("SELECT GET_LOCK('agenda_sienra', 5)");
        try {
            if (!in_array($hora, agendaLibres($conexion, $fecha, $servicio), true)) {
                $resultado = ["danger", "Ese horario se acaba de ocupar. Elegí otro."];
            } else {
                $motivo = $servicio["nombre"] . ($nota !== "" ? " - " . $nota : "");
                consulta($conexion, "INSERT INTO cita (cedula_cliente, id_mascota, fecha, hora, estatus, motivo, id_tipo_servicio, duracion_minutos, origen) VALUES (?, ?, ?, ?, 'Pendiente', ?, ?, ?, 'Agenda')",
                    [$cedula, $idMascota, $fecha, $hora . ":00", $motivo, $servicio["id_tipo_servicio"], $servicio["duracion_minutos"]]);
                $resultado = ["success", "Cita reservada para el " . date("d/m/Y", strtotime($fecha)) . " a las $hora. La clínica la confirmará."];
            }
        } finally {
            $conexion->query("SELECT RELEASE_LOCK('agenda_sienra')");
        }
        terminar($resultado[0] === "success" ? "agenda.php" : $volver, $resultado[0], $resultado[1]);
    }

    if ($accion === "cancelar" && $esCliente) {
        $horas = (int) AGENDA_CANCELAR_HORAS;
        $cancelada = consulta($conexion, "UPDATE cita SET estatus = 'Cancelada' WHERE id_cita = ? AND cedula_cliente = ? AND estatus IN ('Pendiente', 'Confirmada') AND TIMESTAMP(fecha, hora) >= DATE_ADD(NOW(), INTERVAL $horas HOUR)", [(int) ($_POST["id_cita"] ?? 0), $cedula])->affected_rows > 0;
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
        $conexion->begin_transaction();
        $nueva = consulta($conexion, "INSERT INTO mascota (cedula_cliente, nombre, raza, color, peso, tipo, sexo, fecha_nacimiento) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$cedula, $m["nombre"], $m["raza"], $m["color"], $m["peso"], $m["tipo"], $m["sexo"], $m["fecha_nacimiento"]]);
        consulta($conexion, "INSERT INTO historia_clinica (id_mascota) VALUES (?)", [$nueva->insert_id]);
        $conexion->commit();
        terminar("agenda.php", "success", "Mascota registrada correctamente.");
    }

    if ($accion === "estado" && $esPersonal) {
        $dia = agendaFechaValida($_POST["dia"] ?? "") ? $_POST["dia"] : $hoy;
        $nuevo = $_POST["nuevo"] ?? "";
        if (!in_array($nuevo, ["Pendiente", "Confirmada", "En espera", "Atendida", "Cancelada"], true)) {
            terminar("agenda.php?dia=$dia", "danger", "Estado no válido.");
        }
        // Al marcar "En espera" se guarda la hora de llegada, que ordena la sala de espera.
        consulta($conexion, "UPDATE cita SET estatus = ?, hora_llegada = IF(? = 'En espera' AND hora_llegada IS NULL, CURTIME(), hora_llegada) WHERE id_cita = ?", [$nuevo, $nuevo, (int) ($_POST["id_cita"] ?? 0)]);
        terminar("agenda.php?dia=$dia", "success", "Cita actualizada: $nuevo.");
    }

    if ($accion === "sinturno" && $esPersonal) {
        $mascota = consulta($conexion, "SELECT cedula_cliente FROM mascota WHERE id_mascota = ?", [(int) ($_POST["id_mascota"] ?? 0)])->get_result()->fetch_assoc();
        $servicio = $servicioPorId[(int) ($_POST["servicio"] ?? 0)] ?? null;
        $nota = trim($_POST["motivo"] ?? "");
        if (!$mascota || !$servicio || mb_strlen($nota) > 150) {
            terminar("agenda.php", "danger", "Elegí una mascota y un servicio válidos.");
        }
        $ahora = date("H:i:00");
        consulta($conexion, "INSERT INTO cita (cedula_cliente, id_mascota, fecha, hora, estatus, motivo, id_tipo_servicio, duracion_minutos, hora_llegada, origen) VALUES (?, ?, ?, ?, 'En espera', ?, ?, ?, ?, 'Sin turno')",
            [$mascota["cedula_cliente"], (int) $_POST["id_mascota"], $hoy, $ahora, $servicio["nombre"] . ($nota !== "" ? " - " . $nota : ""), $servicio["id_tipo_servicio"], $servicio["duracion_minutos"], $ahora]);
        terminar("agenda.php", "success", "Cliente sin turno agregado a la sala de espera.");
    }

    terminar("agenda.php", "danger", "No tenés permiso para esa acción.");
}

// ---------- Datos para mostrar ----------
$mensaje = $_SESSION["mensaje_agenda"] ?? null;
unset($_SESSION["mensaje_agenda"]);

$servicioElegido = $servicioPorId[(int) ($_GET["servicio"] ?? 0)] ?? null;
$fechaElegida = (string) ($_GET["fecha"] ?? "");
$fechaOk = agendaFechaValida($fechaElegida) && $fechaElegida >= $hoy && $fechaElegida <= $limite;
$busquedaHorarios = $servicioElegido !== null && $fechaOk;
$libres = [];
$avisoFecha = "";
if ($busquedaHorarios) {
    $libres = agendaLibres($conexion, $fechaElegida, $servicioElegido);
    if (agendaHorario($fechaElegida) === null) {
        $avisoFecha = "La clínica no atiende los domingos.";
    } elseif ($libres === []) {
        $avisoFecha = "No quedan horarios libres para ese día. Probá con otra fecha.";
    }
} elseif ($servicioElegido && $fechaElegida !== "") {
    $avisoFecha = "Elegí una fecha entre hoy y los próximos " . AGENDA_DIAS . " días.";
}

$mascotas = $citas = $diaCitas = $todasMascotas = [];
if ($esCliente) {
    $mascotas = consulta($conexion, "SELECT id_mascota, nombre, tipo FROM mascota WHERE cedula_cliente = ? ORDER BY nombre", [$cedula])->get_result()->fetch_all(MYSQLI_ASSOC);
    $citas = consulta($conexion, "SELECT c.id_cita, c.fecha, c.hora, c.estatus, c.duracion_minutos, c.motivo, m.nombre AS mascota,
            (TIMESTAMP(c.fecha, c.hora) >= DATE_ADD(NOW(), INTERVAL " . (int) AGENDA_CANCELAR_HORAS . " HOUR)) AS se_puede_cancelar
        FROM cita AS c INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota
        WHERE c.cedula_cliente = ? ORDER BY c.fecha DESC, c.hora DESC LIMIT 50", [$cedula])->get_result()->fetch_all(MYSQLI_ASSOC);
}
$dia = $hoy;
if ($esPersonal) {
    $dia = agendaFechaValida((string) ($_GET["dia"] ?? "")) ? $_GET["dia"] : $hoy;
    $diaCitas = consulta($conexion, "SELECT c.*, m.nombre AS mascota, u.nombre AS dueno, u.apellido AS dueno_apellido
        FROM cita AS c INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente
        WHERE c.fecha = ?", [$dia])->get_result()->fetch_all(MYSQLI_ASSOC);
    // Primero quienes esperan (por orden de atención), luego los atendidos y al final los cancelados.
    $rango = ["Atendida" => 1, "Cancelada" => 2];
    usort($diaCitas, fn($a, $b) => [$rango[$a["estatus"]] ?? 0, agendaOrdenAtencion($a)] <=> [$rango[$b["estatus"]] ?? 0, agendaOrdenAtencion($b)]);
    $todasMascotas = $conexion->query("SELECT m.id_mascota, m.nombre, u.nombre AS dueno, u.apellido FROM mascota AS m INNER JOIN usuario AS u ON u.cedula = m.cedula_cliente ORDER BY m.nombre LIMIT 500")->fetch_all(MYSQLI_ASSOC);
}
$vacia = $mascotas === [];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agenda | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-panel">
    <header class="encabezado-panel">
        <div class="contenedor-encabezado-panel">
            <a class="marca-sienra" href="index.php">
                <span class="logo-marca"><img src="assets/img/logo-sienra-provisional.png" alt="Logo de Veterinaria Sienra"></span>
                <span class="texto-marca"><span>Clínica Veterinaria</span><strong>Sienra</strong></span>
            </a>
            <div class="acciones-encabezado-panel">
                <a class="btn boton-borde-sienra" href="index.php">Inicio</a>
                <?php if ($sesionActiva): ?>
                    <a class="btn boton-borde-sienra" href="perfil.php">Mi perfil</a>
                    <a class="btn boton-sienra" href="cerrar_sesion.php">Cerrar sesión</a>
                <?php else: ?>
                    <a class="btn boton-borde-sienra" href="login.php">Ingresar</a>
                    <a class="btn boton-sienra" href="registro.php">Registrarse</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="contenido-panel">
        <div class="encabezado-contenido-panel">
            <span class="subtitulo-seccion"><?= $esPersonal ? "Personal de la clínica" : "Reservá tu turno" ?></span>
            <h1>Agenda</h1>
            <p>Cada servicio reserva el tiempo que necesita. Dejamos un margen entre citas para atender urgencias y a quienes llegan sin turno.</p>
        </div>

        <?php if ($mensaje): ?><div id="mensaje-agenda" class="alert alert-<?= esc($mensaje[0]) ?>" role="status"><?= esc($mensaje[1]) ?></div><?php endif; ?>

        <?php if ($esPersonal): ?>
        <!-- ===== Personal: agenda del día y sala de espera ===== -->
        <section class="tarjeta-interna mb-4" id="agenda-dia">
            <form method="get" action="agenda.php" class="d-flex flex-wrap gap-2 align-items-end mb-3">
                <div><label class="form-label" for="dia">Día</label><input id="dia" name="dia" type="date" class="form-control" value="<?= esc($dia) ?>"></div>
                <button class="btn boton-borde-sienra" type="submit">Ver día</button>
                <span class="ms-auto text-muted">Orden de atención: con turno desde su hora; sin turno desde su llegada.</span>
            </form>
            <div class="table-responsive">
                <table class="table tabla-usuarios align-middle mb-0">
                    <thead><tr><th>#</th><th>Turno</th><th>Llegada</th><th>Mascota</th><th>Cliente</th><th>Servicio</th><th>Origen</th><th>Estado</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if ($diaCitas === []): ?><tr><td colspan="9"><div class="estado-vacio"><strong>No hay citas para este día</strong></div></td></tr><?php endif; ?>
                    <?php $orden = 0; foreach ($diaCitas as $c): $activa = !in_array($c["estatus"], ["Atendida", "Cancelada"], true); ?>
                        <tr>
                            <td><?= $activa ? ++$orden : "—" ?></td>
                            <td><?= esc(substr($c["hora"], 0, 5)) ?> – <?= esc(agendaHora(agendaMinutos($c["hora"]) + (int) $c["duracion_minutos"])) ?></td>
                            <td><?= $c["hora_llegada"] ? esc(substr($c["hora_llegada"], 0, 5)) : "—" ?></td>
                            <td><?= esc($c["mascota"]) ?></td>
                            <td><?= esc($c["dueno"] . " " . $c["dueno_apellido"]) ?></td>
                            <td><?= esc($c["motivo"]) ?></td>
                            <td><?= esc($c["origen"]) ?></td>
                            <td><span class="insignia-rol"><?= esc($c["estatus"]) ?></span></td>
                            <td>
                                <form action="agenda.php" method="post" class="d-flex flex-wrap gap-1">
                                    <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="estado">
                                    <input type="hidden" name="id_cita" value="<?= esc($c["id_cita"]) ?>"><input type="hidden" name="dia" value="<?= esc($dia) ?>">
                                    <?php if ($activa): ?>
                                        <?php if ($c["estatus"] === "Pendiente"): ?><button class="btn btn-sm boton-borde-sienra" name="nuevo" value="Confirmada">Confirmar</button><?php endif; ?>
                                        <?php if ($c["estatus"] !== "En espera"): ?><button class="btn btn-sm boton-borde-sienra" name="nuevo" value="En espera">Llegó</button><?php endif; ?>
                                        <button class="btn btn-sm boton-sienra" name="nuevo" value="Atendida">Atendida</button>
                                        <button class="btn btn-sm btn-outline-danger" name="nuevo" value="Cancelada" onclick="return confirm('¿Cancelar esta cita?');">Cancelar</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="tarjeta-interna mb-4">
            <h2>Cliente sin turno</h2>
            <form action="agenda.php" method="post" class="row g-3">
                <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="sinturno">
                <div class="col-12 col-md-4"><label class="form-label" for="st-mascota">Mascota</label>
                    <select id="st-mascota" name="id_mascota" class="form-select" required>
                        <option value="">Elegir…</option>
                        <?php foreach ($todasMascotas as $m): ?><option value="<?= esc($m["id_mascota"]) ?>"><?= esc($m["nombre"] . " — " . $m["dueno"] . " " . $m["apellido"]) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-12 col-md-3"><label class="form-label" for="st-servicio">Servicio</label>
                    <select id="st-servicio" name="servicio" class="form-select" required>
                        <?php foreach ($servicios as $s): ?><option value="<?= esc($s["id_tipo_servicio"]) ?>"><?= esc($s["nombre"]) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-12 col-md-3"><label class="form-label" for="st-motivo">Comentario (opcional)</label><input id="st-motivo" name="motivo" class="form-control" maxlength="150"></div>
                <div class="col-12 col-md-2 d-grid align-items-end"><button class="btn boton-sienra" type="submit">Agregar a la espera</button></div>
            </form>
        </section>
        <?php endif; ?>

        <!-- ===== Servicios y duraciones (todos) ===== -->
        <section class="mb-4">
            <div class="row g-3">
                <?php foreach ($servicios as $s): ?>
                    <div class="col-12 col-md-6 col-xl">
                        <a class="tarjeta-interna d-block h-100 text-decoration-none" href="agenda.php?servicio=<?= esc($s["id_tipo_servicio"]) ?>#reservar" style="<?= $servicioElegido && $servicioElegido["id_tipo_servicio"] == $s["id_tipo_servicio"] ? "outline:2px solid currentColor;" : "" ?>">
                            <strong><?= esc($s["nombre"]) ?></strong>
                            <div class="insignia-rol my-2"><?= esc(agendaDuracion((int) $s["duracion_minutos"])) ?></div>
                            <div><?= esc($s["descripcion"]) ?></div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="mt-3 mb-0 text-muted">La guardería no usa turnos: consultá el ingreso en la clínica.</p>
        </section>

        <!-- ===== Horarios libres y reserva ===== -->
        <section class="tarjeta-interna mb-4" id="reservar">
            <h2><?= $esCliente ? "Reservar una cita" : "Horarios disponibles" ?></h2>
            <form id="form-ver-horarios" method="get" action="agenda.php#reservar" class="row g-3 mb-3" aria-controls="horarios-disponibles">
                <div class="col-12 col-md-5"><label class="form-label" for="f-servicio">Servicio</label>
                    <select id="f-servicio" name="servicio" class="form-select" required>
                        <option value="">Elegir…</option>
                        <?php foreach ($servicios as $s): ?><option value="<?= esc($s["id_tipo_servicio"]) ?>" <?= $servicioElegido && $servicioElegido["id_tipo_servicio"] == $s["id_tipo_servicio"] ? "selected" : "" ?>><?= esc($s["nombre"] . " (" . agendaDuracion((int) $s["duracion_minutos"]) . ")") ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-8 col-md-4"><label class="form-label" for="f-fecha">Fecha</label>
                    <input id="f-fecha" name="fecha" type="date" class="form-control" min="<?= $hoy ?>" max="<?= $limite ?>" value="<?= esc($fechaOk ? $fechaElegida : "") ?>" required></div>
                <div class="col-4 col-md-3 d-grid align-items-end"><button class="btn boton-borde-sienra" type="submit">Ver horarios</button></div>
            </form>

            <?php if ($avisoFecha !== ""): ?><div class="alert alert-warning mb-0"><?= esc($avisoFecha) ?></div><?php endif; ?>

            <div id="horarios-disponibles" class="mt-3" aria-live="polite">
            <?php if ($busquedaHorarios): ?>
                <div class="alert alert-info mb-3">
                    Horarios disponibles para <strong><?= esc($servicioElegido["nombre"]) ?></strong> el <strong><?= esc(date("d/m/Y", strtotime($fechaElegida))) ?></strong>.
                </div>
            <?php endif; ?>
            <?php if ($libres !== []): ?>
                <?php if ($esCliente && $vacia): ?>
                    <div class="alert alert-info">Para reservar, primero registrá a tu mascota (más abajo).</div>
                <?php endif; ?>
                <form action="agenda.php" method="post" class="row g-3">
                    <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="reservar">
                    <input type="hidden" name="servicio" value="<?= esc($servicioElegido["id_tipo_servicio"]) ?>"><input type="hidden" name="fecha" value="<?= esc($fechaElegida) ?>">
                    <?php if ($esCliente && !$vacia): ?>
                        <div class="col-12 col-md-5"><label class="form-label" for="r-mascota">Mascota</label>
                            <select id="r-mascota" name="id_mascota" class="form-select" required>
                                <?php foreach ($mascotas as $m): ?><option value="<?= esc($m["id_mascota"]) ?>"><?= esc($m["nombre"]) ?> (<?= esc($m["tipo"]) ?>)</option><?php endforeach; ?>
                            </select></div>
                        <div class="col-12 col-md-7"><label class="form-label" for="r-motivo">Comentario (opcional)</label><input id="r-motivo" name="motivo" class="form-control" maxlength="150" placeholder="Ej.: no quiere comer"></div>
                    <?php endif; ?>
                    <div class="col-12">
                        <p class="mb-2"><strong><?= count($libres) ?></strong> horarios libres para <?= esc($servicioElegido["nombre"]) ?> el <?= esc(date("d/m/Y", strtotime($fechaElegida))) ?>:</p>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($libres as $hora): ?>
                                <?php if ($esCliente && !$vacia): ?>
                                    <button type="submit" class="btn boton-borde-sienra" name="hora" value="<?= esc($hora) ?>" onclick="return confirm('¿Reservar a las <?= esc($hora) ?>?');"><?= esc($hora) ?></button>
                                <?php else: ?>
                                    <span class="insignia-rol"><?= esc($hora) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!$sesionActiva): ?><p class="mt-3 mb-0"><a href="login.php">Ingresá</a> o <a href="registro.php">registrate</a> para reservar.</p><?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
            </div>
        </section>

        <?php if ($esCliente): ?>
        <!-- ===== Cliente: sus citas y sus mascotas ===== -->
        <section class="tarjeta-interna mb-4">
            <h2>Mis citas</h2>
            <div class="table-responsive">
                <table id="tabla-citas" class="table tabla-usuarios align-middle mb-0">
                    <thead><tr><th>Fecha</th><th>Hora</th><th>Mascota</th><th>Servicio</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($citas === []): ?><tr><td colspan="6"><div class="estado-vacio"><strong>Todavía no tenés citas</strong></div></td></tr><?php endif; ?>
                    <?php foreach ($citas as $c): ?>
                        <tr>
                            <td><?= esc(date("d/m/Y", strtotime($c["fecha"]))) ?></td>
                            <td><?= esc(substr($c["hora"], 0, 5)) ?> (<?= esc(agendaDuracion((int) $c["duracion_minutos"])) ?>)</td>
                            <td><?= esc($c["mascota"]) ?></td>
                            <td><?= esc($c["motivo"]) ?></td>
                            <td><span class="insignia-rol"><?= esc($c["estatus"]) ?></span></td>
                            <td>
                                <?php if (in_array($c["estatus"], ["Pendiente", "Confirmada"], true) && $c["se_puede_cancelar"]): ?>
                                    <form action="agenda.php" method="post" onsubmit="return confirm('¿Seguro que querés cancelar esta cita?');">
                                        <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id_cita" value="<?= esc($c["id_cita"]) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <details class="tarjeta-interna mb-4" <?= $vacia ? "open" : "" ?>>
            <summary><strong>Registrar una mascota</strong></summary>
            <form action="agenda.php" method="post" class="row g-3 mt-1">
                <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="mascota">
                <div class="col-6 col-md-3"><label class="form-label" for="m-nombre">Nombre</label><input id="m-nombre" name="nombre" class="form-control" maxlength="50" required></div>
                <div class="col-6 col-md-3"><label class="form-label" for="m-tipo">Tipo</label><select id="m-tipo" name="tipo" class="form-select" required><?php foreach (["perro", "gato", "ave", "roedor", "otro"] as $tipo): ?><option><?= $tipo ?></option><?php endforeach; ?></select></div>
                <div class="col-6 col-md-3"><label class="form-label" for="m-raza">Raza</label><input id="m-raza" name="raza" class="form-control" maxlength="50" required></div>
                <div class="col-6 col-md-3"><label class="form-label" for="m-color">Color</label><input id="m-color" name="color" class="form-control" maxlength="40" required></div>
                <div class="col-4 col-md-3"><label class="form-label" for="m-peso">Peso (kg)</label><input id="m-peso" name="peso" type="number" step="0.01" min="0.01" class="form-control" required></div>
                <div class="col-4 col-md-3"><label class="form-label" for="m-sexo">Sexo</label><select id="m-sexo" name="sexo" class="form-select" required><option>macho</option><option>hembra</option></select></div>
                <div class="col-4 col-md-3"><label class="form-label" for="m-nac">Nacimiento</label><input id="m-nac" name="fecha_nacimiento" type="date" max="<?= $hoy ?>" class="form-control" required></div>
                <div class="col-12 col-md-3 d-grid align-items-end"><button class="btn boton-borde-sienra" type="submit">Registrar mascota</button></div>
            </form>
        </details>
        <?php endif; ?>
    </main>
</body>
</html>
