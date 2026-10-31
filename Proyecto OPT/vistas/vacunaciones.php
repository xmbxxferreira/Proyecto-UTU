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
    <?php if (!$listaMascotas || !$listaLotes): ?>
    <div class="aviso-listado-panel">
        Para registrar una aplicación necesitás una
        <a href="mascotas.php">
            mascota
        </a>
        y un
        <a href="lotes_vacunas.php">
            lote de vacuna
        </a>
        registrados.
    </div>
<?php endif; ?>
<div class="bloque-filtros-panel">
    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
    <form id="formulario-busqueda-vacunaciones" method="get" action="vacunaciones.php" class="row g-3 align-items-end">
        <div class="col-md-8">
            <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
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
                                <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                            </a>
                            <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="vacunaciones.php?eliminar=<?= (int) $registro["id_vacunacion"] ?>">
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
<?php if ($esNuevo || $hayRegistro): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="formulario-registro" method="post" action="vacunaciones.php">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-ventana">
                            <?= $accion === "eliminar" ? "Eliminar" : ($esNuevo ? "Agregar" : "Modificar") ?>
                            vacunación
                        </h2>
                        <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($estaEliminandoPanel): require __DIR__ . "/partes/resumen_eliminar.php"; endif; ?>
                        <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
                        <?php if ($errorPanel !== ""): ?>
                        <div class="alert alert-danger">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                    <?php endif; ?>
                    <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="id_vacunacion" value="<?= $idSeleccionado ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? "agregar" : escaparPanel($accion) ?>">
                    <?php if ($accion === "eliminar"): ?>
                        <p>
                            ¿Querés dar de baja este registro? Los datos y sus relaciones se conservarán.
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
                                <select data-buscador="vacunas" id="campo-id-lote-vacuna" name="id_lote_vacuna" class="form-select" required>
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
                                <input id="campo-fecha-administracion" name="fecha_administracion" class="form-control" type="date" max="<?= date('Y-m-d') ?>" value="<?= escaparPanel($datos["fecha_administracion"]) ?>" required>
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
                    <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                        Cancelar
                    </a>
                    <button class="btn <?= $accion === "eliminar" ? "btn-danger" : "boton-sienra" ?>" type="submit">
                        <?= $accion === "eliminar" ? "Eliminar registro" : "Guardar" ?>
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
