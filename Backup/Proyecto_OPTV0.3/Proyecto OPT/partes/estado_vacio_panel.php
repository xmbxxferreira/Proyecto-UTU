<div class="estado-vacio">
    <?php if ($textoBusqueda !== "" || ($rolSeleccionado ?? "") !== ""): ?>
        <strong>No hay resultados para esta búsqueda</strong>
        <span>Probá con otros datos o limpiá los filtros.</span>
        <a class="btn btn-sm boton-borde-sienra mt-3" href="<?= escaparPanel($datosSeccionPanel['pagina']) ?>">Limpiar filtros</a>
    <?php else: ?>
        <strong>Todavía no hay registros en este listado</strong>
        <span><?= $seccionPanel === "historias" ? "Primero registrá una mascota para abrir su historia clínica." : "Usá el botón de agregar para registrar el primero." ?></span>
    <?php endif; ?>
</div>
