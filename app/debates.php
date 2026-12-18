<?php
require_once __DIR__.'/bootstrap.php';
function ij_debates_ready(): void {
    static $ready=false;
    if(!$ready && ij_live()){ij_db()->exec(file_get_contents(__DIR__.'/../database/debates.sql'));$ready=true;}
}
function ij_is_debate(int $id): bool {
    ij_debates_ready();$s=ij_db()->prepare('SELECT post_id FROM post_debates WHERE post_id=?');$s->execute([$id]);return $s->fetchColumn()!==false;
}

function ij_home_debate_id(array $news): ?int {
    $debates=array_values(array_filter($news,fn($p)=>!empty($p['is_debate'])));
    usort($debates,fn($a,$b)=>strcmp($b['fecha'],$a['fecha']) ?: ($b['id']<=>$a['id']));
    return $debates ? (int)$debates[0]['id'] : null;
}
function ij_home_news_eligible(array $news): array {
    $debateId=ij_home_debate_id($news);
    return array_values(array_filter($news,fn($p)=>(int)$p['id']!==$debateId));
}
