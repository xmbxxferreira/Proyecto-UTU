<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta clase reúne los datos de conexión utilizados por los controladores.
// Devuelve una conexión mysqli; no imprime HTML ni lee formularios por su cuenta.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Clase utilizada para conectar PHP con MySQL.
require_once dirname(__DIR__) . "/config/aplicacion.php";
class ConexionBaseDatos
{

    public function conectar($obligatoria = true)
    {
        global $configuracionApp;
        // mysqli abre la conexión con el servidor, usuario, contraseña y base indicados.
        // Se reutiliza esta configuración para no escribir credenciales en cada módulo.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conexion = new mysqli($configuracionApp["servidor"], $configuracionApp["usuario"], $configuracionApp["contrasena"], $configuracionApp["base"], $configuracionApp["puerto"]);
        } catch (mysqli_sql_exception $error) {
            // El detalle se conserva en el servidor; la pantalla no muestra claves ni rutas.
            error_log("VetSoft: no se pudo abrir la base de datos.");
            if (!$obligatoria) return null;
            http_response_code(503);
            exit("No se pudo conectar con la base de datos. Revisá la instalación o avisá al administrador.");
        }

        if ($conexion->connect_error) {
            die("No se pudo conectar con la base de datos.");
        }

        // Permite trabajar correctamente con tildes y la letra ñ.
        // El juego de caracteres de la conexión permite guardar y leer tildes y ñ.
        // Debe coincidir con el uso de UTF-8 en las páginas y en la base.
        $conexion->set_charset("utf8mb4");

        // La agenda compara con NOW() y CURTIME(): MySQL debe usar la hora de Uruguay (UTC-3, sin horario de verano).
        // La hora de MySQL se iguala a la utilizada por PHP en Uruguay.
        // Las comparaciones de citas y vencimientos no deben depender de una zona distinta.
        $conexion->query("SET time_zone = '-03:00'");

        return $conexion;
    }
}
