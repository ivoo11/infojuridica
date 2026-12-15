<?php
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/image-focus.php';
function ij_author_photo_file(string $path): ?string {
    if(!preg_match('~^/uploads/[a-f0-9]{32}\.(?:jpg|png|webp)$~D',$path))return null;
    $directory=realpath(__DIR__.'/../uploads');$file=realpath(__DIR__.'/..'.$path);
    return $directory && $file && dirname($file)===$directory && is_file($file)?$file:null;
}
function ij_author_photo_crop(string $existing,array $crop): string {
    $f=$_FILES['photo'] ?? null;$uploaded=is_array($f) && ($f['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    if(!$uploaded && empty($crop['apply']))return '';
    if($uploaded){
        if(($f['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || ($f['size'] ?? 0)>5*1024*1024 || !is_uploaded_file($f['tmp_name']))throw new InvalidArgumentException('La foto debe pesar hasta 5 MB.');
        $file=$f['tmp_name'];
    }else{$file=ij_author_photo_file($existing);if(!$file)throw new InvalidArgumentException('Para recortar este retrato, volvé a cargar la foto.');}
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);$info=getimagesize($file);
    if(!in_array($mime,['image/jpeg','image/png','image/webp'],true) || !$info)throw new InvalidArgumentException('Usá una foto JPG, PNG o WebP válida.');
    if($info[0]>8000 || $info[1]>8000 || $info[0]*$info[1]>20000000)throw new InvalidArgumentException('La imagen excede el tamaño permitido (20 megapíxeles).');
    $x=ij_image_focus_value($crop['x']);$y=ij_image_focus_value($crop['y']);
    $zoom=filter_var($crop['zoom'],FILTER_VALIDATE_FLOAT);
    if($zoom===false || $zoom<1 || $zoom>4)throw new InvalidArgumentException('El zoom debe estar entre 1 y 4.');
    $source=imagecreatefromstring(file_get_contents($file));if(!$source)throw new InvalidArgumentException('No se pudo leer la foto.');
    try{
        if($mime==='image/jpeg' && function_exists('exif_read_data')){
            $exif=@exif_read_data($file);$orientation=(int)($exif['Orientation'] ?? 1);
            if(in_array($orientation,[2,5,7],true))imageflip($source,IMG_FLIP_HORIZONTAL);
            elseif($orientation===4)imageflip($source,IMG_FLIP_VERTICAL);
            $angle=match($orientation){3=>180,5,8=>90,6,7=>-90,default=>0};
            if($angle){$rotated=imagerotate($source,$angle,0);if(!$rotated)throw new InvalidArgumentException('No se pudo orientar la foto.');imagedestroy($source);$source=$rotated;}
        }
        $width=imagesx($source);$height=imagesy($source);$side=max(1,(int)round(min($width,$height)/$zoom));
        $left=(int)round(($width-$side)*$x/100);$top=(int)round(($height-$side)*$y/100);$size=min(800,$side);
        $target=imagecreatetruecolor($size,$size);$white=imagecolorallocate($target,255,255,255);imagefill($target,0,0,$white);
        imagecopyresampled($target,$source,0,0,$left,$top,$size,$size,$side,$side);
        $path='/uploads/'.bin2hex(random_bytes(16)).'.jpg';
        if(!is_dir(__DIR__.'/../uploads') || !is_writable(__DIR__.'/../uploads') || !imagejpeg($target,__DIR__.'/..'.$path,88)){imagedestroy($target);throw new InvalidArgumentException('No se pudo guardar el retrato recortado.');}
        imagedestroy($target);return $path;
    }finally{imagedestroy($source);}
}
function ij_author_photo_remove(string $path,bool $references=true): void {
    $file=ij_author_photo_file($path);if(!$file)return;
    if($references){
        $db=ij_db();foreach(['SELECT 1 FROM authors WHERE photo=? LIMIT 1','SELECT 1 FROM posts WHERE image=? LIMIT 1'] as $query){$s=$db->prepare($query);$s->execute([$path]);if($s->fetchColumn())return;}
        $s=$db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='interview_photo_blocks'");
        if($s->fetchColumn()){$s=$db->prepare("SELECT 1 FROM interview_photo_blocks WHERE JSON_SEARCH(images_json,'one',?) IS NOT NULL LIMIT 1");$s->execute([$path]);if($s->fetchColumn())return;}
    }
    if(!unlink($file))error_log('INFO JURIDICA: no se pudo retirar el retrato reemplazado.');
}
