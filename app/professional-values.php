<?php
require_once __DIR__.'/settings.php';
function ij_professional_values(): array {
    $defaults=require __DIR__.'/professional-values-defaults.php';
    if(!ij_live())return ['enabled'=>false,'items'=>[],'history'=>[]];
    ij_settings_ready();$s=ij_db()->prepare('SELECT setting_value FROM site_settings WHERE setting_key=?');$s->execute(['professional_values']);$value=$s->fetchColumn();
    if($value===false)return $defaults;
    $data=json_decode($value,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($data) || !is_array($data['items'] ?? null))throw new RuntimeException('Invalid values configuration');
    return $data;
}
function ij_professional_amount(string $amount): string {
    if(!preg_match('/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,2})?$/D',$amount) || (float)$amount<=0)throw new InvalidArgumentException('Ingresá un importe mayor que cero, con hasta dos decimales.');
    return number_format((float)$amount,2,'.','');
}
function ij_professional_money(string $amount): string {
    return '$ '.number_format((float)$amount,((float)$amount==floor((float)$amount))?0:2,',','.');
}
function ij_professional_date(string $value): bool {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    return $d && $d->format('Y-m-d')===$value;
}
function ij_professional_visible(array $config): array {
    if(empty($config['enabled']))return [];
    $today=(new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
    return array_values(array_filter($config['items'],fn($item)=>!empty($item['enabled']) && !empty($item['name']) && isset($item['amount']) && (float)$item['amount']>0 && ($item['valid_from'] ?? '9999')<=$today));
}
function ij_save_professional_values(array $config): void {
    if(count($config['items'])>40)throw new InvalidArgumentException('La barra admite hasta 40 valores.');
    $items=[];$names=[];
    foreach($config['items'] as $item){
        $name=trim($item['name']);
        if($name==='' || mb_strlen($name)>80)throw new InvalidArgumentException('Cada valor necesita un nombre de hasta 80 caracteres.');
        $key=mb_strtolower($name);if(in_array($key,$names,true))throw new InvalidArgumentException('No repitas nombres: diferenciá la jurisdicción o el régimen.');$names[]=$key;
        $item['name']=$name;$item['amount']=ij_professional_amount($item['amount']);
        if(($item['valid_from']!=='' && !ij_professional_date($item['valid_from'])) || !ij_professional_date($item['verified_at']))throw new InvalidArgumentException('Completá una fecha de verificación válida y, si la fuente la indica, la vigencia.');
        $today=(new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
        if($item['verified_at']>$today)throw new InvalidArgumentException('La verificación no puede tener una fecha futura.');
        if(strlen($item['source'])>2000 || !filter_var($item['source'],FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($item['source'],PHP_URL_SCHEME) ?? ''),['http','https'],true))throw new InvalidArgumentException('Agregá un enlace completo a la fuente de cada importe.');
        if(mb_strlen($item['note'])>1000)throw new InvalidArgumentException('La referencia interna admite hasta 1000 caracteres.');
        $item['enabled']=!empty($item['enabled']);$items[]=$item;
    }
    $previous=ij_professional_values();$history=$previous['history'] ?? [];
    if($items!==$previous['items'] || (bool)$config['enabled']!==(bool)$previous['enabled'])$history[]=['at'=>gmdate('c'),'enabled'=>$previous['enabled'],'items'=>$previous['items']];
    $value=['enabled'=>(bool)$config['enabled'],'items'=>$items,'history'=>array_slice($history,-50)];
    $encoded=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    while(strlen($encoded)>60000 && $value['history']){array_shift($value['history']);$encoded=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
    if(strlen($encoded)>60000)throw new InvalidArgumentException('La lista es demasiado extensa. Reducí las referencias internas o la cantidad de valores.');
    $s=ij_db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');$s->execute(['professional_values',$encoded]);
}
