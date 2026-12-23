<?php
require_once __DIR__.'/../app/analytics.php';
if(defined('IJ_ANALYTICS_INCLUDED'))return;
define('IJ_ANALYTICS_INCLUDED',true);
$analyticsConfig=ij_analytics_config();
if(!ij_live() || !ij_analytics_enabled($analyticsConfig))return;
$analyticsContext=['preview'=>!empty($isPreview),'unlisted'=>!empty($isUnlisted),'post'=>$noticia ?? null,'event'=>$event ?? null];
$analyticsPage=ij_analytics_page($_SERVER,$analyticsContext);
$analyticsPrivacyPage=!empty($analyticsPrivacyPage) && ($_SERVER['HTTP_HOST'] ?? '')==='infojuridica.com.ar' && ($_SERVER['HTTPS'] ?? '')==='on' && ($_SERVER['REQUEST_METHOD'] ?? '')==='GET' && ($_SERVER['REQUEST_URI'] ?? '')==='/privacidad/';
if($analyticsPage===null && !$analyticsPrivacyPage)return;
$analyticsPublic=['id'=>$analyticsConfig['measurement_id'],'version'=>$analyticsConfig['policy_version'],'page'=>$analyticsPage];
?>
<meta name="referrer" content="strict-origin-when-cross-origin">
<link rel="stylesheet" href="/assets/css/analytics-consent.css?v=<?= filemtime(__DIR__.'/../assets/css/analytics-consent.css') ?>">
<script id="ij-analytics-config" type="application/json"><?= json_encode($analyticsPublic,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
<script defer src="/assets/js/analytics.js?v=<?= filemtime(__DIR__.'/../assets/js/analytics.js') ?>"></script>
