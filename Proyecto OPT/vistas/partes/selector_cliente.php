<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<!-- Las sugerencias tienen un respaldo nativo si no se carga la búsqueda visual. -->
<input id="<?= escaparPanel($idCampoCliente) ?>" data-buscador="clientes" class="form-control" name="<?= escaparPanel($nombreCampoCliente) ?>" list="<?= escaparPanel($idCampoCliente) ?>-opciones" value="<?= escaparPanel($valorClienteSelector) ?>" placeholder="Escribí la cédula o buscá un nombre" pattern="[0-9]{7,8}"  autocomplete="off" required>
<datalist id="<?= escaparPanel($idCampoCliente) ?>-opciones">
    <?php foreach ($opcionesClientes as $clienteOpcion): ?>
        <option value="<?= escaparPanel($clienteOpcion['cedula_cliente']) ?>" label="<?= escaparPanel($clienteOpcion['nombre'] . ' ' . ($clienteOpcion['apellido'] ?? '')) ?>"></option>
    <?php endforeach; ?>
</datalist>
<?php foreach ($opcionesClientes as $clienteOpcion): ?>
    <?php if ($clienteOpcion["cedula_cliente"] === $valorClienteSelector): ?>
        <p class="form-text mb-0">
            <?= escaparPanel($clienteOpcion["nombre"] . " " . ($clienteOpcion["apellido"] ?? "")) ?>
        </p>
    <?php endif; ?>
<?php endforeach; ?>
