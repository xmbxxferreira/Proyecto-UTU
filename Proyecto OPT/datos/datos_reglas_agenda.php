<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de reglas y elementos compartidos de la aplicación.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo reglas agenda.
class DatosReglasAgenda
{
    // Listar citas del sector.
    public static function listarCitasDelSector($conexion, $fecha, $excluirCita, $servicio)
    {
        // prepare separa la sentencia SQL de los valores que se enviarán.
        // El signo ? reserva un lugar para un dato; no se concatena la entrada dentro del SQL.
        $consulta = $conexion->prepare("SELECT c.hora, c.duracion_minutos FROM cita AS c
                LEFT JOIN tipo_servicio AS t ON t.id_tipo_servicio = c.id_tipo_servicio
                WHERE c.activo=1 AND EXISTS (SELECT 1 FROM usuario u JOIN cliente cl ON cl.cedula_cliente=u.cedula JOIN mascota m ON m.cedula_cliente=u.cedula WHERE u.cedula=c.cedula_cliente AND m.id_mascota=c.id_mascota AND u.activo=1 AND cl.activo=1 AND m.activo=1) AND c.fecha = ? AND c.id_cita <> ? AND c.origen <> 'Sin turno' AND c.estatus <> 'Cancelada' AND IF(c.tipo_servicio='acicalamiento','peluqueria',COALESCE(t.recurso,'veterinario')) = ?");
        // Los tipos se indican en el mismo orden que los signos de interrogación.
        // s corresponde a una cadena, i a un entero y d a un decimal.
        $consulta->bind_param("sis", $fecha, $excluirCita, $servicio["recurso"]);
        // execute realiza la consulta usando los parámetros preparados.
        // Una clave repetida o una relación inexistente puede producir una excepción mysqli.
        $consulta->execute();
        // Se devuelve la sentencia para leer filas o comprobar cuántas fueron afectadas.
        // El controlador decide el mensaje y cierra la sentencia cuando ya no la necesita.
        return $consulta;
    }
}
