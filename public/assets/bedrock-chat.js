(() => {
  'use strict';
  const button=document.querySelector('#vida-chat-launch');
  const modal=document.querySelector('#vida-chat');
  if(!button||!modal)return;
  const form=modal.querySelector('form'), field=modal.querySelector('textarea');
  const send=form.querySelector('[type=submit]'), email=form.querySelector('[type=email]');
  const consent=form.querySelector('[name=consent]'), identity=form.querySelector('[data-chat-identity]');
  const log=modal.querySelector('[role=log]'), status=modal.querySelector('[role=status]');
  let busy=false,blocked=false,started=false;
  function add(label,value,kind){
    const p=document.createElement('p');p.className='vida-chat-message '+kind;
    const strong=document.createElement('strong');strong.textContent=label+': ';
    p.append(strong,document.createTextNode(value));log.append(p);log.scrollTop=log.scrollHeight;
  }
  fetch('campus.php?vista=chat-publico',{cache:'no-store',credentials:'same-origin'})
    .then(r=>r.ok?r.json():null).then(d=>{if(d?.active)button.hidden=false;}).catch(()=>{});
  button.addEventListener('click',()=>{if(!modal.open)modal.showModal();(started?field:email).focus();});
  modal.querySelector('[data-vida-close]').addEventListener('click',()=>modal.close());
  modal.addEventListener('close',()=>button.focus());
  modal.querySelector('[data-chat-register]').addEventListener('click',()=>{
    modal.close(); document.querySelector('[data-dialog="registro"]')?.click();
  });
  form.addEventListener('submit',async event=>{
    event.preventDefault();if(busy||blocked)return;
    const message=field.value.trim();if(!message)return;
    busy=true;send.disabled=true;status.textContent='El asistente está consultando…';
    try{
      const token=await fetch('campus.php?vista=token',{credentials:'same-origin',cache:'no-store'});
      if(!token.ok)throw Error();
      const {csrf}=await token.json();
      const response=await fetch('campus.php?vista=chat-publico',{method:'POST',credentials:'same-origin',cache:'no-store',
        body:new URLSearchParams({csrf,message,email:email.value,consent:consent.checked?'1':'0'})});
      const data=await response.json();
      if(response.ok&&typeof data.reply==='string'){
        add('Tú',message,'user');add('Vida Plena',data.reply,'assistant');field.value='';
        if(data.started){started=true;identity.hidden=true;email.required=false;consent.required=false;}
      }else add('Vida Plena',typeof data.error==='string'?data.error:'No pudimos responder.','assistant');
      if(data.blocked){blocked=true;field.disabled=true;}
    }catch{add('Vida Plena','No pudimos conectar. Consulta informes por WhatsApp.','assistant');}
    finally{busy=false;send.disabled=blocked;status.textContent='';if(modal.open&&!blocked)field.focus();}
  });
})();
