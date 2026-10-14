<?php

// Clase utilizada para conectar PHP con MySQL.
class ConexionBaseDatos
{
    private $servidor = "localhost";
    private $usuario = "root";
    private $contrasena = "";
    private $baseDeDatos = "veterinaria_sienra";

    public function conectar()
    {
        $conexion = new mysqli(
            $this->servidor,
            $this->usuario,
            $this->contrasena,
            $this->baseDeDatos
        );

        if ($conexion->connect_error) {
            die("No se pudo conectar con la base de datos.");
        }

        // Permite trabajar correctamente con tildes y la letra ñ.
        $conexion->set_charset("utf8mb4");

        return $conexion;
    }
}
