<?php

function iniciarSesionSegura()
{
    // Inicia la sesión solamente si todavía no está iniciada.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
