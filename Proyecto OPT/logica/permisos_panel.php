<?php
// Ayudas pequeñas para que los formularios y los controles del servidor usen la misma regla.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
function puedePanel($operacion, $seccion = null)
{
    global $rolPanel, $seccionPanel;
    return tienePermiso($rolPanel, $seccion ?? $seccionPanel, $operacion);
}

function comprobarTipoServicioPanel($tipo)
{
    global $rolPanel;
    if (!in_array($tipo, tiposServiciosPermitidos($rolPanel), true)) {
        http_response_code(403);
        exit("Este servicio pertenece a otra área de trabajo.");
    }
}
