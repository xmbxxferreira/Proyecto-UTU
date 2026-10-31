<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php $identificadorLinea = (int) $lineaFormulario["id_detalle"]; ?>
<!-- El producto o servicio se eligió antes; PHP vuelve a validar su pertenencia. -->
<input type="hidden" name="sku_producto" value="<?= escaparPanel($lineaFormulario['sku_producto'] ?? '') ?>">
<input type="hidden" name="id_servicio" value="<?= escaparPanel($lineaFormulario['id_servicio'] ?? '') ?>">
<input type="hidden" name="tipo_linea" value="<?= escaparPanel($tipoLineaSeleccionada) ?>">
<div class="row g-3 mt-1">
    <div class="col-md-4">
        <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
        <label for="campo-cantidad-<?= $identificadorLinea ?>" class="form-label">
            Cantidad
        </label>
        <input id="campo-cantidad-<?= $identificadorLinea ?>" class="form-control" type="number" name="cantidad" step="0.01" min="0.01" max="99999999.99" value="<?= escaparPanel($lineaFormulario['cantidad']) ?>" <?= $tipoLineaSeleccionada === 'servicio' ? 'readonly' : '' ?> required>
    </div>
    <div class="col-md-4">
        <label for="campo-precio-<?= $identificadorLinea ?>" class="form-label">
            Precio unitario sin IVA ($)
        </label>
        <input id="campo-precio-<?= $identificadorLinea ?>" class="form-control" type="number" name="precio_unitario" min="0" max="99999999.9999" step="0.0001" value="<?= escaparPanel($lineaFormulario['precio_unitario']) ?>" required>
    </div>
    <div class="col-md-4">
        <label for="campo-iva-<?= $identificadorLinea ?>" class="form-label">
            IVA (%)
        </label>
        <input id="campo-iva-<?= $identificadorLinea ?>" class="form-control" type="number" name="iva" min="0" max="100" step="0.01" value="<?= escaparPanel($lineaFormulario['iva']) ?>" required aria-describedby="ayuda-iva-linea">
    </div>
    <div class="col-12">
        <label for="campo-detalle-<?= $identificadorLinea ?>" class="form-label">
            Descripción
        </label>
        <input id="campo-detalle-<?= $identificadorLinea ?>" class="form-control" name="detalle" maxlength="200" value="<?= escaparPanel($lineaFormulario['detalle']) ?>" required>
        <p class="form-text mb-0" id="ayuda-iva-linea">
            Revisá el precio propuesto e ingresá el IVA que corresponda; usá 0 si no aplica. Antes de guardar verás el importe calculado.
        </p>
    </div>
</div>

<!-- Cada detalle conserva el método y las cuotas que se declararon para esa línea. -->
<div class="row g-3 mt-1"><div class="col-md-6"><label for="pago-linea-<?= $identificadorLinea ?>" class="form-label">Método de pago de la línea</label><input id="pago-linea-<?= $identificadorLinea ?>" name="metodo_pago_linea" class="form-control" maxlength="30" value="<?= escaparPanel($lineaFormulario['metodo_pago'] ?? $datos['metodo_pago']) ?>" required></div><div class="col-md-6"><label for="cuotas-linea-<?= $identificadorLinea ?>" class="form-label">Cuotas de la línea</label><input id="cuotas-linea-<?= $identificadorLinea ?>" name="cuotas_linea" type="number" min="1" max="999999999" class="form-control" value="<?= (int)($lineaFormulario['cuotas'] ?? $datos['cuotas']) ?>" required></div></div>
