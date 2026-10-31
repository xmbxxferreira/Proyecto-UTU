// El sondeo consulta avisos sin contar como actividad. Escribir o hacer clic sí mantiene la sesión.
'use strict';
const tokenActividad = document.querySelector('meta[name="token-actividad"]');
const contadorAvisos = document.getElementById('cantidad-avisos');
const inactividadCliente=document.querySelector('meta[name="inactividad-cliente"]');
let ultimaActividadEnviada = Date.now();
async function consultarAvisos() {
    if (!contadorAvisos || document.hidden) return;
    try {
        const respuesta = await fetch('avisos.php?sondeo=1', {credentials:'same-origin',cache:'no-store'});
        if (respuesta.status === 401) { window.location.href='login.php'; return; }
        if (!respuesta.ok) return;
        const datos = await respuesta.json();
        contadorAvisos.hidden = !datos.sin_leer;
        const campana=contadorAvisos.closest('a');
        campana.title=datos.sin_leer ? 'Mis avisos: '+datos.sin_leer+' sin leer' : 'Mis avisos';
        campana.setAttribute('aria-label',campana.title);
    } catch (error) { /* La página sigue disponible si una consulta momentánea no responde. */ }
}
async function informarActividad() {
    if (!tokenActividad || Date.now()-ultimaActividadEnviada<60000) return;
    ultimaActividadEnviada=Date.now();
    try {
        const respuesta=await fetch('actividad.php',{method:'POST',credentials:'same-origin',body:new URLSearchParams({token:tokenActividad.content})});
        if (respuesta.status===401) window.location.href='login.php';
    } catch (error) { /* El próximo formulario volverá a comprobar la sesión. */ }
}
document.addEventListener('input',informarActividad);
document.addEventListener('click',informarActividad);
if (contadorAvisos) { consultarAvisos(); setInterval(consultarAvisos,30000); }
// También cierra la vista del cliente que dejó una página abierta sin campana.
// PHP mide la actividad de todas sus pestañas; esta consulta nunca extiende el plazo.
async function comprobarInactividadCliente() {
    if (!tokenActividad || !inactividadCliente) return;
    try {
        const respuesta=await fetch('actividad.php',{method:'POST',credentials:'same-origin',cache:'no-store',body:new URLSearchParams({token:tokenActividad.content,comprobar:'1'})});
        if (respuesta.status===401) window.location.href='login.php';
    } catch (error) { /* La siguiente consulta o formulario comprobará la sesión. */ }
}
if (inactividadCliente) setInterval(comprobarInactividadCliente,30000);
