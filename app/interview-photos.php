<?php
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/image-focus.php';
function ij_interview_photos_ready(): void {
    static $ready=false;
    if(!$ready && ij_live()){ij_db()->exec(file_get_contents(__DIR__.'/../database/interview-photos.sql'));$ready=true;}
}
function ij_interview_photo_blocks(int $postId): array {
    if(!ij_live() || !$postId)return [];
    ij_interview_photos_ready();$s=ij_db()->prepare('SELECT * FROM interview_photo_blocks WHERE post_id=? ORDER BY block_key');$s->execute([$postId]);$blocks=[];
    foreach($s->fetchAll() as $row){$blocks[]=['key'=>(int)$row['block_key'],'layout'=>$row['layout'],'images'=>json_decode($row['images_json'],true,512,JSON_THROW_ON_ERROR),'caption'=>$row['caption'],'credit'=>$row['credit']];}
    return $blocks;
}
function ij_interview_photo_revision(array $blocks): string {return hash('sha256',json_encode($blocks,JSON_THROW_ON_ERROR));}
function ij_interview_photo_metadata(array $blocks): string {
    return json_encode(array_map(fn($b)=>['key'=>$b['key'],'layout'=>$b['layout'],'caption'=>$b['caption'],'credit'=>$b['credit'],'alts'=>array_column($b['images'],'alt'),'focus'=>array_map(fn($image)=>['x'=>(int)($image['focus_x'] ?? 50),'y'=>(int)($image['focus_y'] ?? 50)],$b['images']),'deleted'=>false],$blocks),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}
function ij_interview_photo_prepare(string $raw,array $stored,string $body,array &$newFiles,array &$discardFiles): array {
    if(strlen($raw)>50000)throw new InvalidArgumentException('Los bloques de fotos son demasiado extensos.');
    try{$data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);}catch(JsonException $e){throw new InvalidArgumentException('No se pudieron leer los bloques de fotos. Recargá el editor para revisarlos.');}
    if(!is_array($data) || !array_is_list($data) || count($data)>12)throw new InvalidArgumentException('Podés guardar hasta 12 bloques de fotos por entrevista.');
    $expected=filter_var($_POST['interview_upload_count'] ?? '0',FILTER_VALIDATE_INT);$received=0;
    foreach($_FILES as $name=>$file)if(str_starts_with($name,'interview_photo_') && is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)$received++;
    if($expected===false || $expected!==$received)throw new InvalidArgumentException('No llegaron todas las fotos. Guardá menos imágenes por vez; los bloques existentes se conservan.');
    $existing=[];foreach($stored as $b)$existing[$b['key']]=$b;
    $result=[];$seen=[];$deleted=[];
    foreach($data as $b){
        if(!is_array($b) || !is_int($b['key'] ?? null) || $b['key']<1 || $b['key']>999999 || isset($seen[$b['key']]))throw new InvalidArgumentException('Revisá los identificadores de los bloques de fotos.');
        $key=$b['key'];$seen[$key]=true;$old=$existing[$key] ?? null;
        if(!empty($b['deleted'])){if($old)foreach($old['images'] as $image)$discardFiles[]=$image['src'];$deleted[]=$key;continue;}
        if(!in_array($b['layout'] ?? '',['single','duo','mosaic'],true))throw new InvalidArgumentException('Elegí Foto única o Mosaico para cada bloque.');
        if($old && $old['layout']!==$b['layout'])throw new InvalidArgumentException('Para cambiar la plantilla de un bloque guardado, agregá uno nuevo.');
        foreach(['caption'=>500,'credit'=>240] as $field=>$max)if(!is_string($b[$field] ?? null) || mb_strlen($b[$field])>$max)throw new InvalidArgumentException('Revisá el epígrafe o el crédito del bloque '.$key.'.');
        $count=$b['layout']==='mosaic'?5:($b['layout']==='duo'?2:1);$images=[];
        for($i=0;$i<$count;$i++){
            $alt=$b['alts'][$i] ?? '';if(!is_string($alt) || mb_strlen($alt)>240)throw new InvalidArgumentException('La descripción de cada foto admite hasta 240 caracteres.');
            $src=$old['images'][$i]['src'] ?? '';$new=ij_upload('interview_photo_'.$key.'_'.$i);
            if($new){$newFiles[]=$new;if($src)$discardFiles[]=$src;$src=$new;}
            if(!$src)throw new InvalidArgumentException('Completá las '.($count===1?'foto del bloque ':$count.' fotos del mosaico ').$key.' antes de guardar. Podés quitar el bloque si todavía no tenés las imágenes.');
            $point=$b['focus'][$i] ?? ['x'=>$old['images'][$i]['focus_x'] ?? 50,'y'=>$old['images'][$i]['focus_y'] ?? 50];
            if(!is_array($point))throw new InvalidArgumentException('Revisá el encuadre de la foto.');
            $images[]=['src'=>$src,'alt'=>trim($alt),'focus_x'=>ij_image_focus_value($point['x'] ?? 50),'focus_y'=>ij_image_focus_value($point['y'] ?? 50)];
        }
        $result[]=['key'=>$key,'layout'=>$b['layout'],'images'=>$images,'caption'=>trim($b['caption']),'credit'=>trim($b['credit'])];
    }
    // Omission is never a delete: only the explicit deleted flag can remove a saved block.
    foreach($existing as $key=>$old)if(!isset($seen[$key]))$result[]=$old;
    if(count($result)>12)throw new InvalidArgumentException('La entrevista admite hasta 12 bloques de fotos.');
    $available=array_column($result,'key');
    foreach($deleted as $key)$body=preg_replace('/\[\[fotos:'.$key.'\]\]/u','',$body);
    preg_match_all('/\[\[fotos:([1-9][0-9]{0,5})\]\]/u',$body,$matches);
    foreach($matches[1] as $key)if(!in_array((int)$key,$available,true))throw new InvalidArgumentException('El bloque de fotos '.$key.' no existe. Quitá su marca o insertá un bloque disponible.');
    foreach(preg_split('/\R\s*\R/u',trim($body)) as $part)if(str_contains($part,'[[fotos:') && !preg_match('/^\[\[fotos:[1-9][0-9]{0,5}\]\]$/D',trim($part)))throw new InvalidArgumentException('Insertá cada bloque de fotos en un párrafo propio, separado del texto por una línea en blanco.');
    return [$result,$body];
}
function ij_interview_photo_save(int $postId,array $blocks): void {
    $db=ij_db();$keys=array_column($blocks,'key');
    $s=$db->prepare('SELECT block_key FROM interview_photo_blocks WHERE post_id=?');$s->execute([$postId]);
    foreach($s->fetchAll(PDO::FETCH_COLUMN) as $key)if(!in_array((int)$key,$keys,true)){$d=$db->prepare('DELETE FROM interview_photo_blocks WHERE post_id=? AND block_key=?');$d->execute([$postId,$key]);}
    $s=$db->prepare('INSERT INTO interview_photo_blocks(post_id,block_key,layout,images_json,caption,credit) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE layout=VALUES(layout),images_json=VALUES(images_json),caption=VALUES(caption),credit=VALUES(credit)');
    foreach($blocks as $b)$s->execute([$postId,$b['key'],$b['layout'],json_encode($b['images'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$b['caption'],$b['credit']]);
}
function ij_interview_photo_cleanup(array $paths,bool $checkReferences=true): void {
    foreach(array_unique($paths) as $path){
        if(!preg_match('~^/uploads/[a-f0-9]{32}\.jpg$~D',$path))continue;
        if($checkReferences){
            $db=ij_db();$s=$db->prepare('SELECT 1 FROM posts WHERE image=? LIMIT 1');$s->execute([$path]);if($s->fetchColumn())continue;
            $s=$db->prepare('SELECT 1 FROM authors WHERE photo=? LIMIT 1');$s->execute([$path]);if($s->fetchColumn())continue;
            $s=$db->prepare("SELECT 1 FROM interview_photo_blocks WHERE JSON_SEARCH(images_json,'one',?) IS NOT NULL LIMIT 1");$s->execute([$path]);if($s->fetchColumn())continue;
        }
        $file=__DIR__.'/..'.$path;if(is_file($file) && !unlink($file))error_log('INFO JURIDICA: no se pudo retirar una foto de entrevista.');
    }
}
function ij_interview_photo_html(array $block): string {
    $layout=in_array($block['layout'],['duo','mosaic'],true)?$block['layout']:'single';
    $html='<figure class="interview-photos interview-photos-'.$layout.'"><div class="interview-photo-grid">';
    foreach($block['images'] as $i=>$image)$html.='<div class="interview-photo-cell"><img src="'.ij_e($image['src']).'" alt="'.ij_e($image['alt'] ?: 'Fotografía de la entrevista').'" style="object-position:'.ij_image_position($image).'" loading="lazy"></div>';
    $html.='</div>';
    if($block['caption']!=='' || $block['credit']!=='')$html.='<figcaption>'.ij_e($block['caption']).($block['caption']!=='' && $block['credit']!==''?' · ':'').ij_e($block['credit']).'</figcaption>';
    return $html.'</figure>';
}
function ij_interview_body(array $post): string {
    $blocks=[];foreach(ij_interview_photo_blocks((int)$post['id']) as $block)$blocks[$block['key']]=$block;
    return ij_body($post['body'],true,fn(int $key)=>isset($blocks[$key])?ij_interview_photo_html($blocks[$key]):'');
}
