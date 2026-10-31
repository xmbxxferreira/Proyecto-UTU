<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php $hayVentanaPanel = (bool) $usuarioEliminar;
require __DIR__ . "/partes/encabezado_panel.php"; ?>
<section id="seccion-listado-usuarios" class="tarjeta-interna">

    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form id="formulario-filtros-usuarios" class="row g-3 align-items-end" action="panel_control.php" method="get">
            <div class="col-12 col-lg-5">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                <label class="form-label" for="campo-busqueda-usuarios">
                    Buscar usuario
                </label>
                <input id="campo-busqueda-usuarios" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Cédula, nombre, usuario o correo">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label" for="selector-rol-usuarios">
                    Tipo de usuario o cargo
                </label>
                <select id="selector-rol-usuarios" class="form-select" name="rol">
                    <?php foreach (array_merge([""=>"Todos", "cliente"=>"Clientes", "empleado"=>"Empleados"], array_combine($cargosDisponibles, $cargosDisponibles)) as $valor=>$etiqueta): ?>
                        <option value="<?= escaparPanel($valor) ?>" <?= $rolSeleccionado === $valor ? 'selected' : '' ?>><?= escaparPanel($etiqueta) ?></option>
                    <?php endforeach; ?>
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
    <!-- Bootstrap permite desplazar la tabla si el ancho de la pantalla no alcanza; los datos se mantienen completos. -->
    <div class="table-responsive contenedor-tabla-panel" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <!-- Las filas provienen de una lista preparada; mostrar el listado no debe modificar los registros. -->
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
                                <?= escaparPanel($usuario["tipo"] === "empleado" ? ($usuario["cargo"] ?: "Empleado") : "Cliente") ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="editar_usuario.php?cedula=<?= urlencode($usuario["cedula"]) ?>">
                                    <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                                </a>
                                <?php if ($usuario["cedula"] !== $cedulaSesion): ?>
                                    <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="panel_control.php?eliminar=<?= urlencode($usuario["cedula"]) ?>">
                                        Eliminar
                                    </a><?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                            <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . "/partes/paginacion_panel.php"; ?>
    </section>
    <!-- Confirmación previa a la baja de una cuenta. -->
    <?php if ($usuarioEliminar): ?>
        <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
        <div class="modal show" style="display: block;" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-usuario" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-eliminar-usuario">
                            Eliminar usuario
                        </h2>
                        <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                        </a>
                    </div>
                    <form id="formulario-eliminar-usuario" method="post" action="panel_control.php">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                        <div class="modal-body">
                            <?php if ($estaEliminandoPanel): require __DIR__ . "/partes/resumen_eliminar.php"; endif; ?>
                            <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
                            <p>
                                ¿Querés eliminar a
                                <strong>
                                    <?= escaparPanel($usuarioEliminar["nombre_completo"]) ?>
                                </strong>
                                y su cuenta de acceso?
                            </p>
                            <p class="mb-0">
                                La cuenta quedará desactivada. Sus datos personales, registros clínicos y facturas se conservarán.
                            </p>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="cedula" value="<?= escaparPanel($usuarioEliminar["cedula"]) ?>">
                            <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                        </div>
                        <div class="modal-footer">
                            <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                                Cancelar
                            </a>
                            <button id="boton-eliminar-usuario" class="btn btn-danger" type="submit">
                                Eliminar usuario
                            </button>
                        </div>
                    
</fieldset></form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop show">
        </div>
        <?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>

