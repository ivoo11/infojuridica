<?php
require_once __DIR__.'/content.php';
require_once __DIR__.'/events.php';
require_once __DIR__.'/professional-values.php';
function ij_newsletters_ready(): void {
    static $ready=false;
    if (!$ready) { ij_db()->exec(file_get_contents(__DIR__.'/../database/newsletters.sql'));ij_db()->exec(file_get_contents(__DIR__.'/../database/newsletter-options.sql')); $ready=true; }
}
function ij_newsletter(int $id): ?array {
    ij_newsletters_ready();
    $s=ij_db()->prepare('SELECT n.*, COALESCE(o.include_debate,1) include_debate, COALESCE(v.include_values,1) include_values FROM newsletters n LEFT JOIN newsletter_options o ON o.edition_id=n.id LEFT JOIN newsletter_values_options v ON v.edition_id=n.id WHERE n.id=?'); $s->execute([$id]);
    $row=$s->fetch();
    if (!$row) return null;
    $row['ids']=json_decode($row['post_ids'],true,512,JSON_THROW_ON_ERROR);
    return $row;
}
function ij_newsletter_values(array $input, array $available): array {
    $subject=$input['subject'] ?? ''; $intro=$input['introduction'] ?? ''; $ids=$input['posts'] ?? [];
    if (!is_string($subject) || !is_string($intro) || !is_array($ids)) throw new InvalidArgumentException('Revisá los campos de la edición.');
    $subject=trim($subject); $intro=trim($intro);
    if ($subject==='' || mb_strlen($subject)>190 || preg_match('/[\r\n]/',$subject)) throw new InvalidArgumentException('Completá un asunto de hasta 190 caracteres, en una sola línea.');
    if (mb_strlen($intro)>3000) throw new InvalidArgumentException('La introducción puede tener hasta 3000 caracteres.');
    if (count($ids)>5) throw new InvalidArgumentException('Elegí una principal y hasta cuatro noticias más.');
    $allowed=array_column($available,'id'); $chosen=[];
    foreach ($ids as $id) {
        if (!is_string($id) || !preg_match('/^\d+$/D',$id)) throw new InvalidArgumentException('Elegí una publicación válida.');
        if ($id==='0') continue;
        $id=(int)$id;
        if (!in_array($id,array_map('intval',$allowed),true)) throw new InvalidArgumentException('Una noticia ya no está publicada. Reemplazala antes de guardar.');
        if (in_array($id,$chosen,true)) throw new InvalidArgumentException('Una noticia está repetida. Elegí otra o dejá ese lugar vacío.');
        $chosen[]=$id;
    }
    if (!$chosen || empty($ids[0]) || $ids[0]==='0') throw new InvalidArgumentException('Elegí la noticia principal.');
    return ['subject'=>$subject,'introduction'=>$intro,'ids'=>$chosen,'include_agenda'=>isset($input['include_agenda']) ? 1 : 0,'include_debate'=>isset($input['include_debate']) ? 1 : 0,'include_values'=>isset($input['include_values']) ? 1 : 0];
}
function ij_newsletter_posts(array $edition): array {
    $posts=[];
    foreach (ij_posts('news') as $post) $posts[(int)$post['id']]=$post;
    $selected=[];
    foreach ($edition['ids'] as $id) if (isset($posts[(int)$id])) $selected[]=$posts[(int)$id];
    return $selected;
}
function ij_newsletter_debate(array $edition,array $selected): ?array {
    if(empty($edition['include_debate']))return null;
    $news=ij_posts('news');$id=ij_home_debate_id($news);
    if($id===null || in_array($id,array_map(fn($p)=>(int)$p['id'],$selected),true))return null;
    foreach($news as $post)if((int)$post['id']===$id)return $post;
    return null;
}
function ij_newsletter_values_block(array $edition): array {
    if(empty($edition['include_values']))return [];
    return array_map(fn($item)=>['name'=>$item['name'],'amount'=>$item['amount']],ij_professional_visible(ij_professional_values()));
}
function ij_newsletter_save_options(int $editionId,array $values): void {
    $s=ij_db()->prepare('INSERT INTO newsletter_options(edition_id,include_debate) VALUES(?,?) ON DUPLICATE KEY UPDATE include_debate=VALUES(include_debate)');
    $s->execute([$editionId,!empty($values['include_debate']) ? 1 : 0]);
    $s=ij_db()->prepare('INSERT INTO newsletter_values_options(edition_id,include_values) VALUES(?,?) ON DUPLICATE KEY UPDATE include_values=VALUES(include_values)');
    $s->execute([$editionId,!empty($values['include_values']) ? 1 : 0]);
}
function ij_newsletter_url(string $path): string {
    if (preg_match('~^https?://~i',$path)) return $path;
    return 'https://infojuridica.com.ar/'.ltrim($path,'/');
}

// Called by the future SMTP worker: never render an outgoing email without a personal opt-out link.
function ij_newsletter_email(int $editionId,int $subscriberId): array {
    require_once __DIR__.'/subscriptions.php';
    $edition=ij_newsletter($editionId);
    if (!$edition) throw new InvalidArgumentException('La edición no existe.');
    $posts=ij_newsletter_posts($edition);
    if (!$posts || count($posts)!==count($edition['ids'])) throw new InvalidArgumentException('Revisá las publicaciones de la edición antes de enviar.');
    $events=$edition['include_agenda'] ? array_slice(ij_upcoming_events(),0,3) : [];
    $debate=ij_newsletter_debate($edition,$posts);
    $newsletterValues=ij_newsletter_values_block($edition);
    $unsubscribeUrl=ij_subscription_unsubscribe_url($subscriberId);
    $newsletterIsEmail=true;
    ob_start();
    try { require __DIR__.'/../includes/newsletter-template.php';$html=ob_get_clean(); }
    catch (Throwable $e) { ob_end_clean();throw $e; }
    return ['subject'=>$edition['subject'],'html'=>$html,'unsubscribe_url'=>$unsubscribeUrl,'headers'=>['List-Unsubscribe'=>'<'.$unsubscribeUrl.'>','List-Unsubscribe-Post'=>'List-Unsubscribe=One-Click']];
}
