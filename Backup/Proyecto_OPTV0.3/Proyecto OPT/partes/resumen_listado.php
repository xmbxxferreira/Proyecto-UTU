<div class="resumen-listado-panel">
    <div>
        <h3>Resultados del listado</h3>
        <?php if ($textoBusqueda !== "" || ($rolSeleccionado ?? "") !== ""): ?>
            <p>Se muestran solamente los registros que coinciden con los filtros.</p>
        <?php endif; ?>
    </div>
    <span class="cantidad-listado-panel">
        <?= $cantidadRegistros ?>
        <?= $cantidadRegistros === 1 ? "registro" : "registros" ?>
    </span>
</div>
