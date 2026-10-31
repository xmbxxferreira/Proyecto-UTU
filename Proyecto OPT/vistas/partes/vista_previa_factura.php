<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<section class="border rounded p-3" aria-labelledby="titulo-vista-previa">
    <h3 id="titulo-vista-previa" class="h5">
        Revisá antes de guardar
    </h3>
    <p class="alert alert-info">
        Esta vista previa todavía no guardó cambios.
    </p>
    <p>
        <strong>
            Cliente:
        </strong>
        <?= escaparPanel($nombreClienteFactura) ?>
    </p>
    <p>
        <strong>
            Descripción:
        </strong>
        <?= escaparPanel($lineaFormulario["detalle"]) ?>
    </p>
    <p>
        Cantidad: <?= escaparPanel($lineaFormulario["cantidad"]) ?> · Precio sin IVA: $ <?= escaparPanel($lineaFormulario["precio_unitario"]) ?> · IVA: <?= escaparPanel($lineaFormulario["iva"]) ?>%
    </p>
    <?php if ($esNuevo): ?>
        <p>
            Fecha: <?= escaparPanel($datos["fecha_factura"]) ?> · Pago: <?= escaparPanel($datos["metodo_pago"]) ?> · Cuotas: <?= escaparPanel($datos["cuotas"]) ?>
        </p>
    <?php endif; ?>
    <p class="fs-4 fw-bold">
        Importe de la línea: $ <?= number_format((float) $lineaFormulario["total_linea"], 2, ",", ".") ?>
    </p>
    <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
    <form action="facturas.php" method="post" class="d-flex flex-wrap gap-2">
        <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
        <input type="hidden" name="num_factura" value="<?= $numeroFactura ?>">
        <input type="hidden" name="id_detalle" value="<?= (int) $lineaFormulario['id_detalle'] ?>">
        <?php foreach (["cedula_cliente", "nombre_veterinaria", "fecha_factura", "rut", "hora", "metodo_pago", "cuotas", "estado_pago"] as $campo): ?>
            <input type="hidden" name="<?= $campo ?>" value="<?= escaparPanel($datos[$campo]) ?>">
            <?php endforeach; ?>
        <?php foreach (["sku_producto", "id_servicio", "cantidad", "detalle", "precio_unitario", "iva"] as $campo): ?>
            <input type="hidden" name="<?= $campo ?>" value="<?= escaparPanel($lineaFormulario[$campo] ?? '') ?>">
        <?php endforeach; ?>
        <input type="hidden" name="metodo_pago_linea" value="<?= escaparPanel($lineaFormulario['metodo_pago'] ?? $datos['metodo_pago']) ?>">
        <input type="hidden" name="cuotas_linea" value="<?= escaparPanel($lineaFormulario['cuotas'] ?? $datos['cuotas']) ?>">
        <button class="btn boton-borde-sienra" type="submit" name="accion" value="<?= $esNuevo ? 'preparar_factura' : 'preparar_linea' ?>">
            Volver a editar
        </button>
        <button class="btn boton-sienra" type="submit" name="accion" value="<?= $esNuevo ? 'agregar_factura' : 'guardar_linea' ?>">
            <?= $esNuevo ? "Confirmar creación de factura" : "Confirmar línea" ?>
        </button>
    </form>
</section>
