<?php
$debates=array_values(array_filter($homeNews ?? ij_posts('news'),fn($p)=>!empty($p['is_debate'])));
if(!$debates)return;
usort($debates,fn($a,$b)=>strcmp($b['fecha'],$a['fecha']) ?: ($b['id']<=>$a['id']));
$debate=$debates[0];
?>
<section class="section home-debate" id="el-debate" aria-labelledby="debateTitle"><div class="container">
<div class="section-header"><h2 class="section-title" id="debateTitle">El Debate</h2></div>
<article><a class="debate-feature" href="<?= ij_e($debate['url']) ?>">
<div class="debate-copy"><h3><?= ij_e($debate['titulo']) ?></h3><p class="summary"><?= ij_e($debate['bajada']) ?></p><time class="meta" datetime="<?= ij_e($debate['fecha']) ?>"><?= ij_date($debate['fecha']) ?></time></div>
<div class="debate-image"><img src="<?= ij_e($debate['imagen']) ?>" alt="<?= ij_e($debate['image_alt'] ?? '') ?>" style="object-position:<?= ij_image_position($debate) ?>" loading="lazy"></div>
</a></article></div></section>
