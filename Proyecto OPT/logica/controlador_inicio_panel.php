<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: contadores y tablas de atención de peluquería y veterinaria.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_inicio_panel.php";

$tituloPanel = "Panel de control";
$seccionPanel = "inicio";
$descripcionPanel = "Actividad y citas de hoy.";
require_once dirname(__DIR__) . "/config/panel.php";
require_once dirname(__DIR__) . "/config/agenda.php";
$hoy = date("Y-m-d");
// Los enlaces y las tablas de los contadores se definen en una lista fija.
// Esto permite mostrar un resumen sin aceptar nombres de tablas desde el navegador.
$indicadores = [
    ["Clientes", "cliente", "panel_control.php?rol=cliente"],
    ["Mascotas", "mascota", "mascotas.php"],
    ["Citas", "cita", "citas.php"],
    ["Servicios", "servicio", "servicios.php"],
    ["Facturas", "factura", "facturas.php"],
    ["Vacunaciones", "vacunacion", "vacunaciones.php"]
];
$seccionesIndicadores=["cliente"=>"usuarios","mascota"=>"mascotas","cita"=>"citas","servicio"=>"servicios","factura"=>"facturas","vacunacion"=>"vacunaciones"];
$indicadores=array_values(array_filter($indicadores,fn($indicador)=>tienePermiso($rolPanel,$seccionesIndicadores[$indicador[1]])));
foreach ($indicadores as &$indicador) {
    // Las tablas provienen exclusivamente de la lista fija anterior.
    $fila = DatosInicioPanel::contarRegistros($conexion, $indicador,tiposServiciosPermitidos($rolPanel))->fetch_assoc();
    $indicador[] = (int) $fila["total"];
    $indicador[] = (int) $fila["hoy"];
}
unset($indicador);
$citasHoy = tienePermiso($rolPanel,"citas") ? DatosInicioPanel::listarCitasDeHoy($conexion)->fetch_all(MYSQLI_ASSOC) : [];

// Organiza los horarios de cada sector antes de enviarlos a la vista.
// Cada sector recibe su propia tabla de horarios y citas del día.
// Separarlas evita mezclar la disponibilidad de peluquería con la de veterinaria.
$agendasSectores = [];
foreach (["peluqueria"=>"Peluquería", "veterinario"=>"Atención veterinaria"] as $sector=>$nombreSector) {
    $horario = agendaHorario($hoy, $sector);
    $filasHorario = [];
    // La vista del personal usa las mismas franjas y el mismo descanso que la reserva pública.
    foreach ($horario as $franja) {
        for ($minuto=$franja[0]; $minuto<$franja[1]; $minuto+=agendaPaso($sector)) {
            $filasHorario[agendaHora($minuto)] = [];
        }
    }
    $cantidadSector = 0;
    foreach ($citasHoy as $cita) {
        if ($cita["sector"] === $sector) {
            $filasHorario[substr($cita["hora"], 0, 5)][] = $cita;
            $cantidadSector++;
        }
    }
    ksort($filasHorario);
    $agendasSectores[] = [
        "nombre"=>$nombreSector,
        "horario"=>agendaTextoHorario($sector),
        "cantidad"=>$cantidadSector,
        "filas"=>$filasHorario
    ];
}

// Prepara el listado y los nombres antes de mostrar la página.
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/inicio_panel.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
