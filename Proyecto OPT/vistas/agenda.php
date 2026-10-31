<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8">
    <?php require __DIR__ . "/partes/meta_actividad.php"; ?><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Agendar horario | Clínica Veterinaria Sienra</title>
<link href="assets/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/css/styles.css"></head>
<body class="pagina-panel pagina-agenda">
<header class="encabezado-panel"><div class="contenedor-encabezado-panel">
    <?php require __DIR__ . "/partes/marca_y_panel.php"; ?>
    <div class="acciones-encabezado-panel ms-auto">
    <?php if ($sesionActiva): ?><?php $contextoCuenta="agenda"; require __DIR__ . "/partes/acciones_cuenta.php"; ?><?php endif; ?>
    <?php if (!$sesionActiva): ?><a class="btn boton-borde-sienra" href="index.php">Inicio</a><?php endif; ?>
</div>
</div></header>
<main class="contenido-panel" id="contenido-panel">


    <div class="encabezado-contenido-panel"><h1>Agendar horario</h1><p>Elegí el servicio y la fecha. Después seleccioná una hora para completar la reserva.</p></div>
    <?php if ($mensaje): ?><div class="alert alert-<?= esc($mensaje[0]) ?>" role="status"><?= esc($mensaje[1]) ?></div><?php endif; ?>
    <?php if ($esPersonal): ?><p class="aviso-administrador">Las reservas personales están disponibles para clientes. Administrá las citas desde el panel.</p><?php endif; ?>
    <section class="tarjeta-interna mb-4" id="reservar">
        <!-- El action conserva la dirección pública del formulario; esa entrada carga la lógica correspondiente. -->
        <form method="get" action="agenda.php#reservar" id="filtro-agenda" class="row g-3 align-items-end">
            <!-- Cambiar servicio o fecha conserva el filtro de la lista de visitas. -->
            <?php if ($idMascotaCitas): ?><input type="hidden" name="mascota_citas" value="<?= (int)$idMascotaCitas ?>"><?php endif; ?>

            <div class="col-md-5"><label class="form-label" for="f-servicio">Servicio</label>
                <select id="f-servicio" name="servicio" class="form-select" required><option value="">Elegí un servicio</option>
                <?php foreach ($serviciosOnline as $s): ?><option value="<?= (int)$s['id_tipo_servicio'] ?>" <?= $servicioElegido && $servicioElegido['id_tipo_servicio']==$s['id_tipo_servicio'] ? 'selected' : '' ?>><?= esc($s['nombre'].' · '.agendaDuracion((int)$s['duracion_minutos'])) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label" for="f-fecha">Fecha</label><input id="f-fecha" class="form-control" name="fecha" type="date" min="<?= $hoy ?>" max="<?= $limite ?>" value="<?= esc($fechaOk ? $fechaElegida : $hoy) ?>" required></div>
            <div class="col-md-3 d-grid"><button class="btn boton-borde-sienra">Ver horarios</button></div><p class="form-text mb-0">Las cirugías se coordinan directamente con la clínica, previa evaluación veterinaria.</p>

        </form>
    </section>
    <?php if ($avisoFecha): ?><div class="alert alert-info"><?= esc($avisoFecha) ?></div><?php endif; ?>
    <?php if ($servicioElegido && $fechaOk): ?>
    <div class="row g-4 mb-4">
        <section class="col-lg-7"><div class="tarjeta-interna h-100"><h2><?= $servicioElegido["recurso"] === "peluqueria" ? "Horarios de peluquería" : "Horarios de atención veterinaria" ?></h2>
            <p><?= esc($servicioElegido['nombre']) ?> · <?= date('d/m/Y',strtotime($fechaElegida)) ?> · <?= agendaDuracion((int)$servicioElegido['duracion_minutos']) ?></p>
            <div class="bloques-horarios">
                <?php foreach ($bloquesHorarios as $bloqueHorario): ?>
                <button type="button" class="bloque-horario" data-hora="<?= esc($bloqueHorario['hora']) ?>" <?= !$bloqueHorario['tieneDisponible'] ? 'disabled' : '' ?> aria-pressed="false"><strong><?= esc($bloqueHorario['hora']) ?></strong><span><?= $bloqueHorario['tieneDisponible'] ? 'Disponible' : 'No disponible' ?></span></button>
                <?php endforeach; ?>
            </div>
        </div></section>
        <section class="col-lg-5"><div class="tarjeta-interna h-100"><h2>Tu reserva</h2>
            <p id="resumen-hora" class="text-muted" aria-live="polite">Seleccioná un bloque horario.</p>
            <?php if ($datosCliente && !$vacia): ?>
            <form method="post" action="agenda.php" id="form-reserva" class="row g-3">
                <!-- Este token permite comprobar en PHP que el formulario corresponde a la sesión que lo abrió. -->
                <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="reservar">

                <input type="hidden" name="servicio" value="<?= (int)$servicioElegido['id_tipo_servicio'] ?>"><input type="hidden" name="fecha" value="<?= esc($fechaElegida) ?>"><input type="hidden" id="hora-reserva" name="hora">
                <div class="col-12"><label for="reserva-cliente" class="form-label">Cliente</label><input id="reserva-cliente" class="form-control" readonly value="<?= esc($datosCliente['nombre'].' '.$datosCliente['apellido'].' · '.$datosCliente['cedula']) ?>"></div>
                <div class="col-12"><label for="reserva-correo" class="form-label">Correo</label><input id="reserva-correo" class="form-control" readonly value="<?= esc($datosCliente['correo']) ?>"></div>
                <div class="col-12"><label for="r-mascota" class="form-label">Mascota</label><select id="r-mascota" name="id_mascota" class="form-select" required><?php foreach($mascotas as $m): ?><option value="<?= (int)$m['id_mascota'] ?>"><?= esc($m['nombre'].' · '.$m['tipo']) ?></option><?php endforeach; ?></select><p class="form-text">Solo podés reservar para mascotas de esta cuenta.</p><a class="small" href="#registrar-mascota">Mi mascota no está registrada: agregar una nueva</a></div>
                <div class="col-12"><label for="r-motivo" class="form-label">Motivo de la visita</label><textarea id="r-motivo" name="motivo" class="form-control" maxlength="150" rows="3" placeholder="Contanos brevemente por qué viene tu mascota"></textarea></div>
                <div class="col-12 d-grid"><button class="btn boton-sienra" id="confirmar-reserva" disabled>Confirmar reserva</button></div>
            </form>
            <?php elseif (!$sesionActiva): ?><p><a href="login.php">Ingresá a tu cuenta</a> para elegir tu mascota y reservar.</p>
            <?php elseif ($esPersonal): ?><p>La reserva online está disponible para clientes. Podés consultar la disponibilidad y gestionar citas desde el panel.</p>
            <?php else: ?><p>No tenés mascotas registradas en esta cuenta. <a href="#registrar-mascota">Registrar una nueva mascota</a>.</p><?php endif; ?>
        </div></section>
    </div>
    <?php endif; ?>
    <?php if ($esCliente && $avisosAgenda): ?>
    <details class="tarjeta-interna mb-4" id="avisos-agenda">
        <summary>Recordatorios y cambios de tus citas</summary>
        <div class="lista-recordatorios-agenda">
        <?php foreach ($avisosAgenda as $aviso): ?>
        <article class="recordatorio-agenda <?= $aviso['leida'] ? 'recordatorio-leido' : '' ?>">
            <h3 class="h6"><?= esc($aviso['titulo']) ?></h3><p><?= esc($aviso['contenido']) ?></p>
            <small><?= esc($aviso['fecha']) ?></small>
            <?php if (!$aviso['leida']): ?><form method="post" action="agenda.php">
                <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="leer_aviso"><input type="hidden" name="id_aviso" value="<?= (int)$aviso['id_notificacion'] ?>">
                <button class="btn boton-borde-sienra btn-sm">Marcar como leído</button>
            </form><?php endif; ?>
        </article><?php endforeach; ?>
        </div>
    </details><?php endif; ?>
        <?php if ($esCliente): ?>
        <!-- ===== Cliente: sus citas y sus mascotas ===== -->
        <section class="tarjeta-interna mb-4" id="mis-citas">
            <h2>Mis citas</h2>
            <!-- Este formulario consulta visitas; no envía una reserva ni modifica citas. -->
            <form action="agenda.php#mis-citas" method="get" class="filtro-visitas-agenda">
                <?php if ($servicioElegido): ?><input type="hidden" name="servicio" value="<?= (int)$servicioElegido['id_tipo_servicio'] ?>"><?php endif; ?>
                <?php if ($fechaOk): ?><input type="hidden" name="fecha" value="<?= esc($fechaElegida) ?>"><?php endif; ?>
                <div>
                    <label for="mascota-citas" class="form-label">Filtrar por mascota</label>
                    <select id="mascota-citas" name="mascota_citas" class="form-select">
                        <option value="">Todas mis mascotas</option>
                        <?php foreach ($mascotas as $mascotaListado): ?>
                        <option value="<?= (int)$mascotaListado['id_mascota'] ?>" <?= (int)$mascotaListado['id_mascota']===$idMascotaCitas ? 'selected' : '' ?>><?= esc($mascotaListado['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn boton-borde-sienra">Filtrar</button>
            </form>
            <?php if ($errorFiltroCitas!==""): ?><p class="alert alert-danger" role="alert"><?= esc($errorFiltroCitas) ?></p><?php endif; ?>
            <p class="form-text">Se muestran hasta 50 citas, de la más reciente a la más antigua.</p>
            <!-- Bootstrap permite desplazar la tabla si el ancho de la pantalla no alcanza; los datos se mantienen completos. -->
            <div class="table-responsive">
                <!-- Las filas provienen de una lista preparada; mostrar el listado no debe modificar los registros. -->
                <table id="tabla-citas" class="table tabla-usuarios align-middle mb-0">
                    <caption class="visually-hidden">Mis citas</caption>
                    <thead><tr><th>Fecha</th><th>Hora</th><th>Mascota</th><th>Servicio</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($citas === []): ?><tr><td colspan="6"><div class="estado-vacio"><strong><?= $idMascotaCitas ? 'No hay citas para esta mascota' : 'No hay citas para mostrar' ?></strong></div></td></tr><?php endif; ?>
                    <?php foreach ($citas as $c): ?>
                        <tr>
                            <td><?= esc(date("d/m/Y", strtotime($c["fecha"]))) ?></td>
                            <td><?= esc(substr($c["hora"], 0, 5)) ?> (<?= esc(agendaDuracion((int) $c["duracion_minutos"])) ?>)</td>
                            <td><?= esc($c["mascota"]) ?></td>
                            <td><?= esc($c["motivo"]) ?></td>
                            <td><span class="insignia-rol"><?= esc($c["estatus"]) ?></span></td>
                            <td>
                                <?php if (in_array($c["estatus"], ["Pendiente", "Confirmada"], true) && $c["se_puede_cancelar"]): ?>
                                    <form action="agenda.php" method="post" data-confirmar="¿Seguro que querés cancelar esta cita?">
                                        <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id_cita" value="<?= esc($c["id_cita"]) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <details id="registrar-mascota" class="tarjeta-interna mb-4" <?= $vacia ? "open" : "" ?>>
            <summary><strong>Registrar una mascota</strong></summary>
            <form action="agenda.php" method="post" class="row g-3 mt-1">
                <input type="hidden" name="token" value="<?= esc($token) ?>"><input type="hidden" name="accion" value="mascota">
                <div class="col-6 col-md-3"><label class="form-label" for="m-nombre">Nombre</label><input id="m-nombre" name="nombre" class="form-control" maxlength="50" required></div>
                <div class="col-6 col-md-3"><label class="form-label" for="m-tipo">Tipo</label><select id="m-tipo" name="tipo" class="form-select" required><?php foreach (["perro", "gato", "ave", "roedor", "otro"] as $tipo): ?><option><?= $tipo ?></option><?php endforeach; ?></select></div>
                <div class="col-6 col-md-3"><label class="form-label" for="m-raza">Raza</label><input id="m-raza" name="raza" class="form-control" maxlength="50" required></div>
                <div class="col-6 col-md-3"><label class="form-label" for="m-color">Color</label><input id="m-color" name="color" class="form-control" maxlength="40" required></div>
                <div class="col-4 col-md-3"><label class="form-label" for="m-peso">Peso (kg)</label><input id="m-peso" name="peso" type="number" step="0.01" min="0.01" class="form-control" required></div>
                <div class="col-4 col-md-3"><label class="form-label" for="m-sexo">Sexo</label><select id="m-sexo" name="sexo" class="form-select" required><option>macho</option><option>hembra</option></select></div>
                <div class="col-4 col-md-3"><label class="form-label" for="m-nac">Nacimiento</label><input id="m-nac" name="fecha_nacimiento" type="date" max="<?= $hoy ?>" class="form-control" required></div>
                <div class="col-12 col-md-3 d-grid align-items-end"><button class="btn boton-borde-sienra" type="submit">Registrar mascota</button></div>
            </form>
        </details>
        <?php endif; ?>
<div class="organizacion-agenda">
    <section class="tarjeta-interna reglas-agenda"><h2>Cómo se organizan los horarios</h2>
        <div class="row g-3">
            <div class="col-md-4"><div class="regla-agenda"><h3>Atención</h3><p><strong>Veterinaria:</strong> <?= esc(agendaTextoHorario("veterinario")) ?></p><p class="mb-0"><strong>Peluquería:</strong> <?= esc(agendaTextoHorario("peluqueria")) ?></p></div></div>
            <div class="col-md-4"><div class="regla-agenda"><h3>Duración</h3><p>Cada servicio ocupa su duración completa. Los bloques veterinarios comienzan cada <?= AGENDA_PASO ?> minutos y los de peluquería cada 30. Se dejan <?= AGENDA_MARGEN ?> minutos de margen entre atenciones.</p></div></div>
            <div class="col-md-4"><div class="regla-agenda"><h3>Reservas</h3><p>Reservá hasta <?= AGENDA_DIAS ?> días antes, con un máximo de <?= AGENDA_MAX_ACTIVAS ?> citas futuras. Para hoy se requieren <?= AGENDA_AVISO_MINUTOS ?> minutos de anticipación. Cancelá al menos <?= AGENDA_CANCELAR_HORAS ?> horas antes.</p></div></div>
        </div>
    </section>
    <aside class="tarjeta-interna aviso-prioridad"><h2>Tu lugar en la atención</h2><p class="mb-0">La reserva te asegura un lugar y prioridad para el servicio elegido. También podés acercarte sin reserva para atenderte por orden de llegada. Pueden surgir demoras; la hora indicada es una referencia de atención.</p></aside>
</div></main><script src="assets/js/agenda.js" defer></script><script src="assets/js/confirmaciones.js" defer></script><?php if (isset($_SESSION["cedula_usuario"])): ?><script src="assets/js/avisos.js" defer></script><?php endif; ?>
</body></html>
