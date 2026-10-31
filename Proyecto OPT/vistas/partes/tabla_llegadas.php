<?php
// Este fragmento se usa al abrir la página y al consultar cambios automáticamente.
// Los nombres se escapan también al responder el sondeo, igual que en la vista completa.
if (!defined("ACCESO_APLICACION")) exit;
?>
<div class="row g-3 mb-3">
    <div class="col-md-5"><strong>Pacientes esperando:</strong> <?= (int)$resumenEspera["esperando"] ?></div>
    <div class="col-md-7"><strong>Promedio de espera de hoy:</strong>
        <?php if ($resumenEspera["promedio_minutos"]===null): ?>Todavía sin mediciones.
        <?php else: ?><?= escaparPanel(number_format($resumenEspera["promedio_minutos"],1,",",".")) ?> min (<?= (int)$resumenEspera["medidas"] ?> atenciones).
        <?php endif; ?>
    </div>
</div>
<p class="small text-muted">El promedio mide el tiempo desde la llegada hasta el inicio de la atención. Cada profesional consulta sus pacientes.</p>
<div class="table-responsive"><table class="table align-middle" id="tabla-llegadas"><caption>Llegadas y citas del <?= date("d/m/Y") ?></caption>
<thead><tr><th>Llegada</th><th>Turno</th><th>Cliente y mascota</th><th>Profesional</th><th>Estado</th><th>Espera</th><th>Acción</th></tr></thead><tbody>
<?php foreach ($citas as $cita): ?><tr>
<td><?= escaparPanel($cita["hora_llegada"] ?? "Sin llegada") ?></td>
<td><?= escaparPanel($cita["origen"]==="Sin turno" ? "Sin reserva" : substr($cita["hora"],0,5)) ?></td>
<td><?= escaparPanel($cita["cliente"]) ?><br><?= escaparPanel($cita["mascota"]) ?></td>
<td><?= escaparPanel($cita["profesional"] ?? "Sin asignar") ?></td><td><?= escaparPanel($cita["estado_atencion"]) ?></td>
<td><?= escaparPanel($cita["hora_llegada"]===null ? "—" : textoEspera($cita["espera_segundos"])) ?></td><td>
<?php if (!$cita["hora_llegada"] && $cita["estatus"]==="Pendiente" && puedePanel("crear")): ?>
<!-- El contenedor relativo mantiene la etiqueta accesible dentro de la tabla desplazable. -->
<form method="post" class="d-flex gap-2 flex-wrap position-relative" data-cita="<?= (int)$cita["id_cita"] ?>">
    <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>"><input type="hidden" name="accion" value="registrar_llegada"><input type="hidden" name="id_cita" value="<?= (int)$cita["id_cita"] ?>">
    <label class="visually-hidden" for="prof-<?= (int)$cita["id_cita"] ?>">Profesional responsable</label>
    <select id="prof-<?= (int)$cita["id_cita"] ?>" name="profesional" class="form-select w-auto" required><option value="">Profesional</option>
    <?php foreach ($profesionales as $profesional): ?><option value="<?= escaparPanel($profesional["cedula_empleado"]) ?>"><?= escaparPanel($profesional["nombre"]." · ".$profesional["cargo"]) ?></option><?php endforeach; ?></select>
    <button class="btn boton-sienra">Registrar llegada</button>
</form>
<?php elseif ($cita["estado_atencion"]==="Esperando" && puedePanel("modificar")): ?>
<form method="post"><input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>"><input type="hidden" name="accion" value="iniciar_atencion"><input type="hidden" name="id_cita" value="<?= (int)$cita["id_cita"] ?>"><button class="btn boton-sienra">Iniciar atención</button></form>
<?php elseif ($cita["hora_llegada"] && $cita["estatus"]==="Pendiente" && tienePermiso($rolPanel,"servicios","crear")): ?>
<a class="btn boton-borde-sienra" href="servicios.php?nuevo=1&amp;cita=<?= (int)$cita["id_cita"] ?>">Registrar servicio</a>
<?php else: ?><?= escaparPanel($cita["estatus"]) ?><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$citas): ?><tr><td colspan="7">No hay atenciones para mostrar.</td></tr><?php endif; ?>
</tbody></table></div>
