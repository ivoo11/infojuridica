<?php
$debateNews=$homeNews ?? ij_posts('news');
$debateId=ij_home_debate_id($debateNews);$debate=null;
foreach($debateNews as $post)if((int)$post['id']===$debateId){$debate=$post;break;}
if(!$debate)return;
?>
<section class="section home-debate" id="el-debate" aria-labelledby="debateTitle"><div class="container">
<div class="section-header"><h2 class="section-title" id="debateTitle">El Debate</h2></div>
<article><a class="debate-feature" href="<?= ij_e($debate['url']) ?>">
<div class="debate-copy"><h3><?= ij_e($debate['titulo']) ?></h3><p class="summary"><?= ij_e($debate['bajada']) ?></p><time class="meta" datetime="<?= ij_e($debate['fecha']) ?>"><?= ij_date($debate['fecha']) ?></time></div>
<div class="debate-image"><img src="<?= ij_e($debate['imagen']) ?>" alt="<?= ij_e($debate['image_alt'] ?? '') ?>" style="object-position:<?= ij_image_position($debate) ?>" loading="lazy"></div>
</a></article><div class="home-section-more"><a href="/debates/">Todos los debates</a></div></div></section>
