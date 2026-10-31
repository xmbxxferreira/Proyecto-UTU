<?php
// Una restauración no debe mezclarse con un formulario que esté guardando datos.
// El bloqueo pertenece a esta conexión y MySQL lo libera también si la conexión se cierra.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/datos/datos_operaciones.php";
function bloquearCambios($conexion,$espera=2)
{
    return DatosOperaciones::bloquear($conexion,"cambios",$espera);
}

function liberarCambios($conexion)
{
    DatosOperaciones::liberar($conexion,"cambios");
}
