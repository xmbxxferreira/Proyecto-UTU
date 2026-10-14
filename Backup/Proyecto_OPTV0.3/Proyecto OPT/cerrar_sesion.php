<?php

require_once __DIR__ . "/config/sesion.php";

// Inicia la sesión para poder borrar sus datos.
iniciarSesionSegura();

// Borra los datos y cierra la sesión.
$_SESSION = [];
session_destroy();

// Vuelve a la página principal.
header("Location: index.php");
exit;
