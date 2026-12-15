<section id="interviewPhotosEditor" class="interview-photos-editor" aria-labelledby="interviewPhotosTitle" <?= $p['type']!=='interview'?'hidden':'' ?> data-upload-limit="<?= max(1,(int)ini_get('max_file_uploads')) ?>">
<h2 id="interviewPhotosTitle">Fotos dentro de la entrevista</h2>
<p class="help">Agregá los bloques que necesites y usá Insertar aquí para ubicarlos entre párrafos. Las fotos se guardan con la publicación.</p>
<input type="hidden" name="interview_blocks" value="<?= ij_e($photoMetadata) ?>">
<input type="hidden" name="interview_photos_revision" value="<?= ij_e($photoRevision) ?>">
<input type="hidden" name="interview_upload_count" value="0">
<script type="application/json" id="interviewSavedPhotos"><?= json_encode($photoBlocks,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
<div class="interview-photo-blocks" data-photo-blocks></div>
<div class="editor-tools"><button type="button" data-add-photo="single">Agregar foto única</button><button type="button" data-add-photo="duo">Agregar mosaico de 2 fotos</button><button type="button" data-add-photo="mosaic">Agregar mosaico de 5 fotos</button></div>
<p class="help">Quitar una marca del cuerpo oculta ese bloque al guardar, pero conserva sus fotos para reinsertarlo. Eliminar bloque y sus fotos es una acción aparte y se aplica al guardar.</p>
<p class="help">JPG, PNG o WebP, hasta 5 MB por foto. Las fotos nuevas sin guardar deben seleccionarse de nuevo si cerrás el editor o vence la sesión.</p>
<noscript><p class="error">Activá JavaScript para agregar y editar bloques de fotos. Los bloques guardados se conservan.</p></noscript>
</section>
<link rel="stylesheet" href="/assets/css/interview-photos.css?v=<?= filemtime(__DIR__.'/../assets/css/interview-photos.css') ?>">
<link rel="stylesheet" href="/assets/css/interview-photos-editor.css?v=<?= filemtime(__DIR__.'/../assets/css/interview-photos-editor.css') ?>">
