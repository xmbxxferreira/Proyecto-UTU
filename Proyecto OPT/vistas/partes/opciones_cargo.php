<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
<datalist id="cargos-empleado"><option value="Veterinario"></option><option value="Peluquero"></option><option value="Recepcionista"></option><option value="Administrador"></option></datalist>
