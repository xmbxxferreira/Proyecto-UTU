<?php if (!defined("ACCESO_APLICACION")) exit; ?>
<?php if ($alertasModulo): ?>
<aside class="avisos-modulo" role="status"><h2><?= escaparPanel($tituloAlertasModulo) ?></h2><ul>
<?php foreach ($alertasModulo as $alerta): ?><li><?= escaparPanel($alerta) ?></li><?php endforeach; ?>
</ul></aside>
<?php endif; ?>
