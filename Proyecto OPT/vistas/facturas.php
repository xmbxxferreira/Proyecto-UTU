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
    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
    <form method="get" class="bloque-filtros-panel d-flex flex-wrap gap-2 align-items-end">
        <div class="flex-grow-1">
            <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
            <label for="campo-buscar-factura" class="form-label">
                Buscar factura o cliente
            </label>
            <input id="campo-buscar-factura" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Número, cliente o fecha">
        </div>
        <button class="btn boton-sienra" type="submit">
            Buscar
        </button>
        <a class="btn boton-borde-sienra" href="facturas.php">
            Limpiar
        </a>
    </form>
    <?php require __DIR__ . "/partes/resumen_listado.php"; ?>
    <!-- Bootstrap permite desplazar la tabla si el ancho de la pantalla no alcanza; los datos se mantienen completos. -->
    <div class="table-responsive contenedor-tabla-panel" role="region" aria-label="Listado de facturas">
        <!-- Las filas provienen de una lista preparada; mostrar el listado no debe modificar los registros. -->
        <table class="table tabla-usuarios table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>
                        Factura
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Fecha
                    </th>
                    <th>
                        Pago
                    </th>
                    <th>
                        Total
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaFacturas): ?>
                    <tr>
                        <td colspan="6">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($listaFacturas as $fila): ?>
                    <tr>
                        <td>
                            <?= (int) $fila["num_factura"] ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila["cliente"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila["fecha_factura"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila["metodo_pago"]) ?>
                        </td>
                        <td>
                            $ <?= number_format((float) $fila["total"], 2, ",", ".") ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="facturas.php?editar=<?= (int) $fila["num_factura"] ?>">
                                    Ver factura
                                </a>
                                <?php if (puedePanel("eliminar")): ?><a class="btn btn-sm btn-outline-danger" href="facturas.php?eliminar=<?= (int) $fila["num_factura"] ?>">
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
<?php if ($hayVentanaPanel): ?>
    <!-- La ventana muestra una acción concreta y conserva el listado detrás; guardar o eliminar requiere enviar el formulario. -->
    <div class="modal show d-block" <?= $confirmacionEliminarPanel !== null ? 'inert' : '' ?> role="dialog" aria-modal="true" aria-labelledby="titulo-factura">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="titulo-factura" class="modal-title">
                        <?= $accion === "eliminar_factura" ? "Eliminar factura" : ($esNuevo ? "Crear factura" : "Factura " . $numeroFactura) ?>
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
                    <?php if ($accion === "eliminar_factura"): ?>
                        <?php require __DIR__ . "/partes/resumen_eliminar.php"; ?>
                        <p>
                            Se dará de baja la factura conservando sus líneas y su historial. Se reintegrará el stock que se haya descontado.
                        </p>
                        <form method="post" action="facturas.php" id="formulario-baja-factura">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                            <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                            <input type="hidden" name="num_factura" value="<?= $numeroFactura ?>">
                            <input type="hidden" name="accion" value="eliminar_factura">
                            <input type="hidden" name="confirmar" value="si">
                        
</fieldset></form>
                        <?php elseif ($vistaPreviaFactura || $vistaPreviaLinea): ?>
                        <?php require __DIR__ . "/partes/vista_previa_factura.php"; ?>
                    <?php elseif ($esNuevo || $editarLinea): ?>
                        <!-- PHP carga las opciones después de elegir cliente y tipo. -->
                        <form method="get" action="facturas.php" class="border rounded p-3 mb-3">
                            <input type="hidden" name="<?= $esNuevo ? 'nuevo' : 'editar' ?>" value="<?= $esNuevo ? 1 : $numeroFactura ?>">
                            <?php if (!$esNuevo): ?>
                                <input type="hidden" name="linea" value="<?= $idLineaVista ?>">
                            <?php endif; ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="selector-cliente-factura" class="form-label">
                                        Cliente
                                    </label>
                                    <?php if ($esNuevo): ?>
                                        <?php $idCampoCliente = "selector-cliente-factura"; $nombreCampoCliente = "cliente"; $valorClienteSelector = $datos["cedula_cliente"]; $opcionesClientes = $listaClientes; ?>
                                        <?php require __DIR__ . "/partes/selector_cliente.php"; ?>
                                    <?php else: ?>
                                        <p>
                                            <?= escaparPanel($nombreClienteFactura) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <label for="selector-tipo-linea" class="form-label">
                                        ¿Qué vas a facturar?
                                    </label>
                                    <select id="selector-tipo-linea" class="form-select" name="tipo_linea" required>
                                        <option value="">
                                            Seleccioná el tipo
                                        </option>
                                        <option value="producto" <?= $tipoLineaSeleccionada === "producto" ? 'selected' : '' ?>>
                                            Producto
                                        </option>
                                        <option value="servicio" <?= $tipoLineaSeleccionada === "servicio" ? 'selected' : '' ?>>
                                            Servicio realizado
                                        </option>
                                    </select>
                                </div>
                                <?php if ($datos["cedula_cliente"] !== "" && in_array($tipoLineaSeleccionada, ["producto", "servicio"], true)): ?>
                                    <div class="col-12">
                                        <label for="selector-elemento-factura" class="form-label">
                                            <?= $tipoLineaSeleccionada === "producto" ? "Producto" : "Servicio sin facturar de este cliente" ?>
                                        </label>
                                        <select id="selector-elemento-factura" class="form-select" name="<?= $tipoLineaSeleccionada === 'producto' ? 'producto' : 'servicio' ?>">
                                            <option value="">
                                                Seleccioná una opción
                                            </option>
                                            <?php foreach ($tipoLineaSeleccionada === "producto" ? $listaProductos : $listaServicios as $elemento): ?>
                                                <?php $valorElemento = (string) ($elemento["sku"] ?? $elemento["id_servicio"]); ?>
                                            <option value="<?= escaparPanel($valorElemento) ?>" <?= $valorElemento === (string) ($tipoLineaSeleccionada === "producto" ? $lineaFormulario["sku_producto"] : $lineaFormulario["id_servicio"]) ? 'selected' : '' ?>>
                                                <?= escaparPanel($elemento["nombre"] ?? $elemento["etiqueta"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($tipoLineaSeleccionada === "servicio" && !$listaServicios): ?>
                                        <p class="form-text">
                                            No hay servicios finalizados pendientes de facturar para este cliente.
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <button class="btn boton-borde-sienra mt-3" type="submit">
                            <?= $tipoLineaSeleccionada === "" ? "Continuar" : "Usar selección" ?>
                        </button>
                        <p class="form-text mb-0">
                            Usá esta selección antes de completar los importes. Cambiarla reinicia los datos de la línea.
                        </p>
                    </form>
                    <?php if ($hayElementoFactura && $datos["cedula_cliente"] !== ""): ?>
                        <form method="post" action="facturas.php">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                            <input type="hidden" name="num_factura" value="<?= $numeroFactura ?>">
                            <input type="hidden" name="id_detalle" value="<?= (int) $lineaFormulario["id_detalle"] ?>">
                            <input type="hidden" name="cedula_cliente" value="<?= escaparPanel($datos["cedula_cliente"]) ?>">
                            <input type="hidden" name="accion" value="<?= $esNuevo ? 'previsualizar_factura' : 'previsualizar_linea' ?>">
                            <?php if ($esNuevo): require __DIR__ . "/partes/datos_generales_factura.php"; endif; ?>
                                <?php require __DIR__ . "/partes/campos_linea_factura.php"; ?>
                            <button class="btn boton-sienra mt-3" type="submit">
                                Revisar importe antes de guardar
                            </button>
                        
</fieldset></form>
                        <?php endif; ?>
                    <?php elseif ($modificarDatosFactura): ?>
                        <form action="facturas.php" method="post">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                            <input type="hidden" name="num_factura" value="<?= $numeroFactura ?>">
                            <input type="hidden" name="accion" value="guardar_factura">
                            <?php if ($tieneServiciosFactura): ?>
                                <input type="hidden" name="cedula_cliente" value="<?= escaparPanel($datos["cedula_cliente"]) ?>">
                                <p>
                                    Cliente: <?= escaparPanel($nombreClienteFactura) ?>. Se conserva porque hay servicios asociados.
                                </p>
                            <?php else: ?>
                                <label class="form-label" for="selector-cliente-datos">
                                    Cliente
                                </label>
                                <?php $idCampoCliente = "selector-cliente-datos"; $nombreCampoCliente = "cedula_cliente"; $valorClienteSelector = $datos["cedula_cliente"]; $opcionesClientes = $listaClientes; ?>
                                <?php require __DIR__ . "/partes/selector_cliente.php"; ?>
                                <?php endif; ?>
                            <?php require __DIR__ . "/partes/datos_generales_factura.php"; ?>
                                <button class="btn boton-sienra mt-3" type="submit">
                                    Guardar cambios
                                </button>
                            
</fieldset></form>
                        <?php else: ?>
                            <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
                                <div>
                                    <h3 class="h5">
                                        <?= escaparPanel($nombreClienteFactura) ?>
                                    </h3>
                                    <p class="mb-1">
                                        <?= escaparPanel($datos["nombre_veterinaria"]) ?>
                                    · RUT <?= escaparPanel($datos["rut"]) ?>
                                    </p>
                                    <p class="mb-1">
                                        <?= escaparPanel($datos["fecha_factura"]) ?>
                                    · <?= escaparPanel(substr($datos["hora"], 0, 5)) ?> · <?= escaparPanel($datos["metodo_pago"]) ?> · Cuotas: <?= (int) $datos["cuotas"] ?>
                                    </p>
                                </div>
                                <strong class="fs-3">
                                    Total $ <?= number_format($totalFactura, 2, ",", ".") ?>
                                </strong>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <a class="btn boton-sienra" href="facturas.php?editar=<?= $numeroFactura ?>&amp;linea=0">
                                    Agregar línea
                                </a>
                                <a class="btn boton-borde-sienra" href="facturas.php?editar=<?= $numeroFactura ?>&amp;datos=1">
                                    Modificar datos generales
                                </a>
                            </div>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th>
                                                Descripción
                                            </th>
                                            <th>
                                                Cantidad
                                            </th>
                                            <th>
                                                Precio sin IVA
                                            </th>
                                            <th>
                                                IVA
                                            </th>
                                            <th>
                                                Importe
                                            </th>
                                            <th>
                                                Acciones
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($lineas as $lineaGuardada): ?>
                                            <tr>
                                                <td>
                                                    <?= escaparPanel($lineaGuardada["detalle"]) ?>
                                                </td>
                                                <td>
                                                    <?= escaparPanel($lineaGuardada["cantidad"]) ?>
                                                </td>
                                                <td>
                                                    $ <?= number_format((float) $lineaGuardada["precio_unitario"], 2, ",", ".") ?>
                                                </td>
                                                <td>
                                                    <?= escaparPanel($lineaGuardada["iva"]) ?>
                                                %
                                                </td>
                                                <td>
                                                    $ <?= number_format((float) $lineaGuardada["total_linea"], 2, ",", ".") ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <a class="btn btn-sm boton-borde-sienra" href="facturas.php?editar=<?= $numeroFactura ?>&amp;linea=<?= (int) $lineaGuardada["id_detalle"] ?>">
                                                            <?= puedePanel("modificar") ? "Modificar" : "Ver" ?>
                                                        </a>
                                                        <?php if (count($lineas) > 1): ?>
                                                            <form method="post" action="facturas.php">
<fieldset class="border-0 p-0 m-0 w-100" <?= $soloLecturaPanel ? 'disabled' : '' ?>>

                                                                <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                                                                <input type="hidden" name="num_factura" value="<?= $numeroFactura ?>">
                                                                <input type="hidden" name="id_detalle" value="<?= (int) $lineaGuardada["id_detalle"] ?>">
                                                                <button class="btn btn-sm btn-outline-danger" type="submit" name="accion" value="eliminar_linea">
                                                                    Eliminar línea
                                                                </button>
                                                            
</fieldset></form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (count($lineas) === 1): ?>
                                <p class="form-text">
                                    La factura debe conservar al menos una línea. Para una baja completa usá Eliminar desde el listado.
                                </p>
                            <?php endif; ?>
                            <p class="form-text">
                                El stock se descuenta de los lotes disponibles. Las modificaciones y las bajas reintegran las cantidades que corresponden.
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <?php if ($hayFactura && $accion !== "eliminar_factura" && ($editarLinea || $modificarDatosFactura || $vistaPreviaLinea)): ?>
                            <a class="btn boton-borde-sienra" href="facturas.php?editar=<?= $numeroFactura ?>">
                                Volver a la factura
                            </a>
                        <?php endif; ?>
                        <a class="btn boton-borde-sienra" href="<?= escaparPanel(enlaceRegresoPanel()) ?>">
                            <?= $esNuevo || $accion === "eliminar_factura" ? "Cancelar" : "Cerrar" ?>
                        </a>
                        <?php if ($accion === "eliminar_factura"): ?>
                            <button class="btn btn-danger" type="submit" form="formulario-baja-factura">
                                Eliminar factura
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
