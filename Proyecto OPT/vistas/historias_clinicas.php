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
        <form id="formulario-buscar-historia" class="row g-3 align-items-end" method="get" action="historias_clinicas.php">
            <div class="col-md-8">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                <label for="campo-busqueda-historia" class="form-label">
                    Buscar mascota o cliente
                </label>
                <input id="campo-busqueda-historia" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Mascota, nombre o cédula del cliente">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="historias_clinicas.php">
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
                        Mascota
                    </th>
                    <th>
                        Tipo
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Historia
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaHistorias): ?>
                    <tr>
                        <td colspan="5">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($listaHistorias as $fila): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($fila["nombre"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila["tipo"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila["cliente"]) ?>
                        </td>
                        <td>
                            <?= $fila["tiene_castrado"] === null ? "Sin registrar" : "Registrada" ?>
                        </td>
                        <td>
                            <a class="btn btn-sm boton-borde-sienra" href="historias_clinicas.php?editar=<?= (int) $fila['id_mascota'] ?>">
                                <?= $fila["tiene_castrado"] === null ? "Crear historia" : "Ver historia" ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/partes/paginacion_panel.php"; ?>
</section>
<?php if ($mascota): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-historia" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?>>
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="titulo-historia" class="modal-title">
                        Historia clínica de <?= escaparPanel($mascota["nombre"]) ?>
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
                    <?php if ($mensajePanel !== ""): ?>
                    <div class="alert alert-success">
                        <?= escaparPanel($mensajePanel) ?>
                    </div>
                <?php endif; ?>
                <h3 class="h5 titulo-bloque-clinico">
                    Datos del paciente
                </h3>
                <dl class="row datos-paciente-panel">
                    <?php foreach (["id_mascota" => "Identificador", "cliente" => "Responsable", "cedula_cliente" => "Cédula", "id_microchip" => "Microchip", "tipo" => "Tipo", "raza" => "Raza", "color" => "Color", "sexo" => "Sexo", "peso" => "Peso (kg)", "fecha_nacimiento" => "Nacimiento"] as $campo => $etiqueta): ?>
                        <dt class="col-sm-3">
                            <?= $etiqueta ?>
                        </dt>
                        <dd class="col-sm-9">
                            <?= escaparPanel($mascota[$campo] ?? "Sin registrar") ?>
                        </dd>
                    <?php endforeach; ?>
                </dl>
                <a class="btn btn-sm boton-borde-sienra mb-3" href="mascotas.php?editar=<?= $idMascota ?>">
                    Modificar datos de la mascota
                </a>

                <p>
                    <strong>
                        Castración:
                    </strong>
                    <?= $historia ? ((int) $historia["tiene_castrado"] === 1 ? "Sí" : "No") : "Sin historia registrada" ?>
                </p>
                <details class="border rounded p-3 mb-3" <?= !$historia || ($_POST["accion"] ?? "") === "guardar_historia" ? 'open' : '' ?>>
                    <summary class="texto-historia">
                        <?= $historia ? "Modificar datos de la historia" : "Crear historia clínica" ?>
                    </summary>
                    <form id="formulario-castracion" action="historias_clinicas.php?editar=<?= $idMascota ?>" method="post" class="border rounded p-3 mb-4">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                        <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                        <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                        <input type="hidden" name="accion" value="guardar_historia">
                        <label class="form-label" for="selector-castracion">
                            ¿Está castrada?
                        </label>
                        <?php $valorCastracion = $_SERVER['REQUEST_METHOD'] === 'POST' && $errorPanel !== '' && ($_POST['accion'] ?? '') === 'guardar_historia' ? ($_POST['tiene_castrado'] ?? '0') : ($historia['tiene_castrado'] ?? '0'); ?>
                        <select id="selector-castracion" class="form-select mb-3" name="tiene_castrado">
                            <option value="0">
                                No
                            </option>
                            <option value="1" <?= (string) $valorCastracion === '1' ? 'selected' : '' ?>>
                                Sí
                            </option>
                        </select>
                        <button class="btn boton-sienra" type="submit">
                            <?= $historia ? "Guardar" : "Crear historia clínica" ?>
                        </button>
                    
</fieldset></form>
                </details>
                <!-- Los formularios de antecedentes comparten la misma estructura. -->
                <?php foreach ($secciones as $categoriaSeccion => $seccion): ?>
                    <details class="bloque-historia-panel" <?= ($_POST['categoria'] ?? '') === $categoriaSeccion ? 'open' : '' ?>>
                        <summary class="texto-historia">
                            <?= $seccion["titulo"] ?>
                            <span class="cantidad-listado-panel">
                                <?= count($datosSecciones[$categoriaSeccion]) ?>
                                <?= count($datosSecciones[$categoriaSeccion]) === 1 ? "registro" : "registros" ?>
                            </span>
                        </summary>
                        <?php $registros = $datosSecciones[$categoriaSeccion]; $registros[] = [$seccion['clave'] => 0, $seccion['campo'] => '', 'observacion' => '', 'fecha_cirugia' => '']; ?>
                    <?php foreach ($registros as $registro): ?>
                        <?php $esNuevo = (int) $registro[$seccion['clave']] === 0; $identificador = $categoriaSeccion . '-' . $registro[$seccion['clave']]; ?>
                        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorPanel !== '' && ($_POST['categoria'] ?? '') === $categoriaSeccion && (int) ($_POST['id_registro'] ?? 0) === (int) $registro[$seccion['clave']]): $registro[$seccion['campo']] = $_POST['descripcion'] ?? ''; $registro['observacion'] = $_POST['observacion'] ?? ''; $registro['fecha_cirugia'] = $_POST['fecha_cirugia'] ?? ''; endif; ?>
                        <?php if (!$esNuevo): ?>
                        <article class="border-top py-3">
                            <strong>
                                <?= escaparPanel($registro[$seccion["campo"]]) ?>
                            </strong>
                            <?php if (!empty($registro["observacion"])): ?>
                                <p class="mb-1 small">
                                    <?= escaparPanel($registro["observacion"]) ?>
                                </p>
                                <?php endif; ?>
                            <?php if (!empty($registro["fecha_cirugia"])): ?>
                                <p class="mb-1 small">
                                    Fecha: <?= escaparPanel($registro["fecha_cirugia"]) ?>
                                </p>
                            <?php endif; ?>
                        </article>
                    <?php endif; ?>
                    <details class="border rounded p-2 mb-2" <?= ($_POST["categoria"] ?? "") === $categoriaSeccion && (int) ($_POST["id_registro"] ?? -1) === (int) $registro[$seccion["clave"]] ? 'open' : '' ?>>
                        <summary class="texto-historia">
                            <?= $esNuevo ? "Agregar antecedente" : "Modificar antecedente" ?>
                        </summary>
                        <form id="formulario-<?= $identificador ?>" class="border-top pt-3 mb-3" action="historias_clinicas.php?editar=<?= $idMascota ?>" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                            <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                            <input type="hidden" name="categoria" value="<?= $categoriaSeccion ?>">
                            <input type="hidden" name="id_registro" value="<?= (int) $registro[$seccion['clave']] ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-descripcion-<?= $identificador ?>">
                                        <?= $esNuevo ? 'Nuevo registro' : 'Descripción' ?>
                                    </label>
                                    <input id="campo-descripcion-<?= $identificador ?>" class="form-control" name="descripcion" maxlength="100" value="<?= escaparPanel($registro[$seccion['campo']]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-observacion-<?= $identificador ?>">
                                        Observación
                                    </label>
                                    <input id="campo-observacion-<?= $identificador ?>" class="form-control" name="observacion" maxlength="255" value="<?= escaparPanel($registro['observacion'] ?? '') ?>">
                                </div>
                                <?php if ($categoriaSeccion === 'cirugia'): ?>
                                    <div class="col-md-6">
                                        <label class="form-label" for="campo-fecha-<?= $identificador ?>">
                                            Fecha (opcional)
                                        </label>
                                        <input id="campo-fecha-<?= $identificador ?>" class="form-control" name="fecha_cirugia" type="date" max="<?= date('Y-m-d') ?>" value="<?= escaparPanel($registro['fecha_cirugia'] ?? '') ?>">
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                                <button class="btn btn-sm boton-sienra" name="accion" value="guardar_registro" type="submit">
                                    <?= $esNuevo ? 'Agregar' : 'Guardar cambios' ?>
                                </button>
                                <?php if (!$esNuevo): ?>
                                    <!-- La baja se confirma en una ventana independiente. -->
                                    <button class="btn btn-sm btn-outline-danger" name="accion" value="eliminar_registro" type="submit" formnovalidate>
                                        Eliminar
                                    </button>
                                <?php endif; ?>
                            </div>
                        
</fieldset></form>
                    </details>
                <?php endforeach; ?>
            </details>
        <?php endforeach; ?>
        <h3 class="h5 titulo-bloque-clinico mt-4">
            Historial de vacunación
        </h3>
        <?php if (!$vacunaciones): ?>
            <p>
                No hay vacunaciones registradas.
            </p>
            <?php endif; ?>
                <?php foreach ($vacunaciones as $aplicacion): ?>
            <div class="border rounded p-3 mb-2">
                <strong>
                    <?= escaparPanel($aplicacion['nombre_vacuna']) ?>
                </strong>
                <p class="mb-1">
                    <?= escaparPanel($aplicacion['fecha_administracion'] . ' ' . $aplicacion['hora_administracion'] . ' · ' . $aplicacion['veterinario']) ?>
                </p>
                <p class="mb-2">
                    <?= escaparPanel('Lote: ' . $aplicacion['numero_lote'] . ' · Vencimiento: ' . $aplicacion['fecha_vencimiento'] . ' · Sitio: ' . $aplicacion['sitio_corporal']) ?>
                </p>
                <a class="btn btn-sm boton-borde-sienra" href="vacunaciones.php?editar=<?= (int) $aplicacion['id_vacunacion'] ?>">
                    Modificar vacunación
                </a>
            </div>
        <?php endforeach; ?>
        <a class="btn btn-sm boton-sienra mb-4" href="vacunaciones.php?nuevo=1&amp;mascota=<?= $idMascota ?>">
            Registrar vacunación
        </a>
        <h3 class="h5 titulo-bloque-clinico">
            Servicios realizados
        </h3>
        <?php if (!$servicios): ?>
            <p>
                No hay servicios registrados.
            </p>
            <?php endif; ?>
                <?php foreach ($servicios as $servicio): ?>
            <div class="border rounded p-3 mb-2">
                <strong>
                    <?= escaparPanel($servicio['fecha_realizacion'] . ' · ' . $servicio['veterinario']) ?>
                </strong>
                <p>
                    <?= escaparPanel($servicio['atenciones'] ?? 'Sin atenciones registradas') ?>
                </p>
                <p>
                    <?= escaparPanel($servicio['observacion'] ?? 'Sin observaciones') ?>
                </p>
                <a class="btn btn-sm boton-borde-sienra" href="servicios.php?editar=<?= (int) $servicio['id_servicio'] ?>">
                    Ver y modificar servicio
                </a>
            </div>
            <?php endforeach; ?>
            <?php if ($historia): ?>
            <details class="border rounded p-3 mt-4">
                <summary class="texto-historia">
                    Eliminar historia clínica
                </summary>
                <p>
                    Solo se puede eliminar si no tiene antecedentes, vacunaciones ni servicios registrados. La mascota se conserva.
                </p>
                <form action="historias_clinicas.php?editar=<?= $idMascota ?>" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                    <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                    <input type="hidden" name="accion" value="eliminar_historia">
                    <!-- La baja se confirma en una ventana independiente. -->
                    <button class="btn btn-danger mt-2" type="submit">
                        Eliminar historia
                    </button>
                
</fieldset></form>
            </details>
        <?php endif; ?>
    </div>
    <div class="modal-footer">
        <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
            Cerrar historia
        </a>
    </div>
</div>
</div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
