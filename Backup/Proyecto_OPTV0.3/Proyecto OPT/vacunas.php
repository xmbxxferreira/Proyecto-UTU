<?php

$tituloPanel = "Listado de vacunas";
$seccionPanel = "vacunas";
$descripcionPanel = "Consultá, modificá o eliminá las vacunas del catálogo.";
require_once __DIR__ . "/config/panel.php";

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
    $consulta = $conexion->prepare("SELECT id_vacuna, nombre_vacuna FROM vacuna WHERE id_vacuna = ?");
    $consulta->bind_param("i", $idEditar);
    $consulta->execute();
    $vacunaEditar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

// Las modificaciones y eliminaciones se reciben solamente por POST.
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
        $nombreVacuna = trim($_POST["nombre_vacuna"] ?? "");
        $vacunaEditar["nombre_vacuna"] = $nombreVacuna;

        if ($nombreVacuna === "" || mb_strlen($nombreVacuna) > 100) {
            $errorPanel = "El nombre es obligatorio y admite hasta 100 caracteres.";
        } else {
            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO vacuna (nombre_vacuna) VALUES (?)");
                    $consulta->bind_param("s", $nombreVacuna);
                } else {
                    $consulta = $conexion->prepare("UPDATE vacuna SET nombre_vacuna = ? WHERE id_vacuna = ?");
                    $consulta->bind_param("si", $nombreVacuna, $idEditar);
                }
                $consulta->execute();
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
    $consulta = $conexion->prepare("SELECT id_vacuna, nombre_vacuna FROM vacuna WHERE id_vacuna = ?");
    $consulta->bind_param("i", $idEliminar);
    $consulta->execute();
    $vacunaEliminar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

$resultado = $conexion->query("SELECT id_vacuna, nombre_vacuna FROM vacuna ORDER BY nombre_vacuna");
$listaVacunas = [];

while ($vacuna = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower($vacuna["id_vacuna"] . " " . $vacuna["nombre_vacuna"]);
    if ($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) {
        $listaVacunas[] = $vacuna;
    }
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaVacunas); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form class="row g-3 align-items-end" action="vacunas.php" method="get">
            <div class="col-12 col-md-8">
                <label class="form-label" for="campo-busqueda-vacunas">
                    Buscar vacuna
                </label>
                <input id="campo-busqueda-vacunas" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Identificador o nombre">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="vacunas.php">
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
                        Nombre de la vacuna
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaVacunas): ?>
                    <tr>
<td colspan="3">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($listaVacunas as $vacuna): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($vacuna["id_vacuna"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($vacuna["nombre_vacuna"]) ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm boton-borde-sienra" href="vacunas.php?editar=<?= (int) $vacuna["id_vacuna"] ?>">
                                Modificar
                            </a>
                            <a class="btn btn-sm btn-outline-danger" href="vacunas.php?eliminar=<?= (int) $vacuna["id_vacuna"] ?>">
                                Eliminar
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($vacunaEditar): ?>
    <!-- La ventana se abre desde PHP y utiliza los estilos de Bootstrap. -->
    <div class="modal show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-editar-vacuna">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="vacunas.php" method="post">
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : 'modificar' ?>">
                    <input type="hidden" name="id_vacuna" value="<?= (int) $vacunaEditar["id_vacuna"] ?>">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-editar-vacuna">
                            <?= $esNuevo ? 'Agregar vacuna' : 'Modificar vacuna' ?>
                        </h2>
                        <a class="btn-close" href="vacunas.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <label class="form-label" for="campo-nombre-vacuna">
                            Nombre de la vacuna
                        </label>
                        <input id="campo-nombre-vacuna" class="form-control" name="nombre_vacuna" maxlength="100" value="<?= escaparPanel($vacunaEditar["nombre_vacuna"]) ?>" required>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="vacunas.php">
                            Cancelar
                        </a>
                        <button class="btn boton-sienra" type="submit">
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal-backdrop show">
    </div>
    <?php endif; ?>
<?php if ($vacunaEliminar): ?>
    <div class="modal show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-vacuna">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="vacunas.php" method="post">
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_vacuna" value="<?= (int) $vacunaEliminar["id_vacuna"] ?>">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-eliminar-vacuna">
                            Eliminar vacuna
                        </h2>
                        <a class="btn-close" href="vacunas.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <p>
                            ¿Querés eliminar la vacuna
                            <strong>
                                <?= escaparPanel($vacunaEliminar["nombre_vacuna"]) ?>
                            </strong>
                            ?
                        </p>
                        <p class="mb-0">
                            Si tiene lotes relacionados, no se podrá eliminar.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="vacunas.php">
                            Cancelar
                        </a>
                        <button class="btn btn-danger" type="submit">
                            Eliminar vacuna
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
