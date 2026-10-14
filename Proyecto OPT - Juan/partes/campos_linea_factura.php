<?php
// Conserva la línea enviada si la validación encontró un error.
if ($_SERVER["REQUEST_METHOD"] === "POST" && $errorPanel !== "" && (int) ($_POST["id_detalle"] ?? 0) === (int) $lineaFormulario["id_detalle"]) {
    foreach (["sku_producto", "id_servicio", "cantidad", "detalle", "precio_unitario", "iva"] as $campoLinea) {
        $lineaFormulario[$campoLinea] = $_POST[$campoLinea] ?? "";
    }
}
$identificadorLinea = (int) $lineaFormulario["id_detalle"];
?>
<div class="row g-3">
    <div class="col-md-6">
        <label for="selector-producto-<?= $identificadorLinea ?>" class="form-label">
            Producto (dejá vacío si es un servicio)
        </label>
        <select id="selector-producto-<?= $identificadorLinea ?>" class="form-select" name="sku_producto">
            <option value="">
                Sin producto
            </option>
            <?php foreach ($listaProductos as $producto): ?>
                <option value="<?= escaparPanel($producto['sku']) ?>" <?= $lineaFormulario['sku_producto'] === $producto['sku'] ? 'selected' : '' ?>>
                    <?= escaparPanel($producto['nombre'] . ' · ' . $producto['sku']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label for="selector-servicio-<?= $identificadorLinea ?>" class="form-label">
            Servicio (dejá vacío si es un producto)
        </label>
        <select id="selector-servicio-<?= $identificadorLinea ?>" class="form-select" name="id_servicio">
            <option value="">
                Sin servicio
            </option>
            <?php foreach ($listaServicios as $servicio): ?>
                <option value="<?= (int) $servicio['id_servicio'] ?>" <?= (string) $lineaFormulario['id_servicio'] === (string) $servicio['id_servicio'] ? 'selected' : '' ?>>
                    <?= escaparPanel($servicio['etiqueta']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label for="campo-cantidad-<?= $identificadorLinea ?>" class="form-label">
            Cantidad
        </label>
        <input id="campo-cantidad-<?= $identificadorLinea ?>" class="form-control" type="number" name="cantidad" step="0.01" min="0.01" max="99999999.99" value="<?= escaparPanel($lineaFormulario['cantidad']) ?>" required>
    </div>
    <div class="col-md-3">
        <label for="campo-precio-<?= $identificadorLinea ?>" class="form-label">
            Precio unitario sin IVA
        </label>
        <input id="campo-precio-<?= $identificadorLinea ?>" class="form-control" type="number" name="precio_unitario" step="0.01" min="0" max="99999999.99" value="<?= escaparPanel($lineaFormulario['precio_unitario']) ?>" required>
    </div>
    <div class="col-md-3">
        <label for="campo-iva-<?= $identificadorLinea ?>" class="form-label">
            IVA (%)
        </label>
        <input id="campo-iva-<?= $identificadorLinea ?>" class="form-control" type="number" name="iva" step="0.01" min="0" max="100" value="<?= escaparPanel($lineaFormulario['iva']) ?>" required>
    </div>
    <div class="col-12">
        <label for="campo-detalle-<?= $identificadorLinea ?>" class="form-label">
            Descripción
        </label>
        <input id="campo-detalle-<?= $identificadorLinea ?>" class="form-control" name="detalle" maxlength="200" value="<?= escaparPanel($lineaFormulario['detalle']) ?>" required>
    </div>
</div>
