<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<h3 class="h6 mb-3">
    Datos de la factura
</h3>
<div class="row g-3">
    <?php foreach (["nombre_veterinaria" => ["Establecimiento", "text", 100], "rut" => ["RUT", "text", 12], "fecha_factura" => ["Fecha", "date", 10], "hora" => ["Hora", "time", 5], "cuotas" => ["Cantidad de cuotas", "number", 9]] as $campo => $opciones): ?>
        <div class="col-md-6">
            <!-- El atributo for enlaza la etiqueta con el id del campo para identificar qué dato se solicita. -->
            <label for="campo-<?= $campo ?>" class="form-label">
                <?= $opciones[0] ?>
            </label>
            <input id="campo-<?= $campo ?>" class="form-control" name="<?= $campo ?>" type="<?= $opciones[1] ?>" maxlength="<?= $opciones[2] ?>" <?= $campo === 'cuotas' ? 'min="1" step="1"' : '' ?> value="<?= escaparPanel($campo === 'hora' ? substr($datos[$campo], 0, 5) : $datos[$campo]) ?>" required>
        </div>
    <?php endforeach; ?>
    <div class="col-md-6">
        <label for="campo-metodo_pago" class="form-label">
            Método de pago
        </label>
        <select id="campo-metodo_pago" name="metodo_pago" class="form-select" required>
            <option value="">
                Seleccioná una opción
            </option>
            <?php $metodosPago = ["Efectivo", "Tarjeta", "Transferencia", "Otro"]; if ($datos["metodo_pago"] !== "" && !in_array($datos["metodo_pago"], $metodosPago, true)) { $metodosPago[] = $datos["metodo_pago"]; } ?>
            <?php foreach ($metodosPago as $metodo): ?>
            <option <?= $datos["metodo_pago"] === $metodo ? 'selected' : '' ?>>
                <?= escaparPanel($metodo) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
</div>

<div class="mt-3"><label for="estado-pago" class="form-label">Estado del pago presencial</label><select id="estado-pago" name="estado_pago" class="form-select"><?php foreach (["Pendiente","Pagado","Registrado"] as $estadoPago): ?><option <?= ($datos['estado_pago'] ?? 'Pagado')===$estadoPago ? 'selected' : '' ?>><?= $estadoPago ?></option><?php endforeach; ?></select></div>
