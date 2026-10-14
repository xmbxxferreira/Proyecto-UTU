<?php

$tituloPanel = "Listado de vacunaciones";
$seccionPanel = "vacunaciones";
$descripcionPanel = "Registrá cada aplicación de una vacuna y el veterinario responsable.";
require_once __DIR__ . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idSeleccionado = (int) ($_POST["id_vacunacion"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
$datos = [
    "id_mascota" => "",
    "id_lote_vacuna" => "",
    "cedula_empleado" => "",
    "sitio_corporal" => "",
    "fecha_administracion" => "",
    "hora_administracion" => ""
];
$hayRegistro = false;

// Los selectores muestran solamente registros existentes.
$listaMascotas = $conexion->query("SELECT id_mascota, CONCAT(nombre, ' · ', id_mascota) AS etiqueta FROM mascota ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$listaLotes = $conexion->query("SELECT l.id_lote_vacuna, CONCAT(v.nombre_vacuna, ' · lote ', l.numero_lote, ' · vence ', l.fecha_vencimiento) AS etiqueta FROM lote_vacuna AS l INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna ORDER BY v.nombre_vacuna, l.numero_lote")->fetch_all(MYSQLI_ASSOC);
$listaEmpleados = $conexion->query("SELECT e.cedula_empleado, CONCAT(u.nombre, ' ', u.apellido) AS etiqueta FROM empleado AS e INNER JOIN usuario AS u ON u.cedula = e.cedula_empleado WHERE e.permiso IN ('administrador', 'veterinario') ORDER BY u.nombre")->fetch_all(MYSQLI_ASSOC);

// Busca el registro por su clave antes de permitir cambios.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT * FROM vacunacion WHERE id_vacunacion = ?");
    $consulta->bind_param("i", $idSeleccionado);
    $consulta->execute();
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
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    if ($accion === "eliminar" && $hayRegistro) {
        if (eliminarRegistroPanel("vacunacion", "id_vacunacion", $idSeleccionado)) {
            terminarPanel("vacunaciones.php", "El registro se eliminó correctamente.");
        }
    } elseif (in_array($accion, ["agregar", "modificar"], true) && ($esNuevo || $hayRegistro)) {
        foreach (["id_mascota", "id_lote_vacuna", "cedula_empleado", "sitio_corporal", "fecha_administracion", "hora_administracion"] as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }

        if (!in_array($datos["id_mascota"], array_map("strval", array_column($listaMascotas, "id_mascota")), true)) {
            $errorPanel = "Seleccioná un valor registrado en mascota.";
        }
        if (!in_array($datos["id_lote_vacuna"], array_map("strval", array_column($listaLotes, "id_lote_vacuna")), true)) {
            $errorPanel = "Seleccioná un valor registrado en lote de vacuna.";
        }
        if (!in_array($datos["cedula_empleado"], array_map("strval", array_column($listaEmpleados, "cedula_empleado")), true)) {
            $errorPanel = "Seleccioná un valor registrado en veterinario responsable.";
        }
        if ($datos["sitio_corporal"] === "" || mb_strlen($datos["sitio_corporal"]) > 80) {
            $errorPanel = "Sitio corporal: completá un valor de hasta 80 caracteres.";
        }
        if (!fechaValidaPanel($datos["fecha_administracion"])) {
            $errorPanel = "Fecha de administración: ingresá un valor válido.";
        }
        if (!fechaValidaPanel($datos["hora_administracion"], "H:i")) {
            $errorPanel = "Hora de administración: ingresá un valor válido.";
        }
        if ($errorPanel === "") {
            $consulta = $conexion->prepare("SELECT l.fecha_vencimiento, m.fecha_nacimiento FROM lote_vacuna AS l CROSS JOIN mascota AS m WHERE l.id_lote_vacuna = ? AND m.id_mascota = ?");
            $consulta->bind_param("ss", $datos["id_lote_vacuna"], $datos["id_mascota"]);
            $consulta->execute();
            $fechas = $consulta->get_result()->fetch_assoc();
            $consulta->close();
            if (!$fechas || $datos["fecha_administracion"] > $fechas["fecha_vencimiento"] || $datos["fecha_administracion"] < $fechas["fecha_nacimiento"] || $datos["fecha_administracion"] > date("Y-m-d")) {
                $errorPanel = "La fecha debe estar entre el nacimiento y el vencimiento del lote, y no puede ser futura.";
            }
        }

        if ($errorPanel === "") {

            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO vacunacion
                        (id_mascota, id_lote_vacuna, cedula_empleado, sitio_corporal, fecha_administracion, hora_administracion)
                    VALUES (?, ?, ?, ?, ?, ?)");
                    $consulta->bind_param("ssssss", $datos["id_mascota"], $datos["id_lote_vacuna"], $datos["cedula_empleado"], $datos["sitio_corporal"], $datos["fecha_administracion"], $datos["hora_administracion"]);
                } else {
                    $consulta = $conexion->prepare("UPDATE vacunacion SET
                        id_mascota = ?,
                        id_lote_vacuna = ?,
                        cedula_empleado = ?,
                        sitio_corporal = ?,
                        fecha_administracion = ?,
                        hora_administracion = ?
                    WHERE id_vacunacion = ?");
                    $consulta->bind_param("ssssssi", $datos["id_mascota"], $datos["id_lote_vacuna"], $datos["cedula_empleado"], $datos["sitio_corporal"], $datos["fecha_administracion"], $datos["hora_administracion"], $idSeleccionado);
                }
                $consulta->execute();
                $consulta->close();
                terminarPanel("vacunaciones.php", "El registro se guardó correctamente.");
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
$resultado = $conexion->query("SELECT a.*, m.nombre AS mascota, v.nombre_vacuna, l.numero_lote, CONCAT(u.nombre, ' ', u.apellido) AS veterinario FROM vacunacion AS a INNER JOIN mascota AS m ON m.id_mascota = a.id_mascota INNER JOIN lote_vacuna AS l ON l.id_lote_vacuna = a.id_lote_vacuna INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna INNER JOIN usuario AS u ON u.cedula = a.cedula_empleado ORDER BY a.fecha_administracion DESC, a.id_vacunacion DESC");

while ($fila = $resultado->fetch_assoc()) {
    $datosBusqueda = mb_strtolower(implode(" ", array_map("strval", $fila)));
    if ($textoBusqueda === "" || strpos($datosBusqueda, mb_strtolower($textoBusqueda)) !== false) {
        $listaRegistros[] = $fila;
    }
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaRegistros); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <?php if (!$listaMascotas || !$listaLotes): ?>
        <div class="aviso-listado-panel">
            Para registrar una aplicación necesitás una <a href="mascotas.php">mascota</a> y un <a href="lotes_vacunas.php">lote de vacuna</a> registrados.
        </div>
    <?php endif; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form id="formulario-busqueda-vacunaciones" method="get" action="vacunaciones.php" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="campo-busqueda">
                    Buscar vacunación
                </label>
                <input id="campo-busqueda" name="busqueda" type="search" class="form-control" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Mascota, vacuna, lote o veterinario">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="vacunaciones.php">
                    Limpiar
                </a>
            </div>
        </form>
    </div>
    <?php require __DIR__ . "/partes/resumen_listado.php"; ?>
    <div class="table-responsive contenedor-tabla-panel" tabindex="0" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <table class="table tabla-usuarios table-hover align-middle mb-0">
            <caption class="visually-hidden"><?= escaparPanel($datosSeccionPanel["nombre"]) ?></caption>
            <thead>
                <tr>
                    <th>
                        Identificador
                    </th>
                    <th>
                        Mascota
                    </th>
                    <th>
                        Vacuna
                    </th>
                    <th>
                        Lote
                    </th>
                    <th>
                        Veterinario
                    </th>
                    <th>
                        Fecha
                    </th>
                    <th>
                        Hora
                    </th>
                    <th>
                        Sitio corporal
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaRegistros): ?>
                    <tr>
<td colspan="9">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($listaRegistros as $registro): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($registro["id_vacunacion"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["mascota"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["nombre_vacuna"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["numero_lote"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["veterinario"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["fecha_administracion"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["hora_administracion"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["sitio_corporal"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="vacunaciones.php?editar=<?= (int) $registro["id_vacunacion"] ?>">
                                    Modificar
                                </a>
                                <a class="btn btn-sm btn-outline-danger" href="vacunaciones.php?eliminar=<?= (int) $registro["id_vacunacion"] ?>">
                                    Eliminar
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($esNuevo || $hayRegistro): ?>
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="formulario-registro" method="post" action="vacunaciones.php">
                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-ventana">
                            <?= $accion === "eliminar" ? "Eliminar" : ($esNuevo ? "Agregar" : "Modificar") ?>
                            vacunación
                        </h2>
                        <a class="btn-close" href="vacunaciones.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel !== ""): ?>
                            <div class="alert alert-danger">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                        <input type="hidden" name="id_vacunacion" value="<?= $idSeleccionado ?>">
                        <input type="hidden" name="accion" value="<?= $esNuevo ? "agregar" : escaparPanel($accion) ?>">
                        <?php if ($accion === "eliminar"): ?>
                            <p>
                                ¿Querés eliminar este registro? La acción no se puede deshacer. Si tiene otros registros relacionados, se bloqueará la eliminación.
                            </p>
                        <?php else: ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-id-mascota">
                                        Mascota
                                    </label>
                                    <select id="campo-id-mascota" name="id_mascota" class="form-select" required>
                                        <option value="">
                                            Seleccioná una opción
                                        </option>
                                        <?php foreach ($listaMascotas as $opcion): ?>
                                            <option value="<?= escaparPanel($opcion["id_mascota"]) ?>" <?= (string) $datos["id_mascota"] === (string) $opcion["id_mascota"] ? "selected" : "" ?>>
                                                <?= escaparPanel($opcion["etiqueta"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-id-lote-vacuna">
                                        Lote de vacuna
                                    </label>
                                    <select id="campo-id-lote-vacuna" name="id_lote_vacuna" class="form-select" required>
                                        <option value="">
                                            Seleccioná una opción
                                        </option>
                                        <?php foreach ($listaLotes as $opcion): ?>
                                            <option value="<?= escaparPanel($opcion["id_lote_vacuna"]) ?>" <?= (string) $datos["id_lote_vacuna"] === (string) $opcion["id_lote_vacuna"] ? "selected" : "" ?>>
                                                <?= escaparPanel($opcion["etiqueta"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-cedula-empleado">
                                        Veterinario responsable
                                    </label>
                                    <select id="campo-cedula-empleado" name="cedula_empleado" class="form-select" required>
                                        <option value="">
                                            Seleccioná una opción
                                        </option>
                                        <?php foreach ($listaEmpleados as $opcion): ?>
                                            <option value="<?= escaparPanel($opcion["cedula_empleado"]) ?>" <?= (string) $datos["cedula_empleado"] === (string) $opcion["cedula_empleado"] ? "selected" : "" ?>>
                                                <?= escaparPanel($opcion["etiqueta"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-sitio-corporal">
                                        Sitio corporal
                                    </label>
                                    <input id="campo-sitio-corporal" name="sitio_corporal" class="form-control" type="text" maxlength="80" value="<?= escaparPanel($datos["sitio_corporal"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-fecha-administracion">
                                        Fecha de administración
                                    </label>
                                    <input id="campo-fecha-administracion" name="fecha_administracion" class="form-control" type="date"  value="<?= escaparPanel($datos["fecha_administracion"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-hora-administracion">
                                        Hora de administración
                                    </label>
                                    <input id="campo-hora-administracion" name="hora_administracion" class="form-control" type="time"  value="<?= escaparPanel(substr((string) $datos["hora_administracion"], 0, 5)) ?>" required>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="vacunaciones.php">
                            Cancelar
                        </a>
                        <button class="btn <?= $accion === "eliminar" ? "btn-danger" : "boton-sienra" ?>" type="submit">
                            <?= $accion === "eliminar" ? "Eliminar registro" : "Guardar" ?>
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
