<?php
require_once __DIR__.'/../app/content.php';
$items=array_values(array_filter(ij_posts('news'),fn($p)=>!empty($p['is_debate'])));
$pages=max(1,(int)ceil(count($items)/6));
$page=min($pages,max(1,(int)filter_var($_GET['pagina'] ?? 1,FILTER_VALIDATE_INT)));
$seoPage=$page;$seoCanonical='/debates/'.($page>1?'?pagina='.$page:'');
$noticia=['titulo'=>'Todos los debates','bajada'=>'Distintas miradas sobre los temas que atraviesan la abogacía.'];
require __DIR__.'/../includes/listing-head.php';
?>
<link rel="stylesheet" href="/assets/css/debates.css?v=<?= filemtime(__DIR__.'/../assets/css/debates.css') ?>">
<?php require __DIR__.'/../includes/header.php'; ?>
<main class="container listing-page debate-archive">
<header class="listing-heading"><h1>Todos los debates</h1></header>
<div class="debate-list">
<?php foreach(array_slice($items,($page-1)*6,6) as $debate): ?>
<article><a class="debate-feature" href="<?= ij_e($debate['url']) ?>">
<div class="debate-copy"><h2><?= ij_e($debate['titulo']) ?></h2><p class="summary"><?= ij_e($debate['bajada']) ?></p><time class="meta" datetime="<?= ij_e($debate['fecha']) ?>"><?= ij_date($debate['fecha']) ?></time></div>
<div class="debate-image"><img src="<?= ij_e($debate['imagen']) ?>" alt="<?= ij_e($debate['image_alt'] ?? '') ?>" style="object-position:<?= ij_image_position($debate) ?>" loading="lazy"></div>
</a></article>
<?php endforeach; ?>
</div>
<?php if(!$items): ?><p>Todavía no hay debates publicados.</p><?php endif; ?>
<?php $paginationCurrent=$page;$paginationTotal=$pages;$paginationBase='/debates/';require __DIR__.'/../includes/pagination.php'; ?>
</main>
<?php require __DIR__.'/../includes/footer.php'; ?>
<script src="/assets/js/app.js?v=<?= filemtime(__DIR__.'/../assets/js/app.js') ?>"></script>
<script src="/assets/js/navigation.js?v=<?= filemtime(__DIR__.'/../assets/js/navigation.js') ?>"></script></body></html>
