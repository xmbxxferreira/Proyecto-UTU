<?php

$tituloPanel = "Lotes de vacunas";
$seccionPanel = "lotes_vacunas";
$descripcionPanel = "Registrá los lotes y el vencimiento de cada vacuna.";
require_once __DIR__ . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idSeleccionado = (int) ($_POST["id_lote_vacuna"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
$datos = [
    "id_vacuna" => "",
    "numero_lote" => "",
    "fecha_vencimiento" => ""
];
$hayRegistro = false;

// Los selectores muestran solamente registros existentes.
$listaVacunas = $conexion->query("SELECT id_vacuna, nombre_vacuna FROM vacuna ORDER BY nombre_vacuna")->fetch_all(MYSQLI_ASSOC);

// Busca el registro por su clave antes de permitir cambios.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT * FROM lote_vacuna WHERE id_lote_vacuna = ?");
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
        if (eliminarRegistroPanel("lote_vacuna", "id_lote_vacuna", $idSeleccionado)) {
            terminarPanel("lotes_vacunas.php", "El registro se eliminó correctamente.");
        }
    } elseif (in_array($accion, ["agregar", "modificar"], true) && ($esNuevo || $hayRegistro)) {
        foreach (["id_vacuna", "numero_lote", "fecha_vencimiento"] as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }

        if (!in_array($datos["id_vacuna"], array_map("strval", array_column($listaVacunas, "id_vacuna")), true)) {
            $errorPanel = "Seleccioná un valor registrado en vacuna.";
        }
        if ($datos["numero_lote"] === "" || mb_strlen($datos["numero_lote"]) > 50) {
            $errorPanel = "Número de lote: completá un valor de hasta 50 caracteres.";
        }
        if (!fechaValidaPanel($datos["fecha_vencimiento"])) {
            $errorPanel = "Fecha de vencimiento: ingresá un valor válido.";
        }
        if (!$esNuevo && $errorPanel === "") {
            $consulta = $conexion->prepare("SELECT v.id_vacunacion FROM vacunacion AS v INNER JOIN lote_vacuna AS l ON l.id_lote_vacuna = v.id_lote_vacuna WHERE l.id_lote_vacuna = ? AND (l.id_vacuna <> ? OR v.fecha_administracion > ?)");
            $consulta->bind_param("iss", $idSeleccionado, $datos["id_vacuna"], $datos["fecha_vencimiento"]);
            $consulta->execute();
            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "Un lote utilizado no puede cambiar de vacuna ni vencer antes de sus aplicaciones.";
            }
            $consulta->close();
        }

        if ($errorPanel === "") {

            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO lote_vacuna
                        (id_vacuna, numero_lote, fecha_vencimiento)
                    VALUES (?, ?, ?)");
                    $consulta->bind_param("sss", $datos["id_vacuna"], $datos["numero_lote"], $datos["fecha_vencimiento"]);
                } else {
                    $consulta = $conexion->prepare("UPDATE lote_vacuna SET
                        id_vacuna = ?,
                        numero_lote = ?,
                        fecha_vencimiento = ?
                    WHERE id_lote_vacuna = ?");
                    $consulta->bind_param("sssi", $datos["id_vacuna"], $datos["numero_lote"], $datos["fecha_vencimiento"], $idSeleccionado);
                }
                $consulta->execute();
                $consulta->close();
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
$resultado = $conexion->query("SELECT l.*, v.nombre_vacuna FROM lote_vacuna AS l INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna ORDER BY l.id_lote_vacuna DESC");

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
    <?php if (!$listaVacunas): ?>
        <div class="aviso-listado-panel">
            Para registrar un lote, primero agregá una vacuna al <a href="vacunas.php">catálogo de vacunas</a>.
        </div>
    <?php endif; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form id="formulario-busqueda-lotes-vacunas" method="get" action="lotes_vacunas.php" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="campo-busqueda">
                    Buscar lote
                </label>
                <input id="campo-busqueda" name="busqueda" type="search" class="form-control" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Vacuna, número de lote o vencimiento">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="lotes_vacunas.php">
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
                        Vacuna
                    </th>
                    <th>
                        Lote
                    </th>
                    <th>
                        Vencimiento
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaRegistros): ?>
                    <tr>
<td colspan="5">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($listaRegistros as $registro): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($registro["id_lote_vacuna"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["nombre_vacuna"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["numero_lote"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <?= escaparPanel($registro["fecha_vencimiento"] ?? "Sin especificar") ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="lotes_vacunas.php?editar=<?= (int) $registro["id_lote_vacuna"] ?>">
                                    Modificar
                                </a>
                                <a class="btn btn-sm btn-outline-danger" href="lotes_vacunas.php?eliminar=<?= (int) $registro["id_lote_vacuna"] ?>">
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
                <form id="formulario-registro" method="post" action="lotes_vacunas.php">
                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-ventana">
                            <?= $accion === "eliminar" ? "Eliminar" : ($esNuevo ? "Agregar" : "Modificar") ?>
                            lote de vacuna
                        </h2>
                        <a class="btn-close" href="lotes_vacunas.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel !== ""): ?>
                            <div class="alert alert-danger">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                        <input type="hidden" name="id_lote_vacuna" value="<?= $idSeleccionado ?>">
                        <input type="hidden" name="accion" value="<?= $esNuevo ? "agregar" : escaparPanel($accion) ?>">
                        <?php if ($accion === "eliminar"): ?>
                            <p>
                                ¿Querés eliminar este registro? La acción no se puede deshacer. Si tiene otros registros relacionados, se bloqueará la eliminación.
                            </p>
                        <?php else: ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-id-vacuna">
                                        Vacuna
                                    </label>
                                    <select id="campo-id-vacuna" name="id_vacuna" class="form-select" required>
                                        <option value="">
                                            Seleccioná una opción
                                        </option>
                                        <?php foreach ($listaVacunas as $opcion): ?>
                                            <option value="<?= escaparPanel($opcion["id_vacuna"]) ?>" <?= (string) $datos["id_vacuna"] === (string) $opcion["id_vacuna"] ? "selected" : "" ?>>
                                                <?= escaparPanel($opcion["nombre_vacuna"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-numero-lote">
                                        Número de lote
                                    </label>
                                    <input id="campo-numero-lote" name="numero_lote" class="form-control" type="text" maxlength="50" value="<?= escaparPanel($datos["numero_lote"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-fecha-vencimiento">
                                        Fecha de vencimiento
                                    </label>
                                    <input id="campo-fecha-vencimiento" name="fecha_vencimiento" class="form-control" type="date"  value="<?= escaparPanel($datos["fecha_vencimiento"]) ?>" required>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="lotes_vacunas.php">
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
