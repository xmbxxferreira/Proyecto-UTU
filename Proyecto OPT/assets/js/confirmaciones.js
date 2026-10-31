'use strict';
// Comparte un cuadro del sitio para confirmar formularios antes de enviarlos.
// La autorización, el token y las reglas del registro se comprueban siempre en PHP.
const formulariosConfirmables=document.querySelectorAll('form[data-confirmar]');
if (formulariosConfirmables.length) {
    const dialogo=document.createElement('dialog');
    dialogo.className='dialogo-confirmacion';
    dialogo.setAttribute('aria-labelledby','titulo-confirmacion');
    dialogo.setAttribute('aria-describedby','texto-confirmacion');
    dialogo.innerHTML='<h2 id="titulo-confirmacion">Confirmar acción</h2><p id="texto-confirmacion"></p><div class="acciones-confirmacion"><button type="button" class="btn boton-borde-sienra" data-cancelar>Cancelar</button><button type="button" class="btn boton-sienra" data-aceptar>Confirmar</button></div>';
    document.body.appendChild(dialogo);
    const cancelar=dialogo.querySelector('[data-cancelar]');
    const aceptar=dialogo.querySelector('[data-aceptar]');
    let formularioPendiente=null;
    let botonPendiente=null;
    let envioConfirmado=null;

    for (const formulario of formulariosConfirmables) {
        formulario.addEventListener('submit',function(evento) {
            // requestSubmit valida los campos y conserva el botón que inició el envío.
            if (envioConfirmado===formulario) { envioConfirmado=null; return; }
            evento.preventDefault();
            if (dialogo.open) return;
            formularioPendiente=formulario;
            botonPendiente=evento.submitter;
            dialogo.querySelector('#texto-confirmacion').textContent=formulario.dataset.confirmar;
            dialogo.showModal();
            cancelar.focus();
        });
    }
    cancelar.addEventListener('click',()=>dialogo.close());
    aceptar.addEventListener('click',()=>{
        const formulario=formularioPendiente;
        const boton=botonPendiente;
        dialogo.close();
        if (!formulario) return;
        envioConfirmado=formulario;
        if (boton) formulario.requestSubmit(boton);
        else formulario.requestSubmit();
        envioConfirmado=null;
    });
    // Escape cancela. Al cerrar se recupera el foco en el botón original.
    dialogo.addEventListener('close',()=>{
        if (botonPendiente) botonPendiente.focus();
        formularioPendiente=null;
        botonPendiente=null;
    });
}
