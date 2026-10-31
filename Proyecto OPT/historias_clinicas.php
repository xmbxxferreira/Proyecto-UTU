<?php
// Comentarios de estudio: entrega 24/10/2026.
// Este archivo conserva la dirección pública que usan los enlaces y formularios.
// Carga el controlador; no repite su validación ni sus consultas SQL.


// Punto de entrada: mantiene la dirección de la página.
// La marca permite incluir las capas internas desde esta entrada.
// No reemplaza el control de permisos que se realiza antes de abrir el panel.
define("ACCESO_APLICACION", true);
require __DIR__ . "/logica/controlador_historias_clinicas.php";
