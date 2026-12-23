<?php
require_once __DIR__.'/bootstrap.php';
function ij_analytics_config(): array {
    $defaults=require __DIR__.'/../config/analytics.php';
    $path=getenv('INFOJURIDICA_ANALYTICS_CONFIG') ?: __DIR__.'/../config/analytics.local.php';
    return is_file($path) ? array_replace($defaults,require $path) : $defaults;
}
function ij_analytics_policy_ready(array $c): bool {
    return !empty($c['privacy_reviewed']) && trim($c['controller'] ?? '')!=='' && trim($c['address'] ?? '')!=='' && filter_var($c['privacy_email'] ?? '',FILTER_VALIDATE_EMAIL)!==false;
}
function ij_analytics_enabled(array $c): bool {
    return !empty($c['enabled']) && !empty($c['google_settings_verified']) && ij_analytics_policy_ready($c) && preg_match('/^G-[A-Z0-9]+$/D',$c['measurement_id'] ?? '')===1;
}
// Only predefined public routes. Never return user-provided URL parts, titles, queries or referrers.
function ij_analytics_page(array $server,array $context=[]): ?array {
    if(($server['HTTP_HOST'] ?? '')!=='infojuridica.com.ar' || ($server['HTTPS'] ?? '')!=='on' || ($server['REQUEST_METHOD'] ?? '')!=='GET')return null;
    if(!empty($context['preview']) || !empty($context['unlisted']) || (isset($_SESSION['user_id']) && $_SESSION['user_id']))return null;
    $uri=$server['REQUEST_URI'] ?? '';if(!is_string($uri) || strlen($uri)>4096 || preg_match('/[\x00-\x20]/',$uri))return null;
    $path=parse_url($uri,PHP_URL_PATH);if(!is_string($path))return null;
    $query=[];parse_str(parse_url($uri,PHP_URL_QUERY) ?? '',$query);
    $fixed=['/'=>'Inicio','/noticias/'=>'Todas las noticias','/justicia/'=>'Justicia','/profesion/'=>'Profesión','/colegiatura/'=>'Colegiatura','/universidades/'=>'Universidades','/opinion/'=>'Opinión','/agenda/'=>'Agenda'];
    if(isset($fixed[$path])){
        if($query && (array_keys($query)!==['pagina'] || !is_string($query['pagina']) || !preg_match('/^[1-9][0-9]{0,5}$/D',$query['pagina'])))return null;
        return ['path'=>$path,'title'=>$fixed[$path]];
    }
    $post=$context['post'] ?? null;
    if(is_array($post) && empty($query) && preg_match('~^/(noticias|opinion)/[a-z0-9-]+/?$~D',$path,$match) && ($post['status'] ?? '')==='published' && !empty($post['id'])){
        $id=filter_var($post['id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($id===false)return null;
        $opinion=$match[1]==='opinion';
        return ['path'=>'/'.($opinion?'opinion':'noticias').'/articulo-'.$id,'title'=>($opinion?'Opinión':'Noticia').' #'.$id];
    }
    $event=$context['event'] ?? null;
    if($path==='/agenda/actividad.php' && array_keys($query)===['id'] && is_string($query['id']) && preg_match('/^[1-9][0-9]*$/D',$query['id']) && is_array($event) && (string)($event['id'] ?? '')===$query['id'] && ($event['status'] ?? '')==='published'){
        return ['path'=>'/agenda/actividad-'.(int)$event['id'],'title'=>'Actividad #'.(int)$event['id']];
    }
    // Includes all padron routes, search, subscriptions, opt-out tokens, admin, privacy, errors and unknown URLs.
    return null;
}
