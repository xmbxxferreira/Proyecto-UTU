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
    <div class="bloque-filtros-panel">
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form class="row g-3 align-items-end" action="vacunas.php" method="get">
            <div class="col-12 col-md-8">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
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
                                <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                            </a>
                            <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="vacunas.php?eliminar=<?= (int) $vacuna["id_vacuna"] ?>">
                                Eliminar
                            </a><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/partes/paginacion_panel.php"; ?>
</section>
<?php if ($vacunaEditar): ?>
    <!-- La ventana se abre desde PHP y utiliza los estilos de Bootstrap. -->
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-editar-vacuna" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="vacunas.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                    <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : 'modificar' ?>">
                    <input type="hidden" name="id_vacuna" value="<?= (int) $vacunaEditar["id_vacuna"] ?>">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-editar-vacuna">
                            <?= $esNuevo ? 'Agregar vacuna' : 'Modificar vacuna' ?>
                        </h2>
                        <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($estaEliminandoPanel): require __DIR__ . "/partes/resumen_eliminar.php"; endif; ?>
                        <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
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
                    <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                        Cancelar
                    </a>
                    <button class="btn boton-sienra" type="submit">
                        <?= $esNuevo ? "Crear vacuna" : "Guardar cambios" ?>
                    </button>
                </div>
            
</fieldset></form>
        </div>
    </div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php if ($vacunaEliminar): ?>
<div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-eliminar-vacuna" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="vacunas.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="id_vacuna" value="<?= (int) $vacunaEliminar["id_vacuna"] ?>">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="titulo-eliminar-vacuna">
                        Eliminar vacuna
                    </h2>
                    <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                    </a>
                </div>
                <div class="modal-body">
                    <?php if ($estaEliminandoPanel): require __DIR__ . "/partes/resumen_eliminar.php"; endif; ?>
                    <?php require __DIR__ . "/partes/advertencias_panel.php"; ?>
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
                    La vacuna quedará dada de baja. Sus lotes y aplicaciones se conservarán.
                </p>
            </div>
            <div class="modal-footer">
                <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                    Cancelar
                </a>
                <button class="btn btn-danger" type="submit">
                    Eliminar vacuna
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
