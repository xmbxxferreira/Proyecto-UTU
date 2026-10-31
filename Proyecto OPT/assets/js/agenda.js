'use strict';
// Este archivo solo actualiza controles de la agenda en el navegador.
// Guardar la reserva, comprobar el dueño y validar el horario siguen siendo tareas de PHP.
// Cambiar fecha o servicio consulta la disponibilidad sin guardar una reserva.
const filtroAgenda=document.getElementById('filtro-agenda');
for(const campo of document.querySelectorAll('#f-servicio, #f-fecha')){
    campo.addEventListener('change',()=>{
        // Se envía el filtro GET, no el formulario POST de confirmación de la reserva.
        // checkValidity evita consultar con un servicio o una fecha incompletos.
        if(filtroAgenda && filtroAgenda.checkValidity()) filtroAgenda.requestSubmit();
    });
}
// Abre el registro propio al elegir el enlace de nueva mascota.
for(const enlace of document.querySelectorAll('a[href="#registrar-mascota"]')){
    enlace.addEventListener('click',()=>{
        const registro=document.getElementById('registrar-mascota');
        if(registro) registro.open=true;
    });
}
const output=document.getElementById('resumen-hora');
const field=document.getElementById('hora-reserva');
// El botón se habilita al seleccionar un horario disponible.
const botonConfirmar=document.getElementById('confirmar-reserva');
// Los bloques deshabilitados no reciben esta acción porque su horario no se puede elegir.
for(const button of document.querySelectorAll('[data-hora]:not(:disabled)')){
    button.addEventListener('click',()=>{
        // Solo un bloque queda marcado; aria-pressed permite identificar esa selección.
        for(const other of document.querySelectorAll('[data-hora]'))other.setAttribute('aria-pressed',String(other===button));
        // La misma hora se muestra en pantalla y se copia al campo que se enviará al servidor.
        if(output)output.textContent='Horario seleccionado: '+button.dataset.hora;
        if(field)field.value=button.dataset.hora;
        // PHP vuelve a comprobar el horario aunque el botón ya esté habilitado.
        if(botonConfirmar)botonConfirmar.disabled=false;
    });
}

// Los recordatorios no desplazan la reserva; un enlace directo abre su apartado.
function abrirRecordatoriosAgenda() {
    const recordatorios=document.getElementById('avisos-agenda');
    if (recordatorios && window.location.hash==='#avisos-agenda') recordatorios.open=true;
}
abrirRecordatoriosAgenda();
window.addEventListener('hashchange',abrirRecordatoriosAgenda);
