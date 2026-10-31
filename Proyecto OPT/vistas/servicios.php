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
    <form class="row g-3 align-items-end" method="get">
        <div class="col-md-8">
            <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
            <label for="campo-buscar-servicio" class="form-label">
                Buscar servicio, cliente, mascota o veterinario
            </label>
            <input id="campo-buscar-servicio" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Cédula, cliente, mascota, servicio o veterinario">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn boton-sienra" type="submit">
                Filtrar
            </button>
            <a class="btn boton-borde-sienra" href="servicios.php">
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
                    Servicio
                </th>
                <th>
                    Mascota
                </th>
                <th>
                    Tipo
                </th>
                <th>
                    Profesional
                </th>
                <th>
                    Fecha
                </th>
                <th>
                    Precio
                </th>
                <th>
                    Acciones
                </th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$listaServicios): ?>
                <tr>
                    <td colspan="7">
                        <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php foreach ($listaServicios as $fila): ?>
                <tr>
                    <td>
                        <?= (int) $fila['id_servicio'] ?>
                    </td>
                    <td>
                        <?= escaparPanel($fila['mascota']) ?>
                        <small class="d-block text-muted"><?= escaparPanel($fila['cliente']) ?> · <?= escaparPanel($fila['cedula_cliente']) ?></small>
                    </td>
                    <td>
                        <?= escaparPanel($fila['tipo']) ?><small class="d-block text-muted"><?= escaparPanel($fila['estado_servicio']) ?></small>
                    </td>
                    <td>
                        <?= escaparPanel($fila['veterinario']) ?>
                    </td>
                    <td>
                        <?= escaparPanel($fila['fecha_realizacion']) ?>
                    </td>
                    <td>
                        $ <?= escaparPanel($fila['precio']) ?>
                    </td>
                    <td>
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm boton-borde-sienra" href="servicios.php?editar=<?= (int) $fila['id_servicio'] ?>">
                                <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                            </a>
                            <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="servicios.php?eliminar=<?= (int) $fila['id_servicio'] ?>">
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
<?php if ($esNuevo || $hayServicio): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-servicio">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-servicio">
                        <?= $accion === "eliminar" ? "Eliminar servicio" : ($esNuevo ? "Crear servicio" : "Modificar servicio") ?>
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
                    <?php if ($esNuevo && $accion !== "eliminar"): ?>
                        <details class="border rounded p-3 mb-3" <?= isset($tiposServicio[$datos['tipo_servicio']]) && $listaMascotas ? '' : 'open' ?>>
                            <summary class="fw-semibold">Elegir o cambiar cliente, tipo y cita</summary>
                        <form method="get" action="servicios.php" class="mt-3">
                            <input type="hidden" name="nuevo" value="1">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="selector-tipo-servicio">Tipo de servicio</label>
                                    <select id="selector-tipo-servicio" class="form-select" name="tipo" required>
                                        <option value="">Seleccioná el servicio</option>
                                        <?php foreach ($etiquetasServicio as $tipo => $etiqueta): ?>
                                            <option value="<?= $tipo ?>" <?= $datos["tipo_servicio"] === $tipo ? 'selected' : '' ?>><?= $etiqueta ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="cliente-servicio">Cliente responsable</label>
                                    <?php $idCampoCliente = "cliente-servicio"; $nombreCampoCliente = "cliente"; $valorClienteSelector = $datos["cedula_cliente"]; $opcionesClientes = $listaClientes; ?>
                                    <?php require __DIR__ . "/partes/selector_cliente.php"; ?>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="cita-servicio">Cita de atención (opcional)</label>
                                    <select id="cita-servicio" name="cita" class="form-select">
                                        <option value="">Sin cita previa</option>
                                        <?php foreach ($listaCitas as $opcion): ?>
                                            <option value="<?= (int) $opcion["id_cita"] ?>" <?= (int) $datos["id_cita"] === (int) $opcion["id_cita"] ? 'selected' : '' ?>><?= escaparPanel($opcion["etiqueta"]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="form-text mb-0">Se muestran las citas pendientes de hoy de este cliente y tipo. Si no reservó una, dejá Sin cita previa.</p>
                                </div>
                            </div>
                            <button class="btn boton-borde-sienra mt-3" type="submit">Continuar</button>
                        </form>
                        </details>
                        <?php endif; ?>
                    <?php if ($accion === "eliminar" || (isset($tiposServicio[$datos["tipo_servicio"]]) && $listaMascotas)): ?>
                        <form id="formulario-servicio" method="post" action="servicios.php">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                            <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                            <input type="hidden" name="id_servicio" value="<?= $idServicio ?>">
                            <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : escaparPanel($accion) ?>">
                            <?php if ($accion === "eliminar"): ?>
                                <?php require __DIR__ . "/partes/resumen_eliminar.php"; ?>
                            <p>
                                El servicio quedará dado de baja. Sus atenciones, los datos de su tipo y las facturas relacionadas se conservarán.
                            </p>
                            <input type="hidden" name="confirmar" value="si">
                        <?php else: ?>
                            <input type="hidden" name="tipo_servicio" value="<?= escaparPanel($datos["tipo_servicio"]) ?>">
                            <p class="fw-semibold">
                                <?= escaparPanel($etiquetasServicio[$datos["tipo_servicio"]]) ?>
                            </p>
                            <div class="row g-3">
                                <input type="hidden" name="id_cita" value="<?= (int) $datos["id_cita"] ?: '' ?>">
                                <input type="hidden" name="cedula_cliente" value="<?= escaparPanel($datos["cedula_cliente"]) ?>">
                                <div class="col-12 border rounded p-3">
                                    <p class="mb-1"><strong>Cliente:</strong> <?= escaparPanel($nombreClienteServicio) ?></p>
                                    <p class="mb-0"><strong>Cita de atención:</strong> <?= (int) $datos["id_cita"] > 0 ? escaparPanel($nombreCitaServicio) : "Servicio sin cita previa" ?></p>
                                </div>
                                <div class="col-md-6">
                                    <label for="mascota-servicio" class="form-label">Mascota atendida</label>
                                    <?php if (!$esNuevo || (int) $datos["id_cita"] > 0): ?>
                                        <input type="hidden" name="id_mascota" value="<?= (int) $datos["id_mascota"] ?>">
                                    <?php endif; ?>
                                    <select id="mascota-servicio" name="id_mascota" class="form-select" <?= !$esNuevo || (int) $datos["id_cita"] > 0 ? 'disabled' : '' ?> required>
                                        <?php foreach ($listaMascotas as $mascotaOpcion): ?>
                                            <option value="<?= (int) $mascotaOpcion["id_mascota"] ?>" <?= (int) $datos["id_mascota"] === (int) $mascotaOpcion["id_mascota"] ? 'selected' : '' ?>><?= escaparPanel($mascotaOpcion["nombre"]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="selector-veterinario" class="form-label">
                                        <?= $datos["tipo_servicio"] === "acicalamiento" ? "Peluquero responsable" : "Veterinario responsable" ?>
                                    </label>
                                    <select id="selector-veterinario" name="cedula_empleado" class="form-select" required>
                                        <option value="">
                                            Seleccioná un profesional
                                        </option>
                                        <?php foreach ($listaVeterinarios as $opcion): ?>
                                            <option value="<?= escaparPanel($opcion["cedula_empleado"]) ?>" <?= $datos["cedula_empleado"] === $opcion["cedula_empleado"] ? 'selected' : '' ?>>
                                                <?= escaparPanel($opcion["nombre"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="campo-precio-servicio" class="form-label">
                                        Precio sin IVA ($)
                                    </label>
                                    <input id="campo-precio-servicio" name="precio" class="form-control" type="number" min="0" max="99999999.99" step="0.01" value="<?= escaparPanel($datos["precio"]) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="campo-fecha-servicio" class="form-label">
                                        Fecha realizada
                                    </label>
                                    <input id="campo-fecha-servicio" name="fecha_realizacion" class="form-control" type="date" max="<?= date('Y-m-d') ?>" value="<?= escaparPanel($datos["fecha_realizacion"]) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="campo-duracion-servicio" class="form-label">
                                        Duración (minutos)
                                    </label>
                                    <input id="campo-duracion-servicio" name="duracion_minutos" class="form-control" type="number" min="0" max="999999999" step="1" value="<?= escaparPanel($datos["duracion_minutos"]) ?>" required>
                                </div>
                                <?php if ($datos["tipo_servicio"] !== "guarderia"): ?>
                                <div class="col-md-4"><label for="estado-servicio" class="form-label">Estado del servicio</label>
                                    <select id="estado-servicio" name="estado_servicio" class="form-select" required>
                                        <?php foreach (["En curso", "Finalizado"] as $estado): ?><option <?= $datos["estado_servicio"] === $estado ? 'selected' : '' ?>><?= escaparPanel($estado) ?></option><?php endforeach; ?>
                                    </select><p class="form-text">Solo los finalizados se pueden facturar.</p>
                                </div>
                                <?php else: ?><input type="hidden" name="estado_servicio" value="<?= escaparPanel($datos['estado_servicio']) ?>"><?php endif; ?>
                                <?php if ($datos["tipo_servicio"] === "consulta" || $datos["tipo_servicio"] === "cirugia"): ?>
                                        <?php $campoTipo = $datos["tipo_servicio"] === "consulta" ? "tipo_consulta" : "tipo_cirugia"; ?>
                                <div class="col-12">
                                    <label for="campo-tipo-especifico" class="form-label">
                                        <?= $campoTipo === "tipo_consulta" ? "Tipo de consulta" : "Tipo de cirugía" ?>
                                    </label>
                                    <input id="campo-tipo-especifico" name="<?= $campoTipo ?>" class="form-control" maxlength="<?= $campoTipo === 'tipo_consulta' ? 80 : 100 ?>" value="<?= escaparPanel($datos[$campoTipo]) ?>" required>
                                </div>
                                <?php elseif ($datos["tipo_servicio"] === "guarderia"): ?>
                                <div class="col-12">
                                    <h3 class="h6 mb-0">Estadía de <?= escaparPanel($nombreMascotaServicio) ?></h3>
                                </div>
                                        <?php foreach (["fecha_hora_ingreso" => "Ingreso", "fecha_hora_salida" => "Salida (opcional)", "estado_estadia" => "Estado de la estadía", "cantidad_animales" => "Cantidad de animales", "espacios_disponibles" => "Espacios disponibles"] as $campo => $etiqueta): ?>
                                <div class="col-md-6">
                                    <label for="campo-<?= $campo ?>" class="form-label">
                                        <?= $etiqueta ?>
                                    </label>
                                    <?php if ($campo === "estado_estadia"): ?>
                                        <select id="campo-estado_estadia" name="estado_estadia" class="form-select" required>
                                            <?php $estadosEstadia = ["En curso", "Finalizada"]; if ($datos[$campo] !== "" && !in_array($datos[$campo], $estadosEstadia, true)) { $estadosEstadia[] = $datos[$campo]; } ?>
                                            <?php foreach ($estadosEstadia as $estadoEstadia): ?>
                                                <option <?= $datos[$campo] === $estadoEstadia ? 'selected' : '' ?>><?= escaparPanel($estadoEstadia) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input id="campo-<?= $campo ?>" name="<?= $campo ?>" class="form-control" type="<?= strpos($campo, 'fecha_') === 0 ? 'datetime-local' : 'number' ?>" <?= $campo === 'fecha_hora_salida' ? '' : 'required' ?> <?= in_array($campo, ['cantidad_animales', 'espacios_disponibles'], true) ? 'min="0" max="999999999" step="1"' : '' ?> value="<?= escaparPanel(strpos($campo, 'fecha_') === 0 ? str_replace(' ', 'T', substr((string) $datos[$campo], 0, 16)) : $datos[$campo]) ?>">
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                    <?php else: ?>
                                <div class="col-12 form-check mb-3"><input id="campo-ansioso" name="ansioso" type="checkbox" value="1" class="form-check-input" <?= !empty($datos['ansioso']) ? 'checked' : '' ?>><label for="campo-ansioso" class="form-check-label">La mascota se muestra ansiosa</label></div>
<div class="col-md-6">
                                    <label for="campo-alergias-servicio" class="form-label">
                                        Alergias observadas (opcional)
                                    </label>
                                    <input id="campo-alergias-servicio" name="alergias_observadas" class="form-control" maxlength="200" value="<?= escaparPanel($datos["alergias_observadas"]) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="campo-descubrimientos" class="form-label">
                                        Descubrimientos (opcional)
                                    </label>
                                    <input id="campo-descubrimientos" name="descubrimientos" class="form-control" maxlength="255" value="<?= escaparPanel($datos["descubrimientos"]) ?>">
                                </div>
                            <?php endif; ?>
                            <div class="col-md-6">
                                <label for="campo-observacion-servicio" class="form-label">
                                    Observaciones (opcional)
                                </label>
                                <textarea id="campo-observacion-servicio" name="observacion" class="form-control" maxlength="255"><?= escaparPanel($datos["observacion"]) ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="campo-atenciones" class="form-label">
                                    Atenciones realizadas (opcional)
                                </label>
                                <textarea id="campo-atenciones" name="atenciones" class="form-control" maxlength="20000"><?= escaparPanel($datos["atenciones"]) ?></textarea>
                                <div class="form-text">
                                    Una atención por renglón. Quitarla de esta lista la elimina al guardar.
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                
</fieldset></form>
            <?php elseif ($datos["cedula_cliente"] !== "" && !$listaMascotas): ?>
                <p class="alert alert-info">
                    Este cliente no tiene mascotas registradas.
                    <a href="mascotas.php?nuevo=1&amp;cliente=<?= urlencode($datos["cedula_cliente"]) ?>">Agregar su mascota</a>
                </p>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                Cancelar
            </a>
            <?php if ($accion === "eliminar" || (isset($tiposServicio[$datos["tipo_servicio"]]) && $listaMascotas)): ?>
                <button class="btn <?= $accion === 'eliminar' ? 'btn-danger' : 'boton-sienra' ?>" type="submit" form="formulario-servicio">
                    <?= $accion === "eliminar" ? "Eliminar servicio" : ($esNuevo ? "Crear servicio" : "Guardar cambios") ?>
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
