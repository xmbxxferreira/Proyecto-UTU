<?php

$tituloPanel = "Listado de proveedores";
$seccionPanel = "proveedores";
$descripcionPanel = "Consultá los proveedores y modificá sus datos de contacto.";
require_once __DIR__ . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idEditar = (int) ($_POST["id_proveedor"] ?? $_GET["editar"] ?? 0);
$idEliminar = (int) ($_GET["eliminar"] ?? 0);
$proveedorEditar = null;
$proveedorEliminar = null;
$textoTelefonos = "";
$esNuevo = isset($_GET["nuevo"]) || ($_POST["accion"] ?? "") === "agregar";
if ($esNuevo) {
    $proveedorEditar = ["id_proveedor" => 0, "nombre" => "", "correo" => ""];
}

if ($idEditar > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT id_proveedor, nombre, correo FROM proveedor WHERE id_proveedor = ?");
    $consulta->bind_param("i", $idEditar);
    $consulta->execute();
    $proveedorEditar = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    $consulta = $conexion->prepare("SELECT telefono FROM proveedor_telefono WHERE id_proveedor = ? ORDER BY telefono");
    $consulta->bind_param("i", $idEditar);
    $consulta->execute();
    $resultadoTelefonos = $consulta->get_result();
    $telefonosProveedor = [];
    while ($telefono = $resultadoTelefonos->fetch_assoc()) {
        $telefonosProveedor[] = $telefono["telefono"];
    }
    $consulta->close();
    $textoTelefonos = implode("\n", $telefonosProveedor);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "eliminar" && $proveedorEditar) {
        // Si el proveedor tiene lotes, la clave foránea impide eliminarlo.
        $conexion->begin_transaction();
        try {
            $consulta = $conexion->prepare("DELETE FROM proveedor_telefono WHERE id_proveedor = ?");
            $consulta->bind_param("i", $idEditar);
            $consulta->execute();
            $consulta->close();
            $consulta = $conexion->prepare("DELETE FROM proveedor WHERE id_proveedor = ?");
            $consulta->bind_param("i", $idEditar);
            $consulta->execute();
            $consulta->close();
            $conexion->commit();
            terminarPanel("proveedores.php", "El proveedor y sus teléfonos fueron eliminados.");
        } catch (mysqli_sql_exception $error) {
            $conexion->rollback();
            $errorPanel = "No se pudo eliminar el proveedor. Puede tener lotes de productos relacionados.";
        }
        $idEliminar = $idEditar;
        $proveedorEliminar = $proveedorEditar;
        $proveedorEditar = null;
    } elseif (in_array($accion, ["agregar", "modificar"], true) && $proveedorEditar) {
        $nombreProveedor = trim($_POST["nombre"] ?? "");
        $correoProveedor = trim($_POST["correo"] ?? "");
        $textoTelefonos = trim($_POST["telefonos"] ?? "");
        $proveedorEditar["nombre"] = $nombreProveedor;
        $proveedorEditar["correo"] = $correoProveedor;
        $listaTelefonos = [];

        if ($nombreProveedor === "" || mb_strlen($nombreProveedor) > 100) {
            $errorPanel = "El nombre es obligatorio y admite hasta 100 caracteres.";
        } elseif (!filter_var($correoProveedor, FILTER_VALIDATE_EMAIL) || strlen($correoProveedor) > 150) {
            $errorPanel = "Ingresá un correo válido de hasta 150 caracteres.";
        } elseif (strlen($textoTelefonos) > 5000) {
            $errorPanel = "La lista de teléfonos es demasiado larga.";
        }

        // Cada renglón representa un teléfono independiente.
        foreach (preg_split('/\r\n|\r|\n/', $textoTelefonos) as $telefono) {
            $telefono = trim($telefono);
            if ($telefono === "") {
                continue;
            }
            if (!preg_match('/^[0-9+ ()-]{8,20}$/', $telefono)) {
                $errorPanel = "Cada teléfono debe tener entre 8 y 20 caracteres y usar números, espacios, +, - o paréntesis.";
            } elseif (in_array($telefono, $listaTelefonos, true)) {
                $errorPanel = "No repitas el mismo teléfono en la lista.";
            }
            $listaTelefonos[] = $telefono;
        }

        if (!$errorPanel) {
            // Guarda el contacto y sus teléfonos juntos, o no guarda ninguno.
            $conexion->begin_transaction();
            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO proveedor (nombre, correo) VALUES (?, ?)");
                    $consulta->bind_param("ss", $nombreProveedor, $correoProveedor);
                } else {
                    $consulta = $conexion->prepare("UPDATE proveedor SET nombre = ?, correo = ? WHERE id_proveedor = ?");
                    $consulta->bind_param("ssi", $nombreProveedor, $correoProveedor, $idEditar);
                }
                $consulta->execute();
                if ($esNuevo) {
                    $idEditar = $conexion->insert_id;
                }
                $consulta->close();
                $consulta = $conexion->prepare("DELETE FROM proveedor_telefono WHERE id_proveedor = ?");
                $consulta->bind_param("i", $idEditar);
                $consulta->execute();
                $consulta->close();

                foreach ($listaTelefonos as $telefono) {
                    $consulta = $conexion->prepare("INSERT INTO proveedor_telefono (id_proveedor, telefono) VALUES (?, ?)");
                    $consulta->bind_param("is", $idEditar, $telefono);
                    $consulta->execute();
                    $consulta->close();
                }
                $conexion->commit();
                terminarPanel("proveedores.php", "El proveedor se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se pudo modificar el proveedor. Revisá que el correo no esté repetido.";
            }
        }
    } else {
        $errorPanel = "El proveedor seleccionado no existe.";
    }
}

if ($idEliminar > 0 && !$proveedorEliminar) {
    $consulta = $conexion->prepare("SELECT id_proveedor, nombre, correo FROM proveedor WHERE id_proveedor = ?");
    $consulta->bind_param("i", $idEliminar);
    $consulta->execute();
    $proveedorEliminar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

$resultado = $conexion->query("SELECT
    p.id_proveedor,
    p.nombre,
    p.correo,
    (SELECT GROUP_CONCAT(t.telefono SEPARATOR ', ') FROM proveedor_telefono AS t WHERE t.id_proveedor = p.id_proveedor) AS telefonos
FROM proveedor AS p
ORDER BY p.nombre");
$listaProveedores = [];

while ($proveedor = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower($proveedor["id_proveedor"] . " " . $proveedor["nombre"] . " " . $proveedor["correo"] . " " . $proveedor["telefonos"]);
    if ($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) {
        $listaProveedores[] = $proveedor;
    }
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaProveedores); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form class="row g-3 align-items-end" action="proveedores.php" method="get">
            <div class="col-12 col-md-8">
                <label class="form-label" for="campo-busqueda-proveedores">
                    Buscar proveedor
                </label>
                <input id="campo-busqueda-proveedores" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Nombre, correo, teléfono o identificador">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="proveedores.php">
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
                        Proveedor
                    </th>
                    <th>
                        Correo
                    </th>
                    <th>
                        Teléfonos
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaProveedores): ?>
                    <tr>
<td colspan="5">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($listaProveedores as $proveedor): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($proveedor["id_proveedor"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($proveedor["nombre"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($proveedor["correo"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($proveedor["telefonos"] ?? "Sin teléfonos") ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm boton-borde-sienra" href="proveedores.php?editar=<?= (int) $proveedor["id_proveedor"] ?>">
                                Modificar
                            </a>
                            <a class="btn btn-sm btn-outline-danger" href="proveedores.php?eliminar=<?= (int) $proveedor["id_proveedor"] ?>">
                                Eliminar
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($proveedorEditar): ?>
    <div class="modal show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-editar-proveedor">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="proveedores.php" method="post">
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : 'modificar' ?>">
                    <input type="hidden" name="id_proveedor" value="<?= (int) $proveedorEditar["id_proveedor"] ?>">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-editar-proveedor">
                            <?= $esNuevo ? 'Agregar proveedor' : 'Modificar proveedor' ?>
                        </h2>
                        <a class="btn-close" href="proveedores.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <label class="form-label" for="campo-nombre-proveedor">
                            Nombre
                        </label>
                        <input id="campo-nombre-proveedor" class="form-control mb-3" name="nombre" maxlength="100" value="<?= escaparPanel($proveedorEditar["nombre"]) ?>" required>
                        <label class="form-label" for="campo-correo-proveedor">
                            Correo
                        </label>
                        <input id="campo-correo-proveedor" class="form-control mb-3" type="email" name="correo" maxlength="150" value="<?= escaparPanel($proveedorEditar["correo"]) ?>" required>
                        <label class="form-label" for="campo-telefonos-proveedor">
                            Teléfonos
                        </label>
                        <textarea id="campo-telefonos-proveedor" class="form-control" name="telefonos" rows="4" maxlength="5000" aria-describedby="ayuda-telefonos-proveedor"><?= escaparPanel($textoTelefonos) ?></textarea>
                        <div id="ayuda-telefonos-proveedor" class="form-text">
                            Escribí un teléfono por renglón. Si quitás uno de la lista, se eliminará al guardar.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="proveedores.php">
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
<?php if ($proveedorEliminar): ?>
    <div class="modal show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-proveedor">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="proveedores.php" method="post">
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_proveedor" value="<?= (int) $proveedorEliminar["id_proveedor"] ?>">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-eliminar-proveedor">
                            Eliminar proveedor
                        </h2>
                        <a class="btn-close" href="proveedores.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <p>
                            ¿Querés eliminar a
                            <strong>
                                <?= escaparPanel($proveedorEliminar["nombre"]) ?>
                            </strong>
                            y sus teléfonos?
                        </p>
                        <p class="mb-0">
                            No se eliminará si tiene lotes de productos relacionados.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="proveedores.php">
                            Cancelar
                        </a>
                        <button class="btn btn-danger" type="submit">
                            Eliminar proveedor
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
