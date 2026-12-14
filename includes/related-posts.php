<?php
require_once __DIR__.'/../app/related-posts.php';
$relatedPosts=ij_related_posts($noticia);
if(!$relatedPosts)return;
?>
<section class="article-related" aria-labelledby="related-title"><h2 id="related-title">Seguí leyendo</h2><div class="news-grid"><?php foreach($relatedPosts as $item):if(($item['type'] ?? '')==='opinion')require __DIR__.'/related-opinion-card.php';else require __DIR__.'/post-card.php';endforeach;?></div></section>
