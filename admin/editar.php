<?php
require __DIR__.'/../app/admin.php';$user=ij_require_user();require_once __DIR__.'/../app/slugs.php';ij_slugs_ready();require_once __DIR__.'/../app/documents.php';ij_documents_ready();
require_once __DIR__.'/../app/image-focus.php';ij_image_focus_ready();
require_once __DIR__.'/../app/interviews.php';ij_interviews_ready();
require_once __DIR__.'/../app/debates.php';ij_debates_ready();
$id=filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT);if ($id===false || $id<0) { http_response_code(404);exit('Publicación no encontrada.'); }
$db=ij_db();$categories=$db->query('SELECT * FROM categories ORDER BY id')->fetchAll();$authors=$db->query('SELECT * FROM authors ORDER BY name')->fetchAll();
$p=['type'=>'news','title'=>'','summary'=>'','body'=>'','category_id'=>$categories[0]['id'],'author_id'=>'','image'=>'','image_alt'=>'','image_caption'=>'','status'=>'draft','published_at'=>null,'featured'=>0,'in_context'=>0,'home_order'=>0];
if ($id) { $s=$db->prepare('SELECT * FROM posts WHERE id=?');$s->execute([$id]);$p=$s->fetch();if (!$p) { http_response_code(404);exit('Publicación no encontrada.'); } }
if($id && in_array($p['type'],['news','interview','debate'],true) && ij_is_interview((int)$id))$p['type']='interview';
if($id && $p['type']==='news' && ij_is_debate((int)$id))$p['type']='debate';
require_once __DIR__.'/../app/editor-recovery.php';
$focus=['focus_x'=>50,'focus_y'=>50];
if($id){$s=$db->prepare('SELECT focus_x,focus_y FROM post_image_focus WHERE post_id=?');$s->execute([$id]);$focus=$s->fetch() ?: $focus;}
require_once __DIR__.'/../app/interview-photos.php';ij_interview_photos_ready();
$photoBlocks=$id ? ij_interview_photo_blocks((int)$id) : [];
$photoMetadata=ij_interview_photo_metadata($photoBlocks);$photoRevision=ij_interview_photo_revision($photoBlocks);$newPhotoFiles=[];$discardPhotoFiles=[];$preparedPhotoBlocks=null;
$recoveryKey=$id ? 'post-'.$id : (is_string($_GET['recovery'] ?? null) && ij_recovery_key('new-'.$_GET['recovery']) ? 'new-'.$_GET['recovery'] : 'new-'.bin2hex(random_bytes(16)));
$document=$id ? ij_document((int)$id) : null;$documentLabel=$document['label'] ?? 'Fallo completo';$newDocument=null;
$slugValue='';if ($id) { $s=$db->prepare('SELECT slug FROM post_urls WHERE post_id=?');$s->execute([$id]);$slugValue=$s->fetchColumn() ?: ''; }
$originalStatus=$p['status'];$originalDate=$p['published_at'];$wasPublic=$originalStatus==='published' && $originalDate && $originalDate<=ij_now();
$pastDateValue='';
$error='';$dateValue=$p['published_at'] ? (new DateTimeImmutable($p['published_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Argentina/Buenos_Aires'))->format('Y-m-d\TH:i') : '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    ij_check_csrf();$documentLabel=ij_field('document_label');$slugValue=ij_field('slug');$dateValue=ij_field('published_at');$pastDateValue=ij_field('backdated_at');
    foreach (['type','title','summary','body','category_id','author_id','image_alt','image_caption'] as $key) $p[$key]=in_array($key,['image_alt','image_caption'],true) && !isset($_POST[$key]) ? $p[$key] : ij_field($key);
    $action=ij_field('action');
    if(isset($_POST['interview_blocks']) && is_string($_POST['interview_blocks']))$photoMetadata=$_POST['interview_blocks'];
    $p['in_context']=isset($_POST['in_context']) ? 1 : 0;
    try {
        if(in_array($p['type'],['news','interview','debate'],true))foreach(['focus_x','focus_y'] as $axis)$focus[$axis]=ij_image_focus_value($_POST[$axis] ?? (string)$focus[$axis]);
        if (!in_array($action,['draft','unlisted','publish','update','schedule','backdate'],true) || !in_array($p['type'],['news','opinion','interview','debate'],true)) throw new InvalidArgumentException('Seleccioná una acción y un tipo válidos.');
        if ($action==='update' && (!$id || !in_array($originalStatus,['published','unlisted'],true))) throw new InvalidArgumentException('Esta publicación todavía no está publicada. Elegí guardar borrador o publicar ahora.');
        $p['status']=$action==='draft' ? 'draft' : ($action==='unlisted' ? 'unlisted' : ($action==='update' ? $originalStatus : 'published'));
        if (!$p['title'] || mb_strlen($p['title'])>240 || mb_strlen($p['summary'])>1000 || mb_strlen($p['body'])>100000) throw new InvalidArgumentException('Agregá un título. Límites: título 240 caracteres, bajada 1000 y cuerpo 100.000.');
        if ($p['status']!=='draft' && (!$p['summary'] || !$p['body'])) throw new InvalidArgumentException('Para publicar, completá la bajada y el cuerpo. Podés guardar un borrador aunque estén pendientes.');
        if (mb_strlen($p['image_alt'])>240 || mb_strlen($p['image_caption'])>500) throw new InvalidArgumentException('El texto alternativo admite 240 caracteres y el epígrafe 500.');
        if (!in_array((string)$p['category_id'],array_map(fn($c)=>(string)$c['id'],$categories),true)) throw new InvalidArgumentException('Seleccioná una categoría válida.');
        if ($p['author_id']!=='' && !in_array((string)$p['author_id'],array_map(fn($a)=>(string)$a['id'],$authors),true)) throw new InvalidArgumentException('Seleccioná un autor válido.');
        if ($p['status']!=='draft' && in_array($p['type'],['opinion','interview'],true) && $p['author_id']==='') throw new InvalidArgumentException('Seleccioná el autor de la columna o la persona entrevistada.');
        if ($action==='schedule') {
            $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$dateValue,new DateTimeZone('America/Argentina/Buenos_Aires'));
            if (!$d || $d->format('Y-m-d\TH:i')!==$dateValue || $d->getTimestamp()<=time()) throw new InvalidArgumentException('Para programar, elegí una fecha y hora futuras.');
            $p['published_at']=$d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } elseif ($action==='backdate') {
            $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$pastDateValue,new DateTimeZone('America/Argentina/Buenos_Aires'));
            if (!$d || $d->format('Y-m-d\TH:i')!==$pastDateValue || $d->getTimestamp()>time()) throw new InvalidArgumentException('Elegí una fecha y hora anteriores o actuales. Para una fecha futura, usá Programar publicación.');
            $p['published_at']=$d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } elseif (in_array($action,['publish','unlisted'],true)) $p['published_at']=$originalDate && $originalDate<=ij_now() ? $originalDate : ij_now();
        else $p['published_at']=$originalDate;
        if($p['type']!=='interview' && preg_match('/\[\[fotos:[1-9][0-9]{0,5}\]\]/u',$p['body']))throw new InvalidArgumentException('Los bloques de fotos son exclusivos de entrevistas. Volvé a Entrevista o quitá sus marcas del cuerpo para cambiar de tipo.');
        if($p['type']==='interview'){
            if(!hash_equals($photoRevision,ij_field('interview_photos_revision')))throw new InvalidArgumentException('Los bloques de fotos cambiaron en otra edición. Guardá una copia del texto y recargá para revisar las fotos actuales.');
            [$preparedPhotoBlocks,$p['body']]=ij_interview_photo_prepare($photoMetadata,$photoBlocks,$p['body'],$newPhotoFiles,$discardPhotoFiles);
        }
        $image=in_array($p['type'],['news','interview','debate'],true) ? ij_upload('image') : null;if ($image) $p['image']=$image;
        if ($p['status']!=='draft' && in_array($p['type'],['news','interview','debate'],true) && !$p['image']) throw new InvalidArgumentException('Agregá una imagen antes de publicar la noticia.');
        if(!$documentLabel || mb_strlen($documentLabel)>160)throw new InvalidArgumentException('El nombre del documento debe tener entre 1 y 160 caracteres.');
        $newDocument=ij_document_upload('document');
        $keys=['type','title','summary','body','category_id','author_id','image','image_alt','image_caption','status','published_at','in_context'];
        $values=array_map(fn($k)=>$k==='type' && in_array($p[$k],['interview','debate'],true) ? 'news' : ($k==='author_id' && $p[$k]==='' ? null : $p[$k]),$keys);
        if ($id) { $s=$db->prepare('UPDATE posts SET '.implode(',',array_map(fn($k)=>$k.'=?',$keys)).',updated_at=UTC_TIMESTAMP() WHERE id=?');$values[]=$id; }
        else $s=$db->prepare('INSERT INTO posts ('.implode(',',$keys).') VALUES ('.implode(',',array_fill(0,count($keys),'?')).')');
        $db->beginTransaction();
        if($p['type']==='interview' && $id){
            $lock=$db->prepare('SELECT id FROM posts WHERE id=? FOR UPDATE');$lock->execute([$id]);
            if(!hash_equals($photoRevision,ij_interview_photo_revision(ij_interview_photo_blocks((int)$id))))throw new InvalidArgumentException('Los bloques de fotos cambiaron en otra edición. Conservá el texto y recargá el editor.');
        }
        $s->execute($values);
        $savedId=$id ?: (int)$db->lastInsertId();
        ij_assign_slug($savedId,$p['title'],$slugValue);
        if($p['type']==='interview'){$s=$db->prepare('INSERT IGNORE INTO post_interviews(post_id) VALUES(?)');$s->execute([$savedId]);}else{$s=$db->prepare('DELETE FROM post_interviews WHERE post_id=?');$s->execute([$savedId]);}
        if($p['type']==='debate'){$s=$db->prepare('INSERT IGNORE INTO post_debates(post_id) VALUES(?)');$s->execute([$savedId]);}else{$s=$db->prepare('DELETE FROM post_debates WHERE post_id=?');$s->execute([$savedId]);}
        if(in_array($p['type'],['news','interview','debate'],true)){$s=$db->prepare('INSERT INTO post_image_focus(post_id,focus_x,focus_y) VALUES(?,?,?) ON DUPLICATE KEY UPDATE focus_x=VALUES(focus_x),focus_y=VALUES(focus_y)');$s->execute([$savedId,$focus['focus_x'],$focus['focus_y']]);}
        if($newDocument){$s=$db->prepare('INSERT INTO post_documents(post_id,filename,label,size_bytes) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE filename=VALUES(filename),label=VALUES(label),size_bytes=VALUES(size_bytes)');$s->execute([$savedId,$newDocument['filename'],$documentLabel,$newDocument['size_bytes']]);}
        elseif(isset($_POST['remove_document'])){$s=$db->prepare('DELETE FROM post_documents WHERE post_id=?');$s->execute([$savedId]);}
        elseif($document){$s=$db->prepare('UPDATE post_documents SET label=? WHERE post_id=?');$s->execute([$documentLabel,$savedId]);}
        if($preparedPhotoBlocks!==null)ij_interview_photo_save($savedId,$preparedPhotoBlocks);
        $db->commit();
        $newPhotoFiles=[];
        try{ij_interview_photo_cleanup($discardPhotoFiles);}catch(Throwable $cleanupError){error_log('INFO JURIDICA: no se pudo completar la limpieza de fotos de entrevista.');}
        ij_recovery_clear((int)$user['id'],$recoveryKey);$_SESSION['editor_saved']='ij-editor-'.$user['id'].'-'.$recoveryKey;
        $notice=['unlisted'=>'oculta','draft'=>'borrador','publish'=>'publicada','update'=>'actualizada','schedule'=>'programada','backdate'=>'publicada'][$action];
        header('Location: /admin/?guardado='.$notice);exit;
    } catch (InvalidArgumentException $e) { if ($db->inTransaction()) $db->rollBack();$error=$e->getMessage();ij_interview_photo_cleanup($newPhotoFiles,false);$newPhotoFiles=[];if($newDocument){$file=ij_document_file($newDocument);if($file)unlink($file);$newDocument=null;} }catch(Throwable $e){if($db->inTransaction())$db->rollBack();ij_interview_photo_cleanup($newPhotoFiles,false);throw $e;}
}
$pageTitle=$id ? 'Editar publicación' : 'Nueva publicación';require __DIR__.'/_head.php';
?>
<div id="editorRecovery" class="editor-recovery" role="status" aria-live="polite"><span id="editorSaveStatus">Los cambios de texto se respaldan automáticamente en este dispositivo.</span><div id="editorRecoveryActions" hidden><button type="button" id="restoreEditor">Recuperar texto</button><button type="button" id="discardEditorRecovery">Descartar respaldo</button></div><a id="editorLogin" hidden href="/admin/login.php?next=<?= rawurlencode('/admin/editar.php'.($id?'?id='.$id:'?recovery='.substr($recoveryKey,4))) ?>">Volver a iniciar sesión y continuar</a></div>
<form class="editor" data-recovery-key="<?= ij_e($recoveryKey) ?>" data-user-id="<?= (int)$user['id'] ?>" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= ij_csrf() ?>">
<?php if ($error): ?><p class="error" role="alert"><?= ij_e($error) ?></p><?php endif; ?>
<div class="form-grid"><label>Tipo<select name="type"><option value="news" <?= $p['type']==='news'?'selected':'' ?>>Noticia</option><option value="interview" <?= $p['type']==='interview'?'selected':'' ?>>Entrevista</option><option value="debate" <?= $p['type']==='debate'?'selected':'' ?>>Debate</option><option value="opinion" <?= $p['type']==='opinion'?'selected':'' ?>>Columna de opinión</option></select></label><label>Categoría<span id="debateCategoryHelp" class="help" <?= $p['type']!=='debate'?'hidden':'' ?>>Clasificación interna: no se muestra en la publicación.</span><select name="category_id"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $p['category_id']==$c['id']?'selected':'' ?>><?= ij_e($c['name']) ?></option><?php endforeach; ?></select></label></div>
<label>Título<input name="title" value="<?= ij_e($p['title']) ?>" maxlength="240" required></label>
<details><summary>Enlace de la publicación</summary><label>Slug<input name="slug" value="<?= ij_e($slugValue) ?>" maxlength="180" placeholder="Se genera automáticamente desde el título"><span class="help">Por ejemplo: biglieri-presento-sus-propuestas. Sin espacios ni tildes. Al editar el título se conserva el enlace. Si cambiás el slug, el enlace anterior redirige al nuevo.</span></label></details>
<label>Bajada<textarea name="summary" rows="3" maxlength="1000"><?= ij_e($p['summary']) ?></textarea></label>
<div class="body-editor"><label for="articleBody">Cuerpo</label><div class="editor-tools" role="group" aria-label="Formato del texto"><button type="button" data-inline="bold"><strong>Negrita</strong></button><button type="button" data-inline="link">Enlace</button><button type="button" data-format="quote">Cita destacada</button><button type="button" data-format="question" <?= $p['type']!=='interview' ? 'hidden' : '' ?>>Pregunta</button><button type="button" data-format="heading">Subtítulo</button><button type="button" data-format="paragraph">Párrafo</button></div><div id="linkEditor" class="editor-link-panel" hidden role="group" aria-label="Editar enlace"><label>Texto del enlace<input id="linkText" maxlength="1000" disabled></label><label>Dirección del enlace<input id="linkUrl" type="url" placeholder="https://" maxlength="2048" disabled></label><p id="linkError" class="error" role="alert" hidden></p><div class="publish-actions"><button type="button" id="applyLink">Aplicar enlace</button><button type="button" id="removeLink" hidden>Quitar enlace</button><button type="button" id="cancelLink">Cancelar</button></div></div><textarea id="articleBody" name="body" rows="14" maxlength="100000"><?= ij_e($p['body']) ?></textarea><p class="help">Seleccioná una palabra o frase y pulsá Negrita (también Ctrl+B o ⌘B). Volvé a pulsarlo para quitarla. Para vincular una palabra o frase, usá Enlace (Ctrl+K o ⌘K). Para citas, subtítulos y preguntas, seleccioná el párrafo. En entrevistas, las preguntas llevan ? al inicio; las respuestas se escriben normalmente.</p><details id="bodyPreview"><summary>Ver formato del texto</summary><div id="bodyPreviewContent" class="editor-body-preview"></div></details></div>
<?php require __DIR__.'/../includes/interview-photos-editor.php'; ?>
<label><span id="publicationPersonLabel"><?= $p['type']==='interview'?'Persona entrevistada':'Autor' ?></span><select name="author_id"><option value=""><?= $p['type']==='interview'?'Seleccioná al entrevistado':'Redacción INFO JURÍDICA' ?></option><?php foreach ($authors as $a): ?><option value="<?= $a['id'] ?>" <?= $p['author_id']==$a['id']?'selected':'' ?>><?= ij_e($a['name']) ?></option><?php endforeach; ?></select><span class="help">Obligatorio para Opinión y Entrevista. Podés cargarlo en <a href="/admin/autores.php">Autores</a>.</span></label>
<p id="interviewHelp" class="help" <?= $p['type']!=='interview' ? 'hidden' : '' ?>>La firma será siempre INFO JURÍDICA. Se usan el nombre y el cargo de Autores; el retrato no se agrega a la nota. Cargá una imagen de la entrevista y mencioná el nombre en el título y el cargo en la bajada.</p>
<p id="opinionImageHelp" class="help" <?= $p['type']!=='opinion' ? 'hidden' : '' ?>>La columna usa el retrato cargado en Autores. Se muestra en círculo junto a la firma; no necesitás una imagen adicional.</p>
<fieldset id="publicationImage" <?= $p['type']==='opinion' ? 'hidden' : '' ?>><legend>Imagen de la publicación</legend><label>Subir o reemplazar imagen<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><span class="help">JPG, PNG o WebP. Hasta 5 MB y 20 megapíxeles. Se optimiza al guardar.</span></label><?php require __DIR__.'/../includes/image-focus-editor.php'; ?><label>Descripción de la imagen<input name="image_alt" maxlength="240" value="<?= ij_e($p['image_alt']) ?>"></label><label>Epígrafe y crédito<input name="image_caption" maxlength="500" value="<?= ij_e($p['image_caption']) ?>"></label></fieldset>
<details class="document-editor"><summary>Adjuntar fallo o documento PDF (opcional)</summary><p class="help">Se mostrará al final de esta publicación, con opciones para ver y descargar. Si no adjuntás un PDF, no aparece ningún bloque.</p><?php if($document):?><p>Documento actual: <?= ij_e($document['label']) ?> · <?= number_format($document['size_bytes']/1024/1024,1,',','.') ?> MB · <a href="/documento.php?id=<?= (int)$id ?>&amp;preview=1" target="_blank" rel="noopener">Ver PDF</a></p><label class="check"><input type="checkbox" name="remove_document">Quitar documento al guardar</label><?php endif;?><label>Nombre del documento<input name="document_label" maxlength="160" value="<?= ij_e($documentLabel) ?>"></label><label><?= $document?'Reemplazar PDF':'Subir PDF' ?><input type="file" name="document" accept="application/pdf,.pdf"><span class="help">Hasta 10 MB. Se guarda al guardar o publicar la nota.</span></label></details>
<fieldset><legend>Dónde aparece en el portal</legend><p>Todas las noticias publicadas aparecen en Últimas noticias por fecha. La principal y las tres laterales se acomodan automáticamente por fecha. Podés elegirlas manualmente y fijar posiciones en <a href="/admin/portada.php" target="_blank" rel="noopener">Portada</a>; las posiciones fijas no se desplazan con nuevas publicaciones.</p><label class="check"><input type="checkbox" name="in_context" <?= $p['in_context']?'checked':'' ?>>Incluir también en En contexto</label><p class="help">Para guías y notas explicativas. Las columnas aparecen en Opinión.</p></fieldset>
<section class="publish-panel" aria-labelledby="publishTitle"><h2 id="publishTitle">Guardar publicación</h2>
<p><?= $originalStatus==='unlisted' ? 'Está oculta: cualquiera que tenga el enlace puede leerla, sin iniciar sesión. No aparece en portada, categorías ni búsqueda.' : ($wasPublic ? 'Está publicada. Guardar cambios conserva su fecha original.' : ($originalStatus==='published' ? 'Está programada. Guardar cambios conserva su fecha de publicación.' : 'El borrador es privado del CMS. También podés compartir una versión oculta para revisión.')) ?></p>
<div class="publish-actions">
<?php if(in_array($originalStatus,['published','unlisted'],true)):?><button type="submit" name="action" value="update" class="primary">Guardar cambios</button><?php endif;?>
<?php if($originalStatus!=='published'):?><button type="submit" name="action" value="publish" <?= $originalStatus==='draft'?'class="primary"':'' ?>>Publicar ahora</button><?php endif;?>
<?php if($originalStatus!=='unlisted'):?><button type="submit" name="action" value="unlisted">Guardar oculta · Solo con enlace</button><?php endif;?>
<button type="submit" name="action" value="draft"><?= $originalStatus==='draft'?'Guardar borrador':'Pasar a borrador privado' ?></button>
<a class="button" id="cancelChanges" href="/admin/">Cancelar cambios</a></div>
<p class="help">Oculta: accesible con su enlace y excluida de los listados del portal. Borrador: accesible únicamente desde el CMS. Los cambios deben guardarse para que se vean en el enlace.</p>
<?php if($id && $originalStatus==='unlisted'):?><p><a class="button" href="<?= ij_e(ij_public_url($p['type'],$slugValue)) ?>" target="_blank" rel="noopener">Abrir enlace para compartir</a></p><?php endif;?>
<details class="schedule-panel"><summary><?= $originalStatus==='published' && !$wasPublic?'Cambiar programación':'Programar para más adelante' ?></summary><label>Fecha y hora de publicación · Argentina<input type="datetime-local" name="published_at" value="<?= ij_e($dateValue) ?>"></label><button type="submit" name="action" value="schedule">Programar publicación</button><p class="help">Permanece oculta hasta la fecha elegida.</p></details>
<details class="schedule-panel" <?= ($action ?? '')==='backdate' ? 'open' : '' ?>><summary>Publicar con fecha anterior</summary><p class="help">Para la carga inicial del archivo. La nota queda visible al guardar, con la fecha elegida, y se ordena por esa fecha en Últimas noticias. Su fecha de creación interna se conserva.</p><label>Fecha y hora que mostrará la nota · Argentina<input type="datetime-local" name="backdated_at" value="<?= ij_e($pastDateValue) ?>"></label><button type="submit" name="action" value="backdate"><?= $wasPublic?'Guardar con esta fecha':'Publicar con esta fecha' ?></button></details></section>
<div class="editor-secondary-actions"><?php if ($id): ?><a class="button button-danger" href="/admin/publicacion-accion.php?id=<?= (int)$id ?>&amp;accion=delete">Eliminar publicación</a> <a class="button" href="/admin/preview.php?id=<?= $id ?>" target="_blank" rel="noopener">Vista previa de la versión guardada</a><?php endif; ?></div></form>
<link rel="stylesheet" href="/assets/css/image-focus.css?v=<?= filemtime(__DIR__.'/../assets/css/image-focus.css') ?>">
<script defer src="/assets/js/image-focus.js?v=<?= filemtime(__DIR__.'/../assets/js/image-focus.js') ?>"></script>
<script defer src="/assets/js/interview-photos-editor.js?v=<?= filemtime(__DIR__.'/../assets/js/interview-photos-editor.js') ?>"></script>
<script defer src="/assets/js/editor.js?v=<?= filemtime(__DIR__.'/../assets/js/editor.js') ?>"></script>
<script defer src="/assets/js/editor-recovery.js?v=<?= filemtime(__DIR__.'/../assets/js/editor-recovery.js') ?>"></script>
<?php require __DIR__.'/_foot.php'; ?>
