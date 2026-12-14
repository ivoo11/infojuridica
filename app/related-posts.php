<?php
require_once __DIR__.'/content.php';
function ij_related_posts(array $post): array {
    $type=$post['type'] ?? 'news';
    if(ij_live()){
        $s=ij_db()->prepare(ij_select()." WHERE p.status='published' AND p.published_at<=UTC_TIMESTAMP() AND p.id<>? AND p.type=? ORDER BY (p.category_id=?) DESC,p.published_at DESC,p.id DESC LIMIT 3");
        $s->execute([(int)$post['id'],$type,(int)($post['category_id'] ?? 0)]);
        return array_map('ij_post_map',$s->fetchAll());
    }
    return array_slice(array_values(array_filter(ij_posts($type),fn($item)=>(int)$item['id']!==(int)$post['id'])),0,3);
}
