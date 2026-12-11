(() => {
  'use strict';
  const button=document.querySelector('#vida-chat-launch');
  const modal=document.querySelector('#vida-chat');
  if(!button||!modal)return;
  const form=modal.querySelector('form'), field=modal.querySelector('textarea');
  const send=form.querySelector('[type=submit]'), email=form.querySelector('[type=email]');
  const consent=form.querySelector('[name=consent]'), identity=form.querySelector('[data-chat-identity]');
  const log=modal.querySelector('[role=log]'), status=modal.querySelector('[role=status]');
  const endpoint='campus.php?vista=chat-publico';
  const greeting=log.firstElementChild;
  let busy=false,blocked=false,started=false,ready=false,csrf='';
  function add(label,value,kind){
    const p=document.createElement('p');p.className='vida-chat-message '+kind;
    const strong=document.createElement('strong');strong.textContent=label+': ';
    p.append(strong,document.createTextNode(value));log.append(p);log.scrollTop=log.scrollHeight;
  }
  function syncControls(){
    identity.hidden=started;
    email.required=consent.required=!started;
    email.disabled=consent.disabled=started||busy||!ready;
    field.disabled=blocked||busy||!ready;
    send.disabled=field.disabled;
  }
  async function loadState(){
    busy=true;ready=false;syncControls();status.textContent='Abriendo conversación…';
    try{
      const r=await fetch(endpoint+'&state=1',{cache:'no-store',credentials:'same-origin'});
      if(!r.ok)throw Error();
      const d=await r.json();
      if(!d.active||typeof d.csrf!=='string')throw Error();
      csrf=d.csrf;started=!!d.started;blocked=!!d.blocked;
      log.replaceChildren(greeting);
      for(const t of d.turns||[]){add('Tú',t.question,'user');add('Vida Plena',t.reply,'assistant');}
      ready=true;status.textContent=blocked?'La conversación ha finalizado.':'';
    }catch{status.textContent='Asistente no disponible. Consulta informes por WhatsApp.';}
    finally{busy=false;syncControls();if(modal.open&&ready&&!blocked)(started?field:email).focus();}
  }
  fetch(endpoint,{cache:'no-store',credentials:'same-origin'})
    .then(r=>r.ok?r.json():null).then(d=>{if(d?.active)button.hidden=false;}).catch(()=>{});
  button.addEventListener('click',()=>{
    if(!modal.open)modal.showModal();
    if(!ready&&!busy)loadState();else if(ready&&!blocked)(started?field:email).focus();
  });
  modal.querySelector('[data-vida-close]').addEventListener('click',()=>modal.close());
  modal.addEventListener('close',()=>button.focus());
  modal.querySelector('[data-chat-register]').addEventListener('click',()=>{
    modal.close(); document.querySelector('[data-dialog="registro"]')?.click();
  });
  form.addEventListener('submit',async event=>{
    event.preventDefault();if(busy||blocked||!ready)return;
    const message=field.value.trim();if(!message)return;
    const body=new URLSearchParams({csrf,message});
    if(!started){body.set('email',email.value);body.set('consent',consent.checked?'1':'0');}
    busy=true;syncControls();status.textContent='El asistente está consultando…';
    try{
      const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',body});
      const data=await response.json();
      if(response.ok&&typeof data.reply==='string'){
        add('Tú',message,'user');add('Vida Plena',data.reply,'assistant');field.value='';
        if(data.started){started=true;email.value='';consent.checked=false;}
      }else add('Vida Plena',typeof data.error==='string'?data.error:'No pudimos responder.','assistant');
      if(data.blocked)blocked=true;
      if(response.status===403)ready=false;
    }catch{add('Vida Plena','No pudimos conectar. Consulta informes por WhatsApp.','assistant');}
    finally{
      busy=false;syncControls();status.textContent=blocked?'La conversación ha finalizado.':(!ready?'Cierra y vuelve a abrir el chat.':'');
      if(modal.open&&!field.disabled)field.focus();
    }
  });
  syncControls();
})();
