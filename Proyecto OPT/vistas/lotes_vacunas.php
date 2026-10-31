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
    <?php require __DIR__ . "/partes/avisos_modulo.php"; ?>
    <?php if (!$listaVacunas): ?>
    <div class="aviso-listado-panel">
        Para registrar un lote, primero agregá una vacuna al
        <a href="vacunas.php">
            catálogo de vacunas
        </a>
        .
    </div>
<?php endif; ?>
<div class="bloque-filtros-panel">
    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
    <form id="formulario-busqueda-lotes-vacunas" method="get" action="lotes_vacunas.php" class="row g-3 align-items-end">
        <div class="col-md-8">
            <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
            <label class="form-label" for="campo-busqueda">
                Buscar lote
            </label>
            <input id="campo-busqueda" name="busqueda" type="search" class="form-control" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Vacuna, proveedor, número de lote o vencimiento">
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
                    Vacuna
                </th>
                <th>
                    Lote
                </th>
                <th>
                    Proveedor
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
                    <td colspan="6">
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
                        <?= escaparPanel($registro["proveedor"] ?? "Sin proveedor informado") ?>
                    </td>
                    <td>
                        <?= escaparPanel($registro["fecha_vencimiento"] ?? "Sin especificar") ?>
                        <?php if (!empty($registro['fecha_vencimiento']) && $registro['fecha_vencimiento']>=date('Y-m-d') && $registro['fecha_vencimiento']<=date('Y-m-d',strtotime('+30 days'))): ?><span class="badge text-bg-warning">Próximo a vencer</span><?php endif; ?>
                            <?php if (!empty($registro["fecha_vencimiento"]) && $registro["fecha_vencimiento"] < date("Y-m-d")): ?>
                        <span class="badge text-bg-warning">
                            Vencido
                        </span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm boton-borde-sienra" href="lotes_vacunas.php?editar=<?= (int) $registro["id_lote_vacuna"] ?>">
                            <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                        </a>
                        <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="lotes_vacunas.php?eliminar=<?= (int) $registro["id_lote_vacuna"] ?>">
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
                <form id="formulario-registro" method="post" action="lotes_vacunas.php">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-ventana">
                            <?= $accion === "eliminar" ? "Eliminar" : ($esNuevo ? "Agregar" : "Modificar") ?>
                            lote de vacuna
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
                    <input type="hidden" name="id_lote_vacuna" value="<?= $idSeleccionado ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? "agregar" : escaparPanel($accion) ?>">
                    <?php if ($accion === "eliminar"): ?>
                        <p>
                            ¿Querés dar de baja este registro? Los datos y sus relaciones se conservarán.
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
                                <div class="form-text">
                                    Identifica la partida, por ejemplo VAC-2026-01. No es la cantidad de vacunas.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="campo-proveedor-vacuna">
                                    Proveedor que envió el lote
                                </label>
                                <select id="campo-proveedor-vacuna" name="id_proveedor" class="form-select" aria-describedby="ayuda-proveedor-vacuna" required>
                                    <option value="">
                                        Seleccioná un proveedor
                                    </option>
                                    <?php foreach ($listaProveedores as $proveedor): ?>
                                        <option value="<?= (int) $proveedor['id_proveedor'] ?>" <?= (string) ($datos['id_proveedor'] ?? '') === (string) $proveedor['id_proveedor'] ? 'selected' : '' ?>>
                                            <?= escaparPanel($proveedor['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="otro" <?= ($datos['id_proveedor'] ?? '') === 'otro' ? 'selected' : '' ?>>
                                        Otro / No está en la lista
                                    </option>
                                </select>
                                <div id="ayuda-proveedor-vacuna" class="form-text">
                                    Si tu proveedor no aparece, todavía no está registrado. Recomendamos
                                    <a href="proveedores.php?nuevo=1" target="_blank" rel="noopener">
                                        registrarlo primero
                                    </a>
                                    y luego volver a abrir este formulario.
                                </div>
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
