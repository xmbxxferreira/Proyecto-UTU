<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de catálogo de vacunas, separado de lotes y aplicaciones.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo vacunas.
class DatosVacunas
{
    // Buscar vacuna.
    public static function buscarVacuna($conexion, $idEditar)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT id_vacuna, nombre_vacuna FROM vacuna WHERE vacuna.activo=1 AND id_vacuna = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("i", $idEditar);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }

    // Agregar vacuna.
    public static function agregarVacuna($conexion, $nombreVacuna)
    {
        $consulta = $conexion->prepare("INSERT INTO vacuna (nombre_vacuna) VALUES (?)");
        $consulta->bind_param("s", $nombreVacuna);
        $consulta->execute();
        return $consulta;
    }

    // Modificar vacuna.
    public static function modificarVacuna($conexion, $nombreVacuna, $idEditar)
    {
        $consulta = $conexion->prepare("UPDATE vacuna SET nombre_vacuna = ? WHERE id_vacuna = ?");
        $consulta->bind_param("si", $nombreVacuna, $idEditar);
        $consulta->execute();
        return $consulta;
    }

    // Buscar vacuna para eliminar.
    public static function buscarVacunaParaEliminar($conexion, $idEliminar)
    {
        $consulta = $conexion->prepare("SELECT id_vacuna, nombre_vacuna FROM vacuna WHERE vacuna.activo=1 AND id_vacuna = ?");
        $consulta->bind_param("i", $idEliminar);
        $consulta->execute();
        return $consulta;
    }

    // Listar vacunas.
    public static function listarVacunas($conexion)
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        return $conexion->query("SELECT id_vacuna, nombre_vacuna FROM vacuna  WHERE vacuna.activo=1 ORDER BY nombre_vacuna");
    }
}
