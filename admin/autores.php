<?php
require __DIR__.'/../app/admin.php';$user=ij_require_user();$db=ij_db();
require_once __DIR__.'/../app/author-photo.php';
$id=filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT);if ($id===false || $id<0) { http_response_code(404);exit('Autor no encontrado.'); }
$a=['name'=>'','role'=>'','photo'=>''];
if ($id) { $s=$db->prepare('SELECT * FROM authors WHERE id=?');$s->execute([$id]);$a=$s->fetch();if (!$a) { http_response_code(404);exit('Autor no encontrado.'); } }
$error='';$originalPhoto=$a['photo'];$newPhoto='';$crop=['x'=>50,'y'=>50,'zoom'=>'1','apply'=>false];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    ij_check_csrf();$a['name']=ij_field('name');$a['role']=ij_field('role');
    $crop=['x'=>$_POST['photo_x'] ?? '50','y'=>$_POST['photo_y'] ?? '50','zoom'=>$_POST['photo_zoom'] ?? '1','apply'=>ij_field('photo_crop_apply')==='1'];
    try {
        if (!$a['name'] || mb_strlen($a['name'])>120 || mb_strlen($a['role'])>200) throw new InvalidArgumentException('Completá el nombre (hasta 120 caracteres) y cargo (hasta 200).');
        if(($crop['apply'] || (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)) && !hash_equals(hash('sha256',$originalPhoto),ij_field('photo_revision')))throw new InvalidArgumentException('El retrato cambió en otra edición. Recargá el autor antes de guardar el nuevo recorte.');
        $newPhoto=ij_author_photo_crop($originalPhoto,$crop);
        $s=$db->prepare($id ? 'UPDATE authors SET name=?,role=?,photo=? WHERE id=?' : 'INSERT INTO authors (name,role,photo) VALUES (?,?,?)');
        $values=[$a['name'],$a['role'],$newPhoto ?: $originalPhoto];if ($id) $values[]=$id;
        $db->beginTransaction();
        if($id){$lock=$db->prepare('SELECT photo FROM authors WHERE id=? FOR UPDATE');$lock->execute([$id]);if($lock->fetchColumn()!==$originalPhoto)throw new InvalidArgumentException('El retrato cambió mientras editabas. Recargá para revisar la foto actual.');}
        $s->execute($values);$db->commit();$newPhoto='';
        try{if(($values[2] ?? '')!==$originalPhoto)ij_author_photo_remove($originalPhoto);}catch(Throwable $cleanupError){error_log('INFO JURIDICA: no se pudo limpiar el retrato reemplazado.');}
        header('Location: /admin/autores.php?guardado=1');exit;
    } catch (InvalidArgumentException $e) { if($db->inTransaction())$db->rollBack();if($newPhoto)ij_author_photo_remove($newPhoto,false);$newPhoto='';$error=$e->getMessage();$crop=['x'=>50,'y'=>50,'zoom'=>'1','apply'=>false]; }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($newPhoto)ij_author_photo_remove($newPhoto,false);throw $e;}
}
$authors=$db->query('SELECT * FROM authors ORDER BY name')->fetchAll();$pageTitle='Autores';require __DIR__.'/_head.php';
?>
<?php if (isset($_GET['guardado'])): ?><p class="success" role="status">Autor guardado.</p><?php endif; ?>
<form class="editor" method="post" enctype="multipart/form-data"><h2><?= $id?'Editar autor':'Nuevo autor' ?></h2><input type="hidden" name="csrf" value="<?= ij_csrf() ?>"><?php if ($error): ?><p class="error" role="alert"><?= ij_e($error) ?></p><?php endif; ?><label>Nombre<input name="name" value="<?= ij_e($a['name']) ?>" maxlength="120" required></label><label>Cargo o presentación<input name="role" value="<?= ij_e($a['role']) ?>" maxlength="200"></label><label>Fotografía<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><span class="help">JPG, PNG o WebP. Hasta 5 MB y 20 megapíxeles. Se guarda únicamente el retrato recortado.</span></label><?php require __DIR__.'/../includes/author-photo-editor.php'; ?><button class="primary">Guardar autor</button></form>
<div class="post-list"><?php foreach ($authors as $author): ?><article class="post-row"><div><h2><?= ij_e($author['name']) ?></h2><p><?= ij_e($author['role']) ?></p></div><a class="button" href="/admin/autores.php?id=<?= $author['id'] ?>">Editar</a></article><?php endforeach; ?></div>
<link rel="stylesheet" href="/assets/css/author-photo.css?v=<?= filemtime(__DIR__.'/../assets/css/author-photo.css') ?>">
<script defer src="/assets/js/author-photo.js?v=<?= filemtime(__DIR__.'/../assets/js/author-photo.js') ?>"></script>
<?php require __DIR__.'/_foot.php'; ?>
