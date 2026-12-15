<input type="hidden" name="photo_revision" value="<?= ij_e(hash('sha256',$originalPhoto)) ?>">
<input type="hidden" name="photo_x" value="50"><input type="hidden" name="photo_y" value="50"><input type="hidden" name="photo_zoom" value="1"><input type="hidden" name="photo_crop_apply" value="0">
<div class="author-photo-editor" data-author-photo data-source="<?= ij_e($a['photo']) ?>" <?= !$a['photo']?'hidden':'' ?>>
<p class="help">Arrastrá la foto y ajustá el zoom para elegir el retrato. El círculo muestra cómo se verá en la web. Aplicá el recorte con Guardar autor. Para recuperar partes que queden afuera después de guardar, necesitás volver a cargar la foto original.</p>
<div class="author-crop-stage" data-author-stage tabindex="0" role="group" aria-label="Encuadre del retrato. Arrastrá o usá las flechas del teclado."><img data-author-image alt="Vista previa del retrato" draggable="false"><div class="author-crop-mask" aria-hidden="true"></div></div>
<label class="author-zoom">Zoom <output data-author-zoom-label>1×</output><input type="range" data-author-zoom min="1" max="4" step="0.05" value="1"></label>
<button type="button" data-author-center>Centrar foto</button><p class="help" data-author-photo-status role="status" aria-live="polite"></p>
</div>
