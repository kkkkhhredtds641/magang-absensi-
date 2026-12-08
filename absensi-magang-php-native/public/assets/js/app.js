document.addEventListener('DOMContentLoaded',()=>{
 const sidebar=document.querySelector('.sidebar');
 const toggle=document.querySelector('[data-menu-toggle]');
 if(toggle&&sidebar){toggle.addEventListener('click',()=>{const isOpen=sidebar.classList.toggle('open');toggle.setAttribute('aria-expanded',String(isOpen));toggle.setAttribute('aria-label',isOpen?'Tutup menu navigasi':'Buka menu navigasi');});}
 document.addEventListener('click',e=>{if(window.innerWidth<=760&&sidebar&&sidebar.classList.contains('open')&&!sidebar.contains(e.target)&&!toggle?.contains(e.target)){sidebar.classList.remove('open');if(toggle){toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Buka menu navigasi');}}});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&sidebar&&sidebar.classList.contains('open')){sidebar.classList.remove('open');if(toggle){toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Buka menu navigasi');toggle.focus();}}});
 document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm||'Yakin ingin melanjutkan?'))e.preventDefault()}));
 document.querySelectorAll('.alert:not(.error)').forEach(el=>setTimeout(()=>{el.style.transition='opacity .4s';el.style.opacity='0';setTimeout(()=>el.remove(),450)},4500));
 const restoreButtons=()=>document.querySelectorAll('button[data-original-text]').forEach(b=>{b.innerHTML=b.dataset.originalText;b.disabled=false;delete b.dataset.originalText;});
 document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',e=>{
  if(e.defaultPrevented||form.hasAttribute('data-no-loading'))return;
  const btn=e.submitter||form.querySelector('button[type="submit"],button:not([type])');
  if(!btn||btn.hasAttribute('data-no-loading'))return;
  setTimeout(()=>{if(e.defaultPrevented)return;btn.dataset.originalText=btn.innerHTML;btn.innerHTML='Memproses...';btn.disabled=true;},0);
 }));
 window.addEventListener('pageshow',e=>{if(e.persisted)restoreButtons();});
});
