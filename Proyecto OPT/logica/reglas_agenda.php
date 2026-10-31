<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: reglas y elementos compartidos de la aplicación.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

require_once dirname(__DIR__) . "/datos/datos_reglas_agenda.php";

// Reglas de la agenda. Se pueden ajustar cambiando estas constantes.
const AGENDA_PASO = 15;            // Los turnos empiezan cada 15 minutos.
const AGENDA_MARGEN = 10;          // Minutos libres después de cada cita para urgencias y sin turno.
const AGENDA_DIAS = 60;            // Hasta cuántos días adelante se puede reservar.
const AGENDA_MAX_ACTIVAS = 3;      // Citas futuras que un cliente puede tener al mismo tiempo.
const AGENDA_CANCELAR_HORAS = 2;   // Hasta cuántas horas antes se puede cancelar.
const AGENDA_AVISO_MINUTOS = 30;   // Tiempo mínimo entre ahora y un turno del mismo día.

// Horarios del documento, confirmados para veterinaria y peluquería.
// Cada par representa una franja. El descanso del mediodía no admite reservas.
function agendaHorario($fecha, $recurso = "veterinario")
{
    $dia = (int) date("N", strtotime($fecha));
    if ($dia === 7) {
        return [];
    }
    return $dia === 6 ? [[9 * 60, 13 * 60]] : [[8 * 60 + 30, 12 * 60 + 30], [15 * 60, 19 * 60]];
}

function agendaMinutos($hora)
{
    return (int) substr($hora, 0, 2) * 60 + (int) substr($hora, 3, 2);
}

function agendaHora($minutos)
{
    return sprintf("%02d:%02d", intdiv($minutos, 60), $minutos % 60);
}

// Reutiliza los mismos horarios en el panel y en la agenda pública.
function agendaTextoHorario($recurso)
{
    $laboral = agendaHorario(date("Y-m-d", strtotime("monday this week")), $recurso);
    $sabado = agendaHorario(date("Y-m-d", strtotime("saturday this week")), $recurso);
    // El texto se obtiene de las mismas franjas que validan las reservas.
    $textos = [];
    foreach ($laboral as $franja) $textos[] = agendaHora($franja[0]) . " a " . agendaHora($franja[1]);
    return "Lunes a viernes: " . implode(" y ", $textos)
        . ". Sábados: " . agendaHora($sabado[0][0]) . " a " . agendaHora($sabado[0][1]) . ". Domingos cerrado.";
}

function agendaDuracion($minutos)
{
    $horas = intdiv($minutos, 60);
    $resto = $minutos % 60;
    return trim(($horas ? "$horas h " : "") . ($resto ? "$resto min" : ""));
}

// Cuántas atenciones simultáneas admite cada recurso: un turno por veterinario, un solo puesto de peluquería.
function agendaCapacidad($conexion, $recurso)
{
    // Una agenda por sector: una reserva ocupa el bloque de todo su servicio.
    return 1;
}

// Devuelve las horas de inicio libres para un servicio en una fecha.
// Una hora es libre si la cita entra antes del cierre y, sumando el margen,
// no choca con más citas del mismo recurso de las que permite su capacidad.
function agendaLibres($conexion, $fecha, $servicio, $excluirCita = 0)
{
    $horario = agendaHorario($fecha, $servicio["recurso"]);
    if ($horario === []) {
        return [];
    }

    $sentencia = DatosReglasAgenda::listarCitasDelSector($conexion, $fecha, $excluirCita, $servicio);

    $ocupadas = $sentencia->get_result()->fetch_all(MYSQLI_ASSOC);
    $sentencia->close();

    $capacidad = agendaCapacidad($conexion, $servicio["recurso"]);
    $duracion = (int) $servicio["duracion_minutos"];
    $minimo = $fecha === date("Y-m-d") ? (int) date("G") * 60 + (int) date("i") + AGENDA_AVISO_MINUTOS : 0;
    $libres = [];

    // Una atención debe entrar completa en una franja; no puede atravesar el descanso.
    foreach ($horario as $franja) {
        for ($inicio = $franja[0]; $inicio + $duracion <= $franja[1]; $inicio += agendaPaso($servicio["recurso"])) {
            if ($inicio < $minimo) {
                continue;
            }
            $choques = 0;
            foreach ($ocupadas as $cita) {
                $desde = agendaMinutos($cita["hora"]);
                $hasta = $desde + (int) $cita["duracion_minutos"] + AGENDA_MARGEN;
                if ($inicio < $hasta && $inicio + $duracion + AGENDA_MARGEN > $desde) {
                    $choques++;
                }
            }
            if ($choques < $capacidad) {
                $libres[] = agendaHora($inicio);
            }
        }
    }

    return $libres;
}

function agendaFechaValida($valor)
{
    $fecha = DateTime::createFromFormat("!Y-m-d", $valor);
    return $fecha !== false && $fecha->format("Y-m-d") === $valor;
}

// Orden de atención de la sala de espera: quien llegó sin turno cuenta desde su llegada;
// quien tiene turno cuenta desde su hora (o desde su llegada, si llegó tarde).
function agendaOrdenAtencion($cita)
{
    $turno = agendaMinutos($cita["hora"]);
    $llegada = $cita["hora_llegada"] !== null ? agendaMinutos($cita["hora_llegada"]) : null;
    if ($cita["origen"] === "Sin turno") {
        return $llegada ?? $turno;
    }
    return $llegada !== null ? max($turno, $llegada) : $turno;
}

// Peluquería comienza cada media hora; la atención veterinaria, cada cuarto de hora.
function agendaPaso($recurso) { return $recurso === "peluqueria" ? 30 : AGENDA_PASO; }
function agendaServicioOnline($servicio) { return stripos($servicio["nombre"], "cirug") === false; }
