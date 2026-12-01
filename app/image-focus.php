<?php
require_once __DIR__.'/bootstrap.php';
function ij_image_focus_ready(): void {
    static $ready=false;
    if(!$ready && ij_live()){ij_db()->exec(file_get_contents(__DIR__.'/../database/post-image-focus.sql'));$ready=true;}
}
function ij_image_focus_value($value): int {
    if(!is_string($value) && !is_int($value))throw new InvalidArgumentException('El encuadre debe estar entre 0 y 100.');
    $number=filter_var($value,FILTER_VALIDATE_INT);
    if($number===false || $number<0 || $number>100)throw new InvalidArgumentException('El encuadre debe estar entre 0 y 100.');
    return $number;
}
function ij_image_position(array $post): string {
    return max(0,min(100,(int)($post['focus_x'] ?? 50))).'% '.max(0,min(100,(int)($post['focus_y'] ?? 50))).'%';
}
