<?php foreach ($advertenciasPanel as $advertencia): ?>
    <div class="alert alert-warning" role="status">
        <strong>Atención:</strong> <?= escaparPanel($advertencia) ?>
    </div>
<?php endforeach; ?>
