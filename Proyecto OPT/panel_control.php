<?php

$tituloPanel = "Listado de usuarios";
$seccionPanel = "usuarios";
$descripcionPanel = "Consultá las cuentas registradas, modificá sus datos y administrá sus permisos.";
require_once __DIR__ . "/config/panel.php";

// La baja requiere confirmación y no elimina registros clínicos ni facturas.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    $cedulaEliminar = trim($_POST["cedula"] ?? "");

    if (($_POST["accion"] ?? "") !== "eliminar" || !preg_match("/^\d{7,8}$/", $cedulaEliminar)) {
        $errorPanel = "El usuario seleccionado no es válido.";
    } elseif ($cedulaEliminar === $cedulaSesion) {
        $errorPanel = "No podés eliminar tu propia cuenta mientras estás usándola.";
    } else {
        $sentenciaExiste = $conexion->prepare("SELECT cedula FROM usuario WHERE cedula = ?");
        $sentenciaExiste->bind_param("s", $cedulaEliminar);
        $sentenciaExiste->execute();
        $hayUsuario = $sentenciaExiste->get_result()->num_rows === 1;
        $sentenciaExiste->close();

        if (!$hayUsuario) {
            $errorPanel = "El usuario ya no existe.";
        } else {
            // Si falla una baja relacionada, se deshacen todas las bajas de la cuenta.
            $conexion->begin_transaction();

            try {
                foreach (["cliente" => "cedula_cliente", "empleado" => "cedula_empleado", "usuario_telefono" => "cedula_usuario", "login" => "cedula_usuario"] as $tabla => $campo) {
                    $sentenciaEliminar = $conexion->prepare("DELETE FROM " . $tabla . " WHERE " . $campo . " = ?");
                    $sentenciaEliminar->bind_param("s", $cedulaEliminar);
                    $sentenciaEliminar->execute();
                    $sentenciaEliminar->close();
                }

                $sentenciaEliminar = $conexion->prepare("DELETE FROM usuario WHERE cedula = ?");
                $sentenciaEliminar->bind_param("s", $cedulaEliminar);
                $sentenciaEliminar->execute();
                $hayEliminacion = $sentenciaEliminar->affected_rows === 1;
                $sentenciaEliminar->close();

                if ($hayEliminacion) {
                    $conexion->commit();
                    terminarPanel("panel_control.php", "El usuario se eliminó correctamente.");
                }

                $conexion->rollback();
                $errorPanel = "El usuario ya no existe.";
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se puede eliminar este usuario: tiene mascotas, citas, servicios, vacunaciones o facturas relacionados.";
            }
        }
    }
}

// Recibe los valores de los filtros.
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$rolSeleccionado = trim($_GET["rol"] ?? "");
$rolesPermitidos = ["", "cliente", "recepcionista", "veterinario", "administrador"];

if (!in_array($rolSeleccionado, $rolesPermitidos)) {
    $rolSeleccionado = "";
}

// Obtiene todos los usuarios registrados.
$consultaUsuarios = "SELECT
    u.cedula,
    u.nombre,
    u.apellido,
    u.correo,
    l.nombre_usuario,
    e.permiso
FROM usuario AS u
INNER JOIN login AS l
    ON l.cedula_usuario = u.cedula
LEFT JOIN empleado AS e
    ON e.cedula_empleado = u.cedula
ORDER BY u.apellido, u.nombre";

$resultadoUsuarios = $conexion->query($consultaUsuarios);
$listaUsuarios = [];

while ($filaUsuario = $resultadoUsuarios->fetch_assoc()) {
    $rolUsuario = $filaUsuario["permiso"];

    if ($rolUsuario === null || $rolUsuario === "") {
        $rolUsuario = "cliente";
    }

    $listaUsuarios[] = [
        "cedula" => $filaUsuario["cedula"],
        "nombre_completo" => $filaUsuario["nombre"] . " " . $filaUsuario["apellido"],
        "nombre_usuario" => $filaUsuario["nombre_usuario"],
        "correo" => $filaUsuario["correo"],
        "rol" => $rolUsuario
    ];
}

// Aplica la búsqueda y el filtro de rol.
$listaUsuariosFiltrados = [];

foreach ($listaUsuarios as $usuario) {
    $datosUsuario = strtolower(
        $usuario["cedula"] . " " .
        $usuario["nombre_completo"] . " " .
        $usuario["nombre_usuario"] . " " .
        $usuario["correo"]
    );

    $coincideBusqueda = $textoBusqueda === ""
    || strpos($datosUsuario, strtolower($textoBusqueda)) !== false;
    $coincideRol = $rolSeleccionado === ""
    || $usuario["rol"] === $rolSeleccionado;

    if ($coincideBusqueda && $coincideRol) {
        $listaUsuariosFiltrados[] = $usuario;
    }
}

$hayFiltros = $textoBusqueda !== "" || $rolSeleccionado !== "";
$usuarioEliminar = null;
$cedulaSeleccionada = $_GET["eliminar"] ?? "";

foreach ($listaUsuarios as $usuario) {
    if ($usuario["cedula"] === $cedulaSeleccionada) {
        $usuarioEliminar = $usuario;
    }
}
?>
<?php require __DIR__ . "/partes/encabezado_panel.php"; ?>
<section id="seccion-listado-usuarios" class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaUsuariosFiltrados); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">
            Buscar y filtrar
        </h3>
        <form id="formulario-filtros-usuarios" class="row g-3 align-items-end" action="panel_control.php" method="get">
            <div class="col-12 col-lg-5">
                <label class="form-label" for="campo-busqueda-usuarios">
                    Buscar usuario
                </label>
                <input id="campo-busqueda-usuarios" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Cédula, nombre, usuario o correo">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label" for="selector-rol-usuarios">
                    Filtrar por rol
                </label>
                <select id="selector-rol-usuarios" class="form-select" name="rol">
                    <option value="">
                        Todos los roles
                    </option>
                    <option value="cliente" <?= $rolSeleccionado === "cliente" ? "selected" : "" ?>>
                        Cliente
                    </option>
                    <option value="recepcionista" <?= $rolSeleccionado === "recepcionista" ? "selected" : "" ?>>
                        Recepcionista
                    </option>
                    <option value="veterinario" <?= $rolSeleccionado === "veterinario" ? "selected" : "" ?>>
                        Veterinario
                    </option>
                    <option value="administrador" <?= $rolSeleccionado === "administrador" ? "selected" : "" ?>>
                        Administrador
                    </option>
                </select>
            </div>
            <div class="col-12 col-sm-3 col-lg-2 d-grid">
                <button id="boton-aplicar-filtros" class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-12 col-sm-3 col-lg-2 d-grid">
                <a id="enlace-limpiar-filtros" class="btn boton-borde-sienra" href="panel_control.php">
                    Limpiar
                </a>
            </div>
        </form>
    </div>
    <?php require __DIR__ . "/partes/resumen_listado.php"; ?>
    <!-- Tabla con los resultados. -->
    <div class="table-responsive contenedor-tabla-panel" tabindex="0" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <table id="tabla-usuarios" class="table tabla-usuarios table-hover align-middle mb-0">
            <caption class="visually-hidden">
                <?= escaparPanel($datosSeccionPanel["nombre"]) ?>
            </caption>
            <thead>
                <tr>
                    <th>
                        Cédula
                    </th>
                    <th>
                        Nombre completo
                    </th>
                    <th>
                        Usuario
                    </th>
                    <th>
                        Correo
                    </th>
                    <th>
                        Rol
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if ($listaUsuariosFiltrados === []): ?>
                    <tr>
                        <td colspan="6">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php else: ?>
                                <?php foreach ($listaUsuariosFiltrados as $usuario): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($usuario["cedula"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($usuario["nombre_completo"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($usuario["nombre_usuario"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($usuario["correo"]) ?>
                        </td>
                        <td>
                            <span class="insignia-rol">
                                <?= escaparPanel(ucfirst($usuario["rol"])) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="editar_usuario.php?cedula=<?= urlencode($usuario["cedula"]) ?>">
                                    Modificar
                                </a>
                                <?php if ($usuario["cedula"] !== $cedulaSesion): ?>
                                    <a class="btn btn-sm btn-outline-danger" href="panel_control.php?eliminar=<?= urlencode($usuario["cedula"]) ?>">
                                        Eliminar
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                            <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <!-- Confirmación previa a la baja de una cuenta. -->
    <?php if ($usuarioEliminar): ?>
        <div class="modal show" style="display: block;" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-usuario">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-eliminar-usuario">
                            Eliminar usuario
                        </h2>
                        <a class="btn-close" href="panel_control.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <form id="formulario-eliminar-usuario" method="post" action="panel_control.php">
                        <div class="modal-body">
                            <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
                            <p>
                                ¿Querés eliminar a
                                <strong>
                                    <?= escaparPanel($usuarioEliminar["nombre_completo"]) ?>
                                </strong>
                                y su cuenta de acceso?
                            </p>
                            <p class="mb-0">
                                Esta acción no se puede deshacer. Si tiene registros clínicos o facturas, no se eliminará.
                            </p>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="cedula" value="<?= escaparPanel($usuarioEliminar["cedula"]) ?>">
                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                        </div>
                        <div class="modal-footer">
                            <a class="btn boton-borde-sienra" href="panel_control.php">
                                Cancelar
                            </a>
                            <button id="boton-eliminar-usuario" class="btn btn-danger" type="submit">
                                Eliminar usuario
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
