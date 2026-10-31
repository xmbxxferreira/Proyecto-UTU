<?php
// El domicilio y el barrio anteriores se conservan; las dos calles son datos independientes.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
?>
<div class="row g-3 mb-3">
    <?php foreach (["calle1" => "Calle 1", "calle2" => "Calle 2 o esquina"] as $campo => $etiqueta): ?>
    <div class="col-md-6">
        <label for="campo-<?= $campo ?>" class="form-label"><?= $etiqueta ?></label>
        <input id="campo-<?= $campo ?>" name="<?= $campo ?>" class="form-control" maxlength="120" value="<?= htmlspecialchars($callesFormulario[$campo] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <?php endforeach; ?>
</div>
