<?php
require_once __DIR__.'/../app/professional-values.php';
try{$professionalValues=ij_professional_visible(ij_professional_values());}catch(Throwable $e){error_log('INFO JURIDICA: barra de valores no disponible.');$professionalValues=[];}
if(!$professionalValues)return;
?>
<link rel="stylesheet" href="/assets/css/professional-values.css?v=<?= filemtime(__DIR__.'/../assets/css/professional-values.css') ?>">
<div class="professional-values" data-professional-values><div class="container"><div class="professional-values-viewport" data-values-viewport tabindex="0" role="region" aria-label="Valores profesionales. Espacio para pausar o continuar; en celular, tocá para pausar y deslizá para recorrer."><div class="professional-values-track" data-values-track><ul class="professional-values-group" data-values-group><?php foreach($professionalValues as $value):?><li><span><?= ij_e($value['name']) ?></span><strong><?= ij_e(ij_professional_money($value['amount'])) ?></strong></li><?php endforeach;?></ul></div></div></div></div>
<script defer src="/assets/js/professional-values.js?v=<?= filemtime(__DIR__.'/../assets/js/professional-values.js') ?>"></script>
