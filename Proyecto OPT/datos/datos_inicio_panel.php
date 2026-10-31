<?php
// Comentarios de estudio: entrega 24/10/2026.
// Esta capa contiene las consultas de contadores y tablas de atención de peluquería y veterinaria.
// Devuelve resultados a la lógica; no imprime HTML ni lee formularios por su cuenta.


if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

// Capa de datos: consultas del módulo inicio panel.
class DatosInicioPanel
{
    // Contar registros.
    public static function contarRegistros($conexion, $indicador, $tipos=[])
    {
        // Esta consulta no recibe texto SQL desde un formulario.
        // Los nombres y filtros variables de este método provienen de valores controlados por la lógica.
        $filtro="";
        if ($indicador[1]==="servicio" && count($tipos)<4) {
            $partes=[];
            foreach (["consulta","cirugia","acicalamiento","guarderia"] as $tipo) if (in_array($tipo,$tipos,true)) $partes[]="EXISTS(SELECT 1 FROM s_".$tipo." t WHERE t.id_servicio=servicio.id_servicio)";
            $filtro=" AND (".($partes ? implode(" OR ",$partes) : "0=1").")";
        }
        return $conexion->query("SELECT COUNT(*) AS total, COALESCE(SUM(DATE(fecha_creacion)=CURDATE()),0) AS hoy FROM " . $indicador[1] . " WHERE activo=1".$filtro);
    }

    // Listar citas de hoy.
    public static function listarCitasDeHoy($conexion)
    {
        return $conexion->query("SELECT c.*, m.nombre AS mascota, CONCAT(u.nombre,' ',u.apellido) AS cliente, s.id_servicio, s.estado_servicio, COALESCE(t.recurso, IF(c.tipo_servicio='acicalamiento','peluqueria','veterinario')) AS sector FROM cita c LEFT JOIN tipo_servicio t ON t.id_tipo_servicio=c.id_tipo_servicio JOIN mascota m ON m.id_mascota=c.id_mascota JOIN usuario u ON u.cedula=c.cedula_cliente LEFT JOIN servicio s ON s.id_cita=c.id_cita AND s.activo=1 WHERE c.activo=1 AND c.fecha=CURDATE() ORDER BY c.hora,c.id_cita");
    }
}
