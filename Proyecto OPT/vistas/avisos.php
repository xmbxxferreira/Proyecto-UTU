<?php if (!defined("ACCESO_APLICACION")) exit; require __DIR__ . "/partes/encabezado_panel.php"; ?>
<section class="tarjeta-interna"><p>Acá aparecen los avisos de tu agenda. Los recordatorios se muestran durante las 24 horas anteriores a cada cita.</p>
<?php foreach ($avisos as $aviso): ?><article class="border rounded p-3 mb-3">
    <h2 class="h5"><?= escaparPanel($aviso['titulo']) ?> <?= !$aviso['leida'] ? '<span class="badge text-bg-warning">Nuevo</span>' : '' ?></h2>
    <p><?= escaparPanel($aviso['contenido']) ?></p><p class="text-muted small"><?= escaparPanel($aviso['fecha']) ?></p>
    <div class="d-flex flex-wrap gap-2"><a href="<?= escaparPanel($aviso['enlace']) ?>" class="btn boton-borde-sienra">Ver información</a>
    <?php if (!$aviso['leida']): ?><form method="post"><input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>"><input type="hidden" name="id" value="<?= (int)$aviso['id_notificacion'] ?>"><button class="btn boton-sienra">Marcar como leído</button></form><?php endif; ?></div>
</article><?php endforeach; ?>
<?php if (!$avisos): ?><p>No tenés avisos nuevos. Tus citas se pueden consultar en la agenda.</p><?php endif; ?></section>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
