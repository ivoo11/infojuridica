(() => {
 const form=document.querySelector('[data-values-editor]');if(!form)return;
 const rows=form.querySelector('[data-values-rows]');
 const template=document.querySelector('[data-values-template]');
 let index=rows.children.length;
 const snapshot=()=>JSON.stringify([...new FormData(form)]);
 const initial=snapshot();
 function order(){[...rows.children].forEach((row,i,list)=>{row.querySelector('[data-value-up]').disabled=i===0;row.querySelector('[data-value-down]').disabled=i===list.length-1;});form.querySelector('[data-values-add]').disabled=rows.children.length>=40;}
 form.querySelector('[data-values-add]').addEventListener('click',()=>{rows.insertAdjacentHTML('beforeend',template.innerHTML.replaceAll('__INDEX__',String(index++)));order();rows.lastElementChild.querySelector('input').focus();});
 rows.addEventListener('click',event=>{const button=event.target.closest('button');if(!button)return;const row=button.closest('[data-value-row]');if(button.hasAttribute('data-value-remove'))row.remove();else if(button.hasAttribute('data-value-up')&&row.previousElementSibling)rows.insertBefore(row,row.previousElementSibling);else if(button.hasAttribute('data-value-down')&&row.nextElementSibling)rows.insertBefore(row.nextElementSibling,row);order();});
 form.querySelector('[data-values-cancel]').addEventListener('click',event=>{if(snapshot()!==initial&&!confirm('¿Descartar los cambios sin guardar? Los valores publicados se conservan.'))event.preventDefault();});
 form.addEventListener('invalid',event=>{const details=event.target.closest('details');if(details)details.open=true;},true);
 order();
})();
