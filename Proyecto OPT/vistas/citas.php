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
    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Vista de citas">
        <?php foreach (["hoy" => "Hoy", "proximas" => "Próximas", "todas" => "Todas"] as $vista => $etiqueta): ?>
            <a class="btn btn-sm <?= $vistaCitas === $vista ? 'boton-sienra' : 'boton-borde-sienra' ?>" href="citas.php?vista=<?= $vista ?>" <?= $vistaCitas === $vista ? 'aria-current="page"' : '' ?>>
                <?= $etiqueta ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="bloque-filtros-panel">
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form method="get" class="row g-3">
            <input type="hidden" name="vista" value="<?= escaparPanel($vistaCitas) ?>">
            <div class="col-md-4">
                <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
                <label for="filtro-fecha-citas" class="form-label">
                    Fecha
                </label>
                <input id="filtro-fecha-citas" class="form-control" type="date" name="fecha" value="<?= escaparPanel($fechaFiltro) ?>">
            </div>
            <div class="col-md-4">
                <label for="filtro-estado-citas" class="form-label">
                    Estado
                </label>
                <select id="filtro-estado-citas" class="form-select" name="estado">
                    <option value="">
                        Todos los estados
                    </option>
                    <?php foreach ($estadosCita as $estado): ?>
                        <option <?= $estadoFiltro === $estado ? 'selected' : '' ?>>
                            <?= escaparPanel($estado) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8">
                <label for="campo-busqueda-citas" class="form-label">
                    Buscar cita, cliente o mascota
                </label>
                <input id="campo-busqueda-citas" name="busqueda" type="search" class="form-control" value="<?= escaparPanel($textoBusqueda) ?>" maxlength="100" placeholder="Cita, cliente, mascota o motivo">
            </div>
            <div class="col-md-4 d-flex align-items-end gap-2">
                <button class="btn boton-sienra" type="submit">
                    Buscar
                </button>
                <a class="btn boton-borde-sienra" href="citas.php">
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
                        Cita
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Mascota
                    </th>
                    <th>
                        Fecha y hora
                    </th>
                    <th>
                        Estado
                    </th>
                    <th>
                        Motivo
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaCitas): ?>
                    <tr>
                        <td colspan="7" class="text-center">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($listaCitas as $cita): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($cita["id_cita"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["cliente"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["mascota"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["fecha"] . " " . substr($cita["hora"], 0, 5)) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["estatus"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($cita["motivo"]) ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn boton-borde-sienra btn-sm" href="citas.php?editar=<?= (int) $cita["id_cita"] ?>">
                                <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                            </a>
                            <?php if (!$cita["id_servicio"] && $cita["estatus"] !== "Cancelada" && $cita["fecha"] <= date("Y-m-d")): ?>
                                <a class="btn btn-sm boton-borde-sienra" href="servicios.php?nuevo=1&amp;cita=<?= (int) $cita["id_cita"] ?>">
                                    Registrar servicio
                                </a>
                            <?php endif; ?>
                            <?php if (puedePanel("eliminar")): ?><a class="btn btn-outline-danger btn-sm" href="citas.php?eliminar=<?= (int) $cita["id_cita"] ?>">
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
<?php if ($citaSeleccionada): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana-cita">
        <div class="modal-dialog <?= $datosClienteCita ? 'modal-xl' : 'modal-lg' ?> modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-ventana-cita">
                        <?= $accionPanel === "eliminar" ? "Eliminar cita" : ($esNuevo ? "Crear cita" : "Modificar cita") ?>
                    </h2>
                    <a class="btn-close" href="<?= escaparPanel(enlaceRegresoPanel()) ?>" aria-label="Cerrar">
                    </a>
                </div>
                <div class="modal-body">
                    <?php if ($errorPanel !== ""): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                        <?php endif; ?>
                    <?php if ($accionPanel !== "eliminar" && !$tieneServicioCita): ?>
                        <!-- Se elige el cliente antes de cargar únicamente sus mascotas. -->
                        <form method="get" action="citas.php" id="seleccion-cliente-cita" class="border rounded p-3 mb-3">
                            <input type="hidden" name="<?= $esNuevo ? 'nuevo' : 'editar' ?>" value="<?= $esNuevo ? 1 : $idSeleccionado ?>">
                            <label for="campo-cliente-cita" class="form-label">
                                Cliente responsable
                            </label>
                            <div class="d-flex flex-wrap gap-2">
                                <div class="flex-grow-1">
                                    <?php $idCampoCliente = "campo-cliente-cita"; $nombreCampoCliente = "cliente"; $valorClienteSelector = $clienteFormulario; $opcionesClientes = $listaClientes; ?>
                                    <?php require __DIR__ . "/partes/selector_cliente.php"; ?>
                                </div>
                                <button class="btn boton-borde-sienra" type="submit">
                                    <?= $clienteFormulario === "" ? "Continuar" : "Cambiar cliente" ?>
                                </button>
                            </div>
                            <p class="form-text mb-0">
                                Elegí al cliente para ver sus datos y sus mascotas registradas.
                            </p>
                        </form>
                        <?php endif; ?>
                    <?php if ($datosClienteCita): ?>
                        <section class="border rounded bg-light p-3 mb-3" aria-labelledby="titulo-datos-cliente-cita">
                            <h3 class="h5 mb-3" id="titulo-datos-cliente-cita">Datos del cliente</h3>
                            <dl class="row mb-0">
                                <?php foreach (["cedula"=>"Cédula", "nombre"=>"Nombre", "apellido"=>"Apellido", "correo"=>"Correo", "domicilio"=>"Domicilio", "barrio"=>"Barrio", "genero"=>"Género", "nombre_usuario"=>"Usuario"] as $campoCliente=>$etiquetaCliente): ?>
                                    <div class="col-md-6 mb-2">
                                        <dt><?= $etiquetaCliente ?></dt>
                                        <dd class="mb-0 text-break"><?= escaparPanel($datosClienteCita[$campoCliente] ?: "Sin registrar") ?></dd>
                                    </div>
                                <?php endforeach; ?>
                                <div class="col-12">
                                    <dt>Teléfonos</dt>
                                    <dd class="mb-0 text-break"><?= escaparPanel($telefonosClienteCita ? implode(" · ", $telefonosClienteCita) : "Sin registrar") ?></dd>
                                </div>
                            </dl>
                        </section>
                    <?php endif; ?>
                    <?php if ($tieneServicioCita && $accionPanel !== "eliminar"): ?>
                        <p class="alert alert-info">
                            La cita ya tiene un servicio: se conservan su cliente y su mascota. Podés modificar los demás datos.
                        </p>
                        <?php endif; ?>
                    <?php if ($accionPanel === "eliminar" || $listaMascotas): ?>
                        <form method="post" action="citas.php" id="formulario-cita">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                            <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                            <input type="hidden" name="id_cita" value="<?= $idSeleccionado ?>">
                            <input type="hidden" name="accion" value="<?= escaparPanel($accionPanel) ?>">
                            <?php if ($accionPanel === "eliminar"): ?>
                                <?php require __DIR__ . "/partes/resumen_eliminar.php"; ?>
                            <p>
                                ¿Querés eliminar esta cita? Si tiene un servicio asociado, se conservará y no se permitirá la eliminación.
                            </p>
                            <input type="hidden" name="confirmar" value="si">
                        <?php else: ?>
                            <input type="hidden" name="cedula_cliente" value="<?= escaparPanel($clienteFormulario) ?>">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="campo-mascota-cita">
                                        Mascota de <?= escaparPanel($nombreClienteCita) ?>
                                    </label>
                                    <?php if ($tieneServicioCita): ?>
                                        <input type="hidden" name="id_mascota" value="<?= (int) $citaSeleccionada['id_mascota'] ?>">
                                    <?php endif; ?>
                                    <select class="form-select" name="id_mascota" id="campo-mascota-cita" <?= $tieneServicioCita ? 'disabled' : '' ?> required>
                                        <?php foreach ($listaMascotas as $mascota): ?>
                                            <option value="<?= (int) $mascota["id_mascota"] ?>" <?= (int) $citaSeleccionada["id_mascota"] === (int) $mascota["id_mascota"] ? 'selected' : '' ?>>
                                                <?= escaparPanel($mascota["nombre"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-fecha-cita">
                                        Fecha
                                    </label>
                                    <input id="campo-fecha-cita" type="date" name="fecha" class="form-control" <?= $tieneServicioCita ? 'readonly' : '' ?> <?= $esNuevo ? 'min="' . date('Y-m-d') . '"' : '' ?> value="<?= escaparPanel($citaSeleccionada["fecha"]) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-hora-cita">
                                        Hora
                                    </label>
                                    <input id="campo-hora-cita" type="time" name="hora" class="form-control" <?= $tieneServicioCita ? 'readonly' : '' ?> value="<?= escaparPanel(substr($citaSeleccionada["hora"], 0, 5)) ?>" required>
                                </div>
                                <?php if (!$esNuevo): ?>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-estado-cita">
                                        Estado
                                    </label>
                                    <select id="campo-estado-cita" name="estatus" class="form-select" required>
                                        <?php foreach ($estadosCita as $estado): ?>
                                            <option <?= $citaSeleccionada["estatus"] === $estado ? 'selected' : '' ?>>
                                                <?= escaparPanel($estado) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-tipo-cita">Tipo de atención</label>
                                    <?php if ($tieneServicioCita): ?>
                                        <input type="hidden" name="tipo_servicio" value="<?= escaparPanel($citaSeleccionada['tipo_servicio']) ?>">
                                    <?php endif; ?>
                                    <select id="campo-tipo-cita" class="form-select" name="tipo_servicio" <?= $tieneServicioCita ? 'disabled' : '' ?> required>
                                        <?php foreach ($tiposCita as $claveTipo => $etiquetaTipo): ?>
                                            <option value="<?= $claveTipo ?>" <?= $citaSeleccionada["tipo_servicio"] === $claveTipo ? 'selected' : '' ?>><?= $etiquetaTipo ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="campo-motivo-cita">
                                        Motivo de la atención
                                    </label>
                                    <textarea id="campo-motivo-cita" name="motivo" class="form-control" maxlength="200" required><?= escaparPanel($citaSeleccionada["motivo"]) ?></textarea>
                                </div>
                            </div>
                        <?php endif; ?>
                    
</fieldset></form>
                <?php elseif ($clienteFormulario !== ""): ?>
                    <div class="alert alert-info">
                        Este cliente no tiene mascotas registradas.
                        <a href="mascotas.php?nuevo=1&amp;cliente=<?= urlencode($clienteFormulario) ?>">
                            Agregar su mascota
                        </a>
                        .
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                    Cancelar
                </a>
                <?php if (puedePanel("modificar") && ($accionPanel === "eliminar" || $listaMascotas)): ?>
                    <button class="btn <?= $accionPanel === 'eliminar' ? 'btn-danger' : 'boton-sienra' ?>" type="submit" form="formulario-cita">
                        <?= $accionPanel === "eliminar" ? "Eliminar cita" : ($esNuevo ? "Crear cita" : "Guardar cambios") ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
