<?php
require_once __DIR__.'/bootstrap.php';
function ij_debates_ready(): void {
    static $ready=false;
    if(!$ready && ij_live()){ij_db()->exec(file_get_contents(__DIR__.'/../database/debates.sql'));$ready=true;}
}
function ij_is_debate(int $id): bool {
    ij_debates_ready();$s=ij_db()->prepare('SELECT post_id FROM post_debates WHERE post_id=?');$s->execute([$id]);return $s->fetchColumn()!==false;
}
