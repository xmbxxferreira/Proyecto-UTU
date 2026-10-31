<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<?php require __DIR__ . "/partes/encabezado_panel.php"; ?>
<div class="acciones-inicio-panel mb-3">

        <nav class="d-flex flex-wrap gap-2" aria-label="Acciones rápidas">
            <?php foreach (["agregar_usuario.php"=>"Agregar cliente", "mascotas.php?nuevo=1"=>"Agregar mascota", "citas.php?nuevo=1"=>"Agendar cita", "facturas.php?nuevo=1"=>"Crear factura", "vacunaciones.php?nuevo=1"=>"Registrar vacunación", "servicios.php?nuevo=1"=>"Registrar servicio"] as $url=>$etiqueta): ?>
                <?php $seccionRapida=["agregar_usuario.php"=>"usuarios","mascotas.php?nuevo=1"=>"mascotas","citas.php?nuevo=1"=>"citas","facturas.php?nuevo=1"=>"facturas","vacunaciones.php?nuevo=1"=>"vacunaciones","servicios.php?nuevo=1"=>"servicios"][$url]; ?>
                <?php if (tienePermiso($rolPanel,$seccionRapida,"crear")): ?><a class="btn boton-borde-sienra" href="<?= escaparPanel($url) ?>"><?= escaparPanel($etiqueta) ?></a><?php endif; ?>
            <?php endforeach; ?>
        </nav>

</div>
<div class="row g-4 mb-4">
    <section class="col-12" aria-labelledby="titulo-hoy">
        <div class="tarjeta-interna h-100">
            <h2 id="titulo-hoy">Datos de hoy <small class="fecha-resumen"><?= date('d/m/Y') ?></small></h2>
            <p class="text-muted">Registros agregados hoy.</p>
            <div class="resumen-contadores">
                <?php foreach ($indicadores as $dato): ?><a href="<?= escaparPanel($dato[2]) ?>"><span><?= $dato[0] ?></span><strong><?= $dato[4] ?></strong></a><?php endforeach; ?>
            </div>
        </div>
    </section>

</div>
<div class="row g-4">
<?php foreach ($agendasSectores as $agendaSector): ?>
<div class="col-12 col-lg-6">
<section class="tarjeta-interna mb-4 h-100" aria-label="<?= escaparPanel($agendaSector['nombre']) ?>">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div><h2><?= escaparPanel($agendaSector['nombre']) ?></h2>
            <p><?= escaparPanel($agendaSector['horario']) ?></p>
            <p class="mb-0 text-muted"><?= date('d/m/Y') ?> · <?= $agendaSector['cantidad'] ?> citas</p>
        </div>
    </div>
    <!-- Bootstrap permite desplazar la tabla si el ancho de la pantalla no alcanza; los datos se mantienen completos. -->
    <div class="table-responsive agenda-hoy-tabla"><table class="table align-middle mb-0">
        <caption class="visually-hidden">Citas de <?= escaparPanel($agendaSector['nombre']) ?></caption>
        <thead><tr><th>Hora</th><th>Cliente</th><th>Mascota</th><th>Motivo</th><th>Estado</th><th>Atención</th></tr></thead><tbody>
        <?php foreach ($agendaSector['filas'] as $hora=>$citas): ?>
            <?php if (!$citas): ?><tr class="hora-sin-cita"><td><?= $hora ?></td><td colspan="5">Sin citas con inicio a esta hora</td></tr><?php endif; ?>
            <?php foreach ($citas as $cita): ?><tr>
                <td><?= escaparPanel($hora) ?></td><td><?= escaparPanel($cita['cliente']) ?></td><td><?= escaparPanel($cita['mascota']) ?></td><td><?= escaparPanel($cita['motivo']) ?></td>
                <td><?= escaparPanel($cita['estatus']) ?></td><td>
                    <?php if ($cita['id_servicio']): ?><a href="servicios.php?editar=<?= (int)$cita['id_servicio'] ?>"><?= escaparPanel($cita['estado_servicio']) ?></a>
                    <?php elseif ($cita['estatus'] === 'Pendiente'): ?><a href="servicios.php?nuevo=1&amp;cita=<?= (int)$cita['id_cita'] ?>">Registrar servicio</a><?php else: ?>—<?php endif; ?>
                </td>
            </tr><?php endforeach; ?>
        <?php endforeach; ?>
        <?php if (!$agendaSector['filas']): ?><tr><td colspan="6">Sin atención programada para hoy.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
</div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>

