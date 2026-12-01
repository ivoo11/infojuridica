<div class="image-focus-editor" data-image-focus data-source="<?= ij_e($p['image']) ?>" <?= !$p['image'] ? 'hidden' : '' ?>>
<p class="image-focus-title">Encuadre de la foto</p>
<p class="help">Arrastrá la foto para ajustar qué parte se ve. También podés usar los controles. Se aplica al guardar la publicación.</p>
<div class="image-focus-stage" data-focus-stage><img data-focus-image alt="Vista previa del encuadre de la noticia" draggable="false"></div>
<div class="image-focus-controls">
<label>Horizontal<input type="range" name="focus_x" min="0" max="100" step="1" value="<?= (int)$focus['focus_x'] ?>"></label>
<label>Vertical<input type="range" name="focus_y" min="0" max="100" step="1" value="<?= (int)$focus['focus_y'] ?>"></label>
</div>
<div class="image-focus-bottom"><button type="button" data-focus-reset>Centrar foto</button><span class="help">La imagen original se conserva. Solo se mueve cuando el formato necesita recortarla.</span></div>
<details class="image-focus-card"><summary>Ver encuadre en las tarjetas de la web</summary><div><img data-focus-image alt="Vista previa en tarjeta" draggable="false"></div></details>
</div>
