<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php require __DIR__ . "/partes/encabezado_panel.php"; ?>
<section class="tarjeta-interna" <?= $hayVentanaPanel ? 'inert' : '' ?>>

    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form id="formulario-busqueda-mascotas" class="row g-3 align-items-end" action="mascotas.php" method="get">
            <div class="col-12 col-lg-8">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                <label class="form-label" for="campo-busqueda-mascotas">
                    Buscar mascota o cliente
                </label>
                <input id="campo-busqueda-mascotas" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Nombre, tipo, raza, microchip o cliente">
            </div>
            <div class="col-6 col-lg-2 d-grid">
                <button id="boton-buscar-mascotas" class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-lg-2 d-grid">
                <a class="btn boton-borde-sienra" href="mascotas.php">
                    Limpiar
                </a>
            </div>
        </form>
    </div>
    <?php require __DIR__ . "/partes/resumen_listado.php"; ?>
    <!-- Bootstrap permite desplazar la tabla si el ancho de la pantalla no alcanza; los datos se mantienen completos. -->
    <div class="table-responsive contenedor-tabla-panel" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <!-- Las filas provienen de una lista preparada; mostrar el listado no debe modificar los registros. -->
        <table class="table tabla-usuarios table-hover align-middle mb-0">
            <caption class="visually-hidden">
                <?= escaparPanel($datosSeccionPanel["nombre"]) ?>
            </caption>
            <thead>
                <tr>
                    <th>
                        ID
                    </th>
                    <th>
                        Mascota
                    </th>
                    <th>
                        Tipo y raza
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Peso
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if ($mascotas === []): ?>
                    <tr>
                        <td colspan="6">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($mascotas as $mascota): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($mascota["id_mascota"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["nombre"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["tipo"] . " · " . $mascota["raza"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["nombre_cliente"] . " " . $mascota["apellido_cliente"]) ?>
                            <small class="d-block text-muted">
                                <?= escaparPanel($mascota["cedula_cliente"]) ?>
                            </small>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["peso"]) ?>
                            kg
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="mascotas.php?editar=<?= (int) $mascota["id_mascota"] ?>">
                                    <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                                </a>
                                <a class="btn btn-sm boton-borde-sienra" href="historias_clinicas.php?editar=<?= (int) $mascota["id_mascota"] ?>">
                                    Historia clínica
                                </a>
                                <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="mascotas.php?eliminar=<?= (int) $mascota["id_mascota"] ?>">
                                    Eliminar
                                </a><?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/partes/paginacion_panel.php"; ?>
</section>
<?php if ($mascotaSeleccionada): ?>
    <!-- La ventana se muestra desde PHP, sin agregar JavaScript propio. -->
    <div class="modal fade show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana-mascota">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="titulo-ventana-mascota" class="modal-title fs-5">
                        <?= $tieneModalEliminar ? "Eliminar mascota" : ($esNuevo ? "Agregar mascota" : "Modificar mascota") ?>
                    </h2>
                    <a class="btn-close" href="mascotas.php" aria-label="Cerrar ventana">
                    </a>
                </div>
                <div class="modal-body">
                    <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
                    <?php if ($errorPanel !== ""): ?>
                    <div class="alert alert-danger">
                        <?= escaparPanel($errorPanel) ?>
                    </div>
                <?php endif; ?>
                <form id="formulario-mascota" action="mascotas.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                    <input type="hidden" name="accion" value="<?= $tieneModalEliminar ? "eliminar" : ($esNuevo ? "agregar" : "modificar") ?>">
                    <?php if ($tieneModalEliminar): ?>
                        <p>
                            ¿Querés eliminar a
                            <strong>
                                <?= escaparPanel($mascotaSeleccionada["nombre"]) ?>
                            </strong>
                            ?
                        </p>
                        <p class="text-muted">
                            Si tiene historias clínicas, citas u otros registros asociados, no se eliminará.
                        </p>
                        <button id="boton-eliminar-mascota" class="btn btn-danger" type="submit">
                            Confirmar eliminación
                        </button>
                    <?php else: ?>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="campo-cliente-mascota">
                                    Cliente responsable
                                </label>
                                <?php $idCampoCliente = "campo-cliente-mascota"; $nombreCampoCliente = "cedula_cliente"; $valorClienteSelector = $mascotaSeleccionada["cedula_cliente"]; $opcionesClientes = $clientes; ?>
                                <?php require __DIR__ . "/partes/selector_cliente.php"; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-nombre-mascota">
                                    Nombre
                                </label>
                                <input id="campo-nombre-mascota" class="form-control" name="nombre" maxlength="50" value="<?= escaparPanel($mascotaSeleccionada["nombre"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-microchip-mascota">
                                    Microchip (opcional)
                                </label>
                                <input id="campo-microchip-mascota" class="form-control" name="id_microchip" maxlength="30" value="<?= escaparPanel($mascotaSeleccionada["id_microchip"] ?? "") ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-tipo-mascota">
                                    Tipo de animal
                                </label>
                                <input id="campo-tipo-mascota" class="form-control" name="tipo" maxlength="40" value="<?= escaparPanel($mascotaSeleccionada["tipo"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-raza-mascota">
                                    Raza
                                </label>
                                <input id="campo-raza-mascota" class="form-control" name="raza" maxlength="50" value="<?= escaparPanel($mascotaSeleccionada["raza"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-color-mascota">
                                    Color
                                </label>
                                <input id="campo-color-mascota" class="form-control" name="color" maxlength="40" value="<?= escaparPanel($mascotaSeleccionada["color"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-sexo-mascota">
                                    Sexo
                                </label>
                                <input id="campo-sexo-mascota" class="form-control" name="sexo" maxlength="20" value="<?= escaparPanel($mascotaSeleccionada["sexo"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-peso-mascota">
                                    Peso (kg)
                                </label>
                                <input id="campo-peso-mascota" class="form-control" type="number" name="peso" min="0" max="9999.99" step="0.01" value="<?= escaparPanel($mascotaSeleccionada["peso"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-fecha-mascota">
                                    Fecha de nacimiento
                                </label>
                                <input id="campo-fecha-mascota" class="form-control" type="date" name="fecha_nacimiento" max="<?= date("Y-m-d") ?>" value="<?= escaparPanel($mascotaSeleccionada["fecha_nacimiento"]) ?>" required>
                            </div>
                        </div>
                        <button id="boton-guardar-mascota" class="btn boton-sienra mt-4" type="submit">
                            <?= $esNuevo ? "Crear mascota" : "Guardar cambios" ?>
                        </button>
                    <?php endif; ?>
                    <a class="btn boton-borde-sienra <?= $tieneModalEliminar ? "" : "mt-4" ?>" href="mascotas.php">
                        Cancelar
                    </a>
                
</fieldset></form>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show">
</div>
<?php endif; ?>

<?php require __DIR__ . "/partes/pie_panel.php"; ?>
