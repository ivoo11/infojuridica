<?php
require __DIR__.'/../app/admin.php';$user=ij_require_user();require __DIR__.'/../app/professional-values.php';
$config=ij_professional_values();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    ij_check_csrf();$config['enabled']=isset($_POST['enabled']);$items=[];
    try{
        if(!is_array($_POST['rows'] ?? []) || count($_POST['rows'] ?? [])>40)throw new InvalidArgumentException('La barra admite hasta 40 valores.');
        foreach(($_POST['rows'] ?? []) as $row){
            if(!is_array($row))throw new InvalidArgumentException('Revisá los datos del valor.');
            $item=['enabled'=>isset($row['enabled'])];
            foreach(['name','amount','valid_from','verified_at','source','note'] as $field){if(isset($row[$field]) && !is_string($row[$field]))throw new InvalidArgumentException('Revisá los datos del valor.');$item[$field]=trim($row[$field] ?? '');}
            $items[]=$item;
        }
        $config['items']=$items;ij_save_professional_values($config);header('Location: /admin/valores.php?guardado=1');exit;
    }catch(InvalidArgumentException $e){$error=$e->getMessage();if($items)$config['items']=$items;}
}
$pageTitle='Valores profesionales';require __DIR__.'/_head.php';
?>
<p>La barra muestra únicamente nombre e importe debajo de la navegación. El orden de esta lista es el orden de la barra.</p>
<?php if(isset($_GET['guardado'])):?><p class="success" role="status">Valores guardados.</p><?php endif;?>
<form class="editor" method="post" data-values-editor><input type="hidden" name="csrf" value="<?= ij_csrf() ?>">
<?php if($error):?><p class="error" role="alert"><?= ij_e($error) ?></p><?php endif;?>
<label class="check"><input type="checkbox" name="enabled" <?= !empty($config['enabled'])?'checked':'' ?>>Mostrar barra de valores</label>
<div data-values-rows><?php foreach($config['items'] as $index=>$item):require __DIR__.'/../includes/professional-value-row.php';endforeach;?></div>
<button type="button" data-values-add>Agregar valor</button><p class="help">La fuente, la vigencia y las referencias son internas. Si la vigencia es futura, el valor no se muestra hasta esa fecha. Los importes se editan aquí; no hay actualización automática desde IJ Radar.</p>
<div class="toolbar values-save-actions"><button class="primary" type="submit">Guardar valores</button><a class="button" href="/admin/" data-values-cancel>Cancelar cambios</a></div>
</form>
<?php if(!empty($config['history'])):?><details class="values-history"><summary>Historial de cambios</summary><?php foreach(array_reverse(array_slice($config['history'],-10)) as $revision):?><p><strong><?= ij_e($revision['at']) ?></strong> · <?= !empty($revision['enabled'])?'Barra visible':'Barra oculta' ?></p><ul><?php foreach($revision['items'] as $value):?><li><?= ij_e($value['name']) ?> · <?= ij_e(ij_professional_money($value['amount'])) ?></li><?php endforeach;?></ul><?php endforeach;?></details><?php endif;?>
<template data-values-template><?php $index='__INDEX__';$item=['name'=>'','amount'=>'','valid_from'=>'','verified_at'=>(new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d'),'source'=>'','note'=>'','enabled'=>true];require __DIR__.'/../includes/professional-value-row.php';?></template>
<link rel="stylesheet" href="/assets/css/professional-values-admin.css?v=<?= filemtime(__DIR__.'/../assets/css/professional-values-admin.css') ?>">
<script defer src="/assets/js/professional-values-admin.js?v=<?= filemtime(__DIR__.'/../assets/js/professional-values-admin.js') ?>"></script>
<?php require __DIR__.'/_foot.php'; ?>
