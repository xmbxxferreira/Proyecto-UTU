// Actualiza únicamente la lista y sus indicadores. El formulario de un ingreso nuevo queda intacto.
'use strict';
const listaLlegadas=document.getElementById('lista-llegadas');
const estadoLlegadas=document.getElementById('estado-actualizacion-llegadas');
let guardandoLlegada=false;

if (listaLlegadas && estadoLlegadas) {
    // Evita reemplazar un botón o selector mientras la persona trabaja con esa fila.
    document.addEventListener('submit',evento=>{if (!evento.defaultPrevented) guardandoLlegada=true;});
    async function actualizarLlegadas() {
        if (document.hidden || guardandoLlegada) return;
        const limite=new AbortController();
        const temporizador=setTimeout(()=>limite.abort(),8000);
        try {
            const respuesta=await fetch('llegadas.php?sondeo=1',{credentials:'same-origin',cache:'no-store',signal:limite.signal});
            // La consulta vuelve a comprobar la cuenta y el rol en el servidor.
            // Una baja o cambio de contraseña también revoca esta pantalla abierta.
            if (respuesta.status===401) {window.location.href='login.php';return;}
            if (respuesta.status===403) {window.location.reload();return;}
            if (!respuesta.ok) throw new Error('Consulta no disponible');
            const datos=await respuesta.json();
            if (typeof datos.html!=='string' || typeof datos.hora!=='string') throw new Error('Respuesta incompleta');
            if (listaLlegadas.contains(document.activeElement) || guardandoLlegada) return;
            // Conserva el profesional seleccionado aunque todavía no se haya enviado la llegada.
            const elegidos=new Map();
            listaLlegadas.querySelectorAll('form[data-cita] select[name="profesional"]').forEach(campo=>{
                if (campo.value) elegidos.set(campo.closest('form').dataset.cita,campo.value);
            });
            // El fragmento viene de nuestra vista PHP, con los datos escapados y los permisos actuales.
            listaLlegadas.innerHTML=datos.html;
            listaLlegadas.querySelectorAll('form[data-cita] select[name="profesional"]').forEach(campo=>{
                const elegido=elegidos.get(campo.closest('form').dataset.cita);
                if (elegido && Array.from(campo.options).some(opcion=>opcion.value===elegido)) campo.value=elegido;
            });
            estadoLlegadas.textContent='Última actualización: '+datos.hora+'. Se consulta cada 5 segundos.';
        } catch (error) {
            // Un corte momentáneo no borra la fila visible ni lo que se estaba escribiendo.
            estadoLlegadas.textContent='No se pudo actualizar la lista. Se volverá a intentar automáticamente.';
        } finally {clearTimeout(temporizador);}
    }
    // Se programa la próxima llamada al terminar la anterior para no acumular solicitudes.
    async function consultarDeNuevo() {
        await actualizarLlegadas();
        if (!guardandoLlegada) setTimeout(consultarDeNuevo,5000);
    }
    setTimeout(consultarDeNuevo,5000);
}
