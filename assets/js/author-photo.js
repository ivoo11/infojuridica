(() => {
 const root=document.querySelector('[data-author-photo]');if(!root)return;
 const form=root.closest('form'),file=form.elements.photo,x=form.elements.photo_x,y=form.elements.photo_y,zoom=form.elements.photo_zoom,apply=form.elements.photo_crop_apply;
 const stage=root.querySelector('[data-author-stage]'),img=root.querySelector('[data-author-image]'),slider=root.querySelector('[data-author-zoom]'),label=root.querySelector('[data-author-zoom-label]'),status=root.querySelector('[data-author-photo-status]');
 let url=null,drag=null,scale=1,overflowX=0,overflowY=0;
 const clamp=n=>Math.max(0,Math.min(100,Math.round(n)));
 function render(){if(!img.naturalWidth||root.hidden)return;const size=stage.getBoundingClientRect().width,side=Math.min(img.naturalWidth,img.naturalHeight)/Number(zoom.value);scale=size/side;overflowX=Math.max(0,img.naturalWidth*scale-size);overflowY=Math.max(0,img.naturalHeight*scale-size);Object.assign(img.style,{width:`${img.naturalWidth*scale}px`,height:`${img.naturalHeight*scale}px`,left:`${-overflowX*Number(x.value)/100}px`,top:`${-overflowY*Number(y.value)/100}px`});label.value=`${Number(zoom.value).toLocaleString('es-AR',{maximumFractionDigits:2})}×`;}
 function changed(){apply.value='1';status.textContent='El recorte se aplicará al guardar el autor.';render();x.dispatchEvent(new Event('input',{bubbles:true}));}
 function load(src){root.hidden=!src;status.textContent='';if(src)img.src=src;else img.removeAttribute('src');}
 img.addEventListener('load',render);img.addEventListener('error',()=>{status.textContent='No se pudo mostrar la foto. Volvé a seleccionarla para recortarla.';});
 file.addEventListener('change',()=>{if(url)URL.revokeObjectURL(url);url=file.files[0]?URL.createObjectURL(file.files[0]):null;x.value=y.value='50';zoom.value=slider.value='1';apply.value=url?'1':'0';load(url||root.dataset.source);if(url)status.textContent='Se guardará el retrato recortado al guardar el autor.';});
 slider.addEventListener('input',()=>{zoom.value=slider.value;changed();});root.querySelector('[data-author-center]').addEventListener('click',()=>{x.value=y.value='50';changed();});
 stage.addEventListener('pointerdown',event=>{if(event.button!==0||!img.naturalWidth)return;render();drag={id:event.pointerId,left:event.clientX,top:event.clientY,x:Number(x.value),y:Number(y.value),overflowX,overflowY};stage.setPointerCapture(event.pointerId);});
 stage.addEventListener('pointermove',event=>{if(!drag||drag.id!==event.pointerId)return;const nx=drag.overflowX>1?clamp(drag.x-(event.clientX-drag.left)/drag.overflowX*100):Number(x.value),ny=drag.overflowY>1?clamp(drag.y-(event.clientY-drag.top)/drag.overflowY*100):Number(y.value);if(nx!==Number(x.value)||ny!==Number(y.value)){x.value=String(nx);y.value=String(ny);changed();}});
 ['pointerup','pointercancel','lostpointercapture'].forEach(name=>stage.addEventListener(name,()=>{drag=null;}));stage.addEventListener('keydown',event=>{const moves={ArrowLeft:['x',5],ArrowRight:['x',-5],ArrowUp:['y',5],ArrowDown:['y',-5]};if(event.key==='Home'){event.preventDefault();x.value=y.value='50';changed();}else if(moves[event.key]){event.preventDefault();const[axis,delta]=moves[event.key],field=axis==='x'?x:y;field.value=String(clamp(Number(field.value)+delta));changed();}});
 new ResizeObserver(render).observe(stage);load(root.dataset.source);
})();
