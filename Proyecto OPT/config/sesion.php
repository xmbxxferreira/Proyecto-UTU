<?php

// Las fechas del sistema corresponden a la hora de Uruguay.
date_default_timezone_set("America/Montevideo");

function iniciarSesionSegura()
{
    // Inicia la sesión solamente si todavía no está iniciada.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
