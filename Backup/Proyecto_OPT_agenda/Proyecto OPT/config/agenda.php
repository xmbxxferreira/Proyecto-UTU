<?php

// Reglas de la agenda. Se pueden ajustar cambiando estas constantes.
const AGENDA_PASO = 15;            // Los turnos empiezan cada 15 minutos.
const AGENDA_MARGEN = 10;          // Minutos libres después de cada cita para urgencias y sin turno.
const AGENDA_DIAS = 60;            // Hasta cuántos días adelante se puede reservar.
const AGENDA_MAX_ACTIVAS = 3;      // Citas futuras que un cliente puede tener al mismo tiempo.
const AGENDA_CANCELAR_HORAS = 2;   // Hasta cuántas horas antes se puede cancelar.
const AGENDA_AVISO_MINUTOS = 30;   // Tiempo mínimo entre ahora y un turno del mismo día.

// Horario de atención (supuesto): lunes a viernes 09:00-18:00, sábados 09:00-13:00, domingos cerrado.
function agendaHorario($fecha)
{
    $dia = (int) date("N", strtotime($fecha));
    if ($dia === 7) {
        return null;
    }
    return $dia === 6 ? [9 * 60, 13 * 60] : [9 * 60, 18 * 60];
}

function agendaMinutos($hora)
{
    return (int) substr($hora, 0, 2) * 60 + (int) substr($hora, 3, 2);
}

function agendaHora($minutos)
{
    return sprintf("%02d:%02d", intdiv($minutos, 60), $minutos % 60);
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
    if ($recurso === "peluqueria") {
        return 1;
    }
    $cantidad = (int) $conexion->query("SELECT COUNT(*) FROM empleado WHERE permiso = 'veterinario'")->fetch_row()[0];
    return max(1, $cantidad);
}

// Devuelve las horas de inicio libres para un servicio en una fecha.
// Una hora es libre si la cita entra antes del cierre y, sumando el margen,
// no choca con más citas del mismo recurso de las que permite su capacidad.
function agendaLibres($conexion, $fecha, $servicio)
{
    $horario = agendaHorario($fecha);
    if ($horario === null) {
        return [];
    }

    $sentencia = $conexion->prepare("SELECT c.hora, c.duracion_minutos FROM cita AS c
        LEFT JOIN tipo_servicio AS t ON t.id_tipo_servicio = c.id_tipo_servicio
        WHERE c.fecha = ? AND c.estatus <> 'Cancelada' AND COALESCE(t.recurso, 'veterinario') = ?");
    $sentencia->bind_param("ss", $fecha, $servicio["recurso"]);
    $sentencia->execute();
    $ocupadas = $sentencia->get_result()->fetch_all(MYSQLI_ASSOC);
    $sentencia->close();

    $capacidad = agendaCapacidad($conexion, $servicio["recurso"]);
    $duracion = (int) $servicio["duracion_minutos"];
    $minimo = $fecha === date("Y-m-d") ? (int) date("G") * 60 + (int) date("i") + AGENDA_AVISO_MINUTOS : 0;
    $libres = [];

    for ($inicio = $horario[0]; $inicio + $duracion <= $horario[1]; $inicio += AGENDA_PASO) {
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
