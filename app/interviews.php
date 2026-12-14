<?php
require_once __DIR__.'/bootstrap.php';
function ij_interviews_ready(): void {
    static $ready=false;
    if(!$ready && ij_live()){ij_db()->exec(file_get_contents(__DIR__.'/../database/interviews.sql'));$ready=true;}
}
function ij_is_interview(int $id): bool {
    ij_interviews_ready();$s=ij_db()->prepare('SELECT post_id FROM post_interviews WHERE post_id=?');$s->execute([$id]);return $s->fetchColumn()!==false;
}
