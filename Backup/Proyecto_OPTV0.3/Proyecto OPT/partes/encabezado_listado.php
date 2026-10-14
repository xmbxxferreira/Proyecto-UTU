<!-- La consulta, el listado y el alta tienen espacios separados. -->
<div class="encabezado-listado-panel">
    <div>
        <span class="etiqueta-panel">Listado</span>
        <h2><?= escaparPanel($datosSeccionPanel["nombre"]) ?></h2>
        <p><?= escaparPanel($datosSeccionPanel["descripcion"]) ?></p>
    </div>
    <?php if ($datosSeccionPanel["alta"] !== ""): ?>
        <a id="boton-agregar-<?= escaparPanel($seccionPanel) ?>" class="btn boton-sienra" href="<?= escaparPanel($datosSeccionPanel['alta']) ?>">
            <span aria-hidden="true">+</span>
            <?= escaparPanel($datosSeccionPanel["boton"]) ?>
        </a>
    <?php endif; ?>
</div>
