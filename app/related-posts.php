<?php
require_once __DIR__.'/content.php';
function ij_person_name(string $name): string {
    return trim(preg_replace('/^(?:(?:dr|dra|doctor|doctora|abog|abogada|abogado|prof|profesor|profesora|lic)\.?\s+)+/iu','',trim($name)));
}
function ij_person_key(string $text): string {
    $text=strtr(mb_strtolower($text),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',str_replace('**','',$text)));
}
function ij_mentions_person(array $post,string $name): bool {
    $name=ij_person_key(ij_person_name($name));
    if(count(explode(' ',$name))<2)return false;
    $text=ij_person_key(($post['title'] ?? '').' '.($post['summary'] ?? '').' '.($post['body'] ?? ''));
    return str_contains(' '.$text.' ',' '.$name.' ');
}
function ij_related_posts(array $post): array {
    $type=$post['type'] ?? 'news';$result=[];
    if(ij_live()){
        if($type==='opinion'){
            $name=ij_person_name($post['author_name'] ?? '');$parts=preg_split('/\s+/u',$name,-1,PREG_SPLIT_NO_EMPTY);
            if(count($parts)>=2){
                $term='%'.implode('%',array_map(fn($part)=>str_replace(['!','%','_'],['!!','!%','!_'],$part),$parts)).'%';
                $s=ij_db()->prepare(ij_select()." WHERE p.status='published' AND p.published_at<=UTC_TIMESTAMP() AND p.type='news' AND CONCAT_WS(' ',p.title,p.summary,p.body) LIKE ? ESCAPE '!' ORDER BY p.published_at DESC,p.id DESC");$s->execute([$term]);
                while(($row=$s->fetch()) && count($result)<3){if(ij_mentions_person($row,$name))$result[]=ij_post_map($row);}
            }
            $limit=3-count($result);
            if($limit){$s=ij_db()->prepare(ij_select()." WHERE p.status='published' AND p.published_at<=UTC_TIMESTAMP() AND p.id<>? AND p.type='opinion' ORDER BY p.published_at DESC,p.id DESC LIMIT ".$limit);$s->execute([(int)$post['id']]);$result=array_merge($result,array_map('ij_post_map',$s->fetchAll()));}
            return $result;
        }
        $s=ij_db()->prepare(ij_select()." WHERE p.status='published' AND p.published_at<=UTC_TIMESTAMP() AND p.id<>? AND p.type=? ORDER BY (p.category_id=?) DESC,p.published_at DESC,p.id DESC LIMIT 3");
        $s->execute([(int)$post['id'],$type,(int)($post['category_id'] ?? 0)]);
        return array_map('ij_post_map',$s->fetchAll());
    }
    return array_slice(array_values(array_filter(ij_posts($type),fn($item)=>(int)$item['id']!==(int)$post['id'])),0,3);
}
