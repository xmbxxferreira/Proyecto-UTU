// Controles del panel: búsqueda local, tipo de cuenta y contraseña aleatoria.
'use strict';
// Se convierten los selectores existentes en buscadores visuales sin consultar otra base.
// El campo original conserva su name y su valor para que PHP reciba la clave correcta.
for (const source of document.querySelectorAll('[data-buscador]')) {
    const isSelect = source.tagName === 'SELECT';
    // Se guarda tanto la clave que se envía como la etiqueta que necesita leer la persona.
    const options = Array.from(isSelect ? source.options : document.getElementById(source.getAttribute('list')).options)
        .filter(o => o.value).map(o => ({value:o.value, label:isSelect ? o.textContent.trim() : `${o.value} · ${o.label}`}));
    const wrap = document.createElement('div'); wrap.className = 'buscador-panel';
    source.before(wrap); wrap.append(source);
    const input = document.createElement('input'); input.className = 'form-control'; input.type = 'search';
    // El id pasa al control visible para que la etiqueta siga asociada a un único campo.
    input.id = source.id; source.removeAttribute('id');
    input.placeholder = isSelect ? 'Buscar por nombre de vacuna o lote' : 'Buscar por cédula o nombre';
    input.autocomplete = 'off'; input.required = source.required;
    input.setAttribute('aria-label',input.placeholder);
    // No se elimina el original: ocultarlo conserva el dato que se enviará por GET o POST.
    // La obligatoriedad se aplica al control visible para poder mostrar allí el error.
    source.required = false; source.hidden = true; source.removeAttribute('list');
    source.style.display = 'none'; wrap.prepend(input);
    const list = document.createElement('div'); list.className = 'sugerencias-panel'; list.hidden = true; wrap.append(list);
    // Quitar tildes y pasar a minúsculas solo afecta la búsqueda, no el nombre guardado.
    const normalize = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const selected = options.find(o => o.value === source.value); if(selected) input.value = selected.label;
    function render(){
        // Se limpia la lista anterior para no mezclar coincidencias de búsquedas distintas.
        list.replaceChildren();
        const matches = options.filter(o => normalize(o.label).includes(normalize(input.value)));
        for(const option of matches){
            const button=document.createElement('button'); button.type='button'; button.textContent=option.label;
            // Elegir una sugerencia copia su clave y avisa al formulario que cambió el cliente.
            button.addEventListener('click',()=>{source.value=option.value;input.value=option.label;input.setCustomValidity('');list.hidden=true;source.dispatchEvent(new Event('change',{bubbles:true}));});
            list.append(button);
        }
        if(!matches.length){const empty=document.createElement('p');empty.textContent='No hay coincidencias';list.append(empty);}
        list.hidden=false;
    }
    input.addEventListener('focus',()=>{if(options.some(o=>o.value===source.value)) {list.replaceChildren();for(const o of options){const b=document.createElement('button');b.type='button';b.textContent=o.label;b.onclick=()=>{source.value=o.value;input.value=o.label;input.setCustomValidity('');list.hidden=true;source.dispatchEvent(new Event('change',{bubbles:true}));};list.append(b);}list.hidden=false;}else render();});
    // Al escribir se descarta la clave anterior: un texto libre no es todavía una selección válida.
    input.addEventListener('input',()=>{source.value='';input.setCustomValidity('Elegí una opción de la lista.');render();});
    document.addEventListener('click',event=>{if(!wrap.contains(event.target))list.hidden=true;});
    input.addEventListener('keydown',event=>{if(event.key==='Escape')list.hidden=true;});
}

// Al elegir un cliente se consultan sus datos en PHP. El botón también funciona sin JavaScript.
const seleccionClienteCita = document.getElementById('seleccion-cliente-cita');
if (seleccionClienteCita) {
    seleccionClienteCita.addEventListener('change', evento => {
        if (evento.target.name === 'cliente' && seleccionClienteCita.checkValidity()) {
            seleccionClienteCita.requestSubmit();
        }
    });
}
// Los botones Cliente/Empleado muestran solamente los campos que corresponden a cada cuenta.
// PHP vuelve a validar los permisos: deshabilitar un campo no es una medida de seguridad.
for(const toggle of document.querySelectorAll('.selector-tipo-cuenta')){
    const form=toggle.closest('form');const hidden=toggle.querySelector('[name=tipo_cuenta]');
    const role=form.querySelector('[name=rol]');
    function update(type){
        hidden.value=type; const employee=type==='empleado';
        if(!Array.from(role.options).some(o=>o.value==='')){const empty=document.createElement('option');empty.value='';empty.textContent='No corresponde';role.prepend(empty);}
        if(employee && (!role.value || role.value==='cliente')) role.value='recepcionista'; if(!employee) role.value=''; role.disabled=!employee;
        for(const field of form.querySelectorAll('[name=cargo],[name=horario]')){field.disabled=!employee;field.required=employee;if(!employee)field.value='';}
        for(const button of toggle.querySelectorAll('[data-cuenta]')){const active=button.dataset.cuenta===type;button.classList.toggle('boton-sienra',active);button.classList.toggle('btn-outline-secondary',!active);button.setAttribute('aria-pressed',String(active));}
    }
    toggle.querySelectorAll('[data-cuenta]').forEach(button=>button.addEventListener('click',()=>update(button.dataset.cuenta)));
    // Se aplica al abrir una cuenta existente, no solo después de hacer clic.
    update(hidden.value);
}
const generate=document.getElementById('generar-contrasena');
// Este control existe únicamente en el formulario que permite generar una contraseña.
if(generate)generate.addEventListener('click',()=>{
    // Rechazo de valores sobrantes para no sesgar la selección de caracteres.
    // crypto.getRandomValues obtiene valores adecuados para este uso, en lugar de Math.random.
    function random(max){const a=new Uint32Array(1);const limit=4294967296-(4294967296%max);do{crypto.getRandomValues(a);}while(a[0]>=limit);return a[0]%max;}
    const groups=['ABCDEFGHJKLMNPQRSTUVWXYZ','abcdefghijkmnopqrstuvwxyz','23456789','!@#$%&*+-=?'];
    const alphabet=groups.join('');const chars=groups.map(g=>g[random(g.length)]);
    while(chars.length<20)chars.push(alphabet[random(alphabet.length)]);
    for(let i=chars.length-1;i>0;i--){const j=random(i+1);[chars[i],chars[j]]=[chars[j],chars[i]];}
    // Los caracteres se mezclan antes de unirlos para que el orden no sea siempre el mismo.
    const password=chars.join('');
    // Se completan ambas casillas para que la confirmación coincida con la contraseña generada.
    for(const input of generate.closest('form').querySelectorAll('[name=contrasena],[name=confirmar_contrasena]')) input.value=password;
    document.getElementById('contrasena-generada').textContent='Contraseña generada: '+password;
});

