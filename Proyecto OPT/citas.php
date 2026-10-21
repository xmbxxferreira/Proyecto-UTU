<?php

$tituloPanel = "Citas";
$seccionPanel = "citas";
$descripcionPanel = "Consulta y modifica las citas de atención.";
require_once __DIR__ . "/config/panel.php";
require_once __DIR__ . "/config/agenda.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idSeleccionado = (int) ($_POST["id_cita"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accionPanel = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$citaSeleccionada = null;
$esNuevo = isset($_GET["nuevo"]) || $accionPanel === "agregar";
if ($esNuevo) {
    $accionPanel = "agregar";
    $citaSeleccionada = ["id_cita" => 0, "cedula_cliente" => "", "id_mascota" => 0, "fecha" => date("Y-m-d"), "hora" => date("H:i"), "estatus" => "Pendiente", "motivo" => "", "id_tipo_servicio" => null, "duracion_minutos" => 30];
}

// Busca por su clave la cita que se va a modificar o eliminar.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT * FROM cita WHERE id_cita = ?");
    $consulta->bind_param("i", $idSeleccionado);
    $consulta->execute();
    $citaSeleccionada = $consulta->get_result()->fetch_assoc();

    if (!$citaSeleccionada) {
        $errorPanel = "La cita no existe.";
    }
}

// Servicios reservables: su duración define cuánto tiempo ocupa la cita en la agenda.
$tiposServicio = $conexion->query("SELECT id_tipo_servicio, nombre, duracion_minutos FROM tipo_servicio WHERE activo = 1 ORDER BY id_tipo_servicio")->fetch_all(MYSQLI_ASSOC);
$tipoPorId = array_column($tiposServicio, null, "id_tipo_servicio");

// Las bajas y modificaciones se reciben por POST, no desde un enlace.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && $citaSeleccionada) {
    if ($accionPanel === "eliminar") {
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirma la eliminación de la cita.";
        } elseif (eliminarRegistroPanel("cita", "id_cita", $idSeleccionado)) {
            terminarPanel("citas.php", "La cita fue eliminada.");
        }
    } elseif (in_array($accionPanel, ["modificar", "agregar"], true)) {
        $cedulaCliente = trim($_POST["cedula_cliente"] ?? "");
        $idMascota = (int) ($_POST["id_mascota"] ?? 0);
        $fecha = trim($_POST["fecha"] ?? "");
        $hora = trim($_POST["hora"] ?? "");
        $estatus = trim($_POST["estatus"] ?? "");
        $motivo = trim($_POST["motivo"] ?? "");
        $idTipoServicio = (int) ($_POST["id_tipo_servicio"] ?? 0);

        $fechaHoraOriginal = $citaSeleccionada["fecha"] . " " . substr($citaSeleccionada["hora"], 0, 5);

        // Conserva en el formulario los valores escritos si hay un error.
        $citaSeleccionada = array_merge($citaSeleccionada, [
                "cedula_cliente" => $cedulaCliente,
                "id_mascota" => $idMascota,
                "fecha" => $fecha,
                "hora" => $hora,
                "estatus" => $estatus,
                "motivo" => $motivo,
                "id_tipo_servicio" => $idTipoServicio > 0 ? $idTipoServicio : null
            ]);

        if (!fechaValidaPanel($fecha) || !fechaValidaPanel($hora, "H:i")) {
            $errorPanel = "Ingresa una fecha y una hora válidas.";
        } elseif (($esNuevo || $fecha . " " . $hora !== $fechaHoraOriginal) && $fecha . " " . $hora < date("Y-m-d H:i")) {
            $errorPanel = "No se puede agendar ni trasladar una cita a una fecha y hora que ya pasaron.";
        } elseif ($estatus === "" || strlen($estatus) > 25 || $motivo === "" || strlen($motivo) > 200) {
            $errorPanel = "Completa el estado y el motivo respetando su longitud máxima.";
        } elseif ($idTipoServicio > 0 && !isset($tipoPorId[$idTipoServicio])) {
            $errorPanel = "Elegí un tipo de servicio válido.";
        } else {
            $consulta = $conexion->prepare("SELECT id_mascota FROM mascota WHERE id_mascota = ? AND cedula_cliente = ?");
            $consulta->bind_param("is", $idMascota, $cedulaCliente);
            $consulta->execute();

            if ($consulta->get_result()->num_rows === 0) {
                $errorPanel = "La mascota debe pertenecer al cliente seleccionado.";
            }

            // Una cita atendida mantiene la mascota y el cliente de su servicio.
            $consulta = $conexion->prepare("SELECT s.id_servicio FROM servicio AS s INNER JOIN cita AS c ON c.id_cita = s.id_cita WHERE c.id_cita = ? AND (c.id_mascota <> ? OR c.cedula_cliente <> ?)");
            $consulta->bind_param("iis", $idSeleccionado, $idMascota, $cedulaCliente);
            $consulta->execute();

            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "Esta cita ya tiene un servicio. No se puede cambiar su cliente ni su mascota.";
            }
        }

        if ($errorPanel === "") {
            // Con servicio elegido, la duración sale del catálogo; sin servicio se conserva la actual (30 minutos si es nueva).
            $duracion = $idTipoServicio > 0 ? (int) $tipoPorId[$idTipoServicio]["duracion_minutos"] : (int) $citaSeleccionada["duracion_minutos"];
            $tipoGuardar = $idTipoServicio > 0 ? $idTipoServicio : null;

            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO cita (cedula_cliente, id_mascota, fecha, hora, estatus, motivo, id_tipo_servicio, duracion_minutos, origen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Panel')");
                    $consulta->bind_param("sissssii", $cedulaCliente, $idMascota, $fecha, $hora, $estatus, $motivo, $tipoGuardar, $duracion);
                } else {
                    $consulta = $conexion->prepare("UPDATE cita SET cedula_cliente = ?, id_mascota = ?, fecha = ?, hora = ?, estatus = ?, motivo = ?, id_tipo_servicio = ?, duracion_minutos = ? WHERE id_cita = ?");
                    $consulta->bind_param("sissssiii", $cedulaCliente, $idMascota, $fecha, $hora, $estatus, $motivo, $tipoGuardar, $duracion, $idSeleccionado);
                }
                $consulta->execute();
                terminarPanel("citas.php", "La cita se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = "No se pudo guardar la cita. Revisá el cliente y la mascota.";
            }
        }
    }
}

$listaCitas = [];
$resultado = $conexion->query("SELECT c.*, ts.nombre AS tipo_servicio, m.nombre AS mascota, CONCAT(u.nombre, ' ', u.apellido) AS cliente FROM cita AS c LEFT JOIN tipo_servicio AS ts ON ts.id_tipo_servicio = c.id_tipo_servicio INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente ORDER BY c.fecha DESC, c.hora DESC");

while ($cita = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower(implode(" ", $cita));

    if ($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) {
        $listaCitas[] = $cita;
    }
}

$listaClientes = $conexion->query("SELECT c.cedula_cliente, u.nombre, u.apellido FROM cliente AS c INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente ORDER BY u.apellido, u.nombre")->fetch_all(MYSQLI_ASSOC);
$listaMascotas = $conexion->query("SELECT id_mascota, cedula_cliente, nombre FROM mascota ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaCitas); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">
            Buscar y filtrar
        </h3>
        <form method="get" class="row g-3">
            <div class="col-md-8">
                <label for="campo-busqueda-citas" class="form-label">
                    Buscar cita, cliente o mascota
                </label>
                <input id="campo-busqueda-citas" name="busqueda" type="search" class="form-control" value="<?= escaparPanel($textoBusqueda) ?>" maxlength="100" placeholder="Cita, cliente, mascota o motivo">
            </div>
            <div class="col-md-4 d-flex align-items-end gap-2">
                <button class="btn boton-sienra" type="submit">
                    Buscar
                </button>
                <a class="btn boton-borde-sienra" href="citas.php">
                    Limpiar
                </a>
            </div>
        </form>
    </div>
    <?php require __DIR__ . "/partes/resumen_listado.php"; ?>
    <div class="table-responsive contenedor-tabla-panel" tabindex="0" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <table class="table tabla-usuarios table-hover align-middle mb-0">
            <caption class="visually-hidden">
                <?= escaparPanel($datosSeccionPanel["nombre"]) ?>
            </caption>
            <thead>
                <tr>
                    <th>
                        Cita
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Mascota
                    </th>
                    <th>
                        Fecha y hora
                    </th>
                    <th>
                        Estado
                    </th>
                    <th>
                        Motivo
                    </th>
                    <th>
                        Servicio
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaCitas): ?>
                    <tr>
                        <td colspan="8" class="text-center">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($listaCitas as $cita): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($cita["id_cita"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["cliente"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["mascota"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["fecha"] . " " . substr($cita["hora"], 0, 5)) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["estatus"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["motivo"]) ?>
                        </td>
                        <td>
                            <?= $cita["tipo_servicio"] !== null ? escaparPanel($cita["tipo_servicio"] . " (" . agendaDuracion((int) $cita["duracion_minutos"]) . ")") : "—" ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn boton-borde-sienra btn-sm" href="citas.php?editar=<?= (int) $cita["id_cita"] ?>">
                                Modificar
                            </a>
                            <a class="btn btn-outline-danger btn-sm" href="citas.php?eliminar=<?= (int) $cita["id_cita"] ?>">
                                Eliminar
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($citaSeleccionada): ?>
    <div class="modal show" style="display: block;" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana-cita">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="titulo-ventana-cita">
                        <?= $accionPanel === "eliminar" ? "Eliminar cita" : ($esNuevo ? "Agregar cita" : "Modificar cita") ?>
                    </h2>
                    <a class="btn-close" href="citas.php" aria-label="Cerrar">
                    </a>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
                        <?php if ($errorPanel !== ""): ?>
                        <div class="alert alert-danger">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                    <?php endif; ?>
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="id_cita" value="<?= $idSeleccionado ?>">
                    <input type="hidden" name="accion" value="<?= escaparPanel($accionPanel) ?>">
                    <?php if ($accionPanel === "eliminar"): ?>
                        <p>
                            Se eliminará la cita número <?= $idSeleccionado ?>. Si tiene un servicio asociado, no se permitirá su eliminación.
                        </p>
                        <input type="hidden" name="confirmar" value="si">
                    <?php else: ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="campo-cliente-cita">
                                    Cliente
                                </label>
                                <select class="form-select" name="cedula_cliente" id="campo-cliente-cita" required>
                                    <?php foreach ($listaClientes as $cliente): ?>
                                        <option value="<?= escaparPanel($cliente["cedula_cliente"]) ?>" <?= $citaSeleccionada["cedula_cliente"] === $cliente["cedula_cliente"] ? "selected" : "" ?>>
                                            <?= escaparPanel($cliente["cedula_cliente"] . " - " . $cliente["nombre"] . " " . $cliente["apellido"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-mascota-cita">
                                    Mascota
                                </label>
                                <select class="form-select" name="id_mascota" id="campo-mascota-cita" required>
                                    <?php foreach ($listaMascotas as $mascota): ?>
                                        <option value="<?= (int) $mascota["id_mascota"] ?>" <?= (int) $citaSeleccionada["id_mascota"] === (int) $mascota["id_mascota"] ? "selected" : "" ?>>
                                            <?= escaparPanel($mascota["nombre"] . " - cliente " . $mascota["cedula_cliente"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="campo-fecha-cita">
                                    Fecha
                                </label>
                                <!-- Una cita nueva se agenda desde hoy; PHP también verifica la hora. -->
                                <input id="campo-fecha-cita" type="date" name="fecha" class="form-control" <?= $esNuevo ? 'min="' . date('Y-m-d') . '"' : '' ?> value="<?= escaparPanel($citaSeleccionada["fecha"]) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="campo-hora-cita">
                                    Hora
                                </label>
                                <input id="campo-hora-cita" type="time" name="hora" class="form-control" value="<?= escaparPanel(substr($citaSeleccionada["hora"], 0, 5)) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="campo-estado-cita">
                                    Estado
                                </label>
                                <input id="campo-estado-cita" name="estatus" class="form-control" maxlength="25" value="<?= escaparPanel($citaSeleccionada["estatus"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-servicio-cita">
                                    Servicio (define la duración)
                                </label>
                                <select id="campo-servicio-cita" name="id_tipo_servicio" class="form-select">
                                    <option value="">Sin especificar (<?= agendaDuracion((int) $citaSeleccionada["duracion_minutos"]) ?>)</option>
                                    <?php foreach ($tiposServicio as $tipo): ?>
                                        <option value="<?= (int) $tipo["id_tipo_servicio"] ?>" <?= (int) $citaSeleccionada["id_tipo_servicio"] === (int) $tipo["id_tipo_servicio"] ? "selected" : "" ?>>
                                            <?= escaparPanel($tipo["nombre"] . " (" . agendaDuracion((int) $tipo["duracion_minutos"]) . ")") ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="campo-motivo-cita">
                                    Motivo
                                </label>
                                <textarea id="campo-motivo-cita" name="motivo" class="form-control" maxlength="200" required><?= escaparPanel($citaSeleccionada["motivo"]) ?></textarea>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <a class="btn boton-borde-sienra" href="citas.php">
                        Cancelar
                    </a>
                    <button class="btn <?= $accionPanel === "eliminar" ? "btn-danger" : "boton-sienra" ?>" type="submit">
                        <?= $accionPanel === "eliminar" ? "Eliminar cita" : "Guardar cambios" ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
