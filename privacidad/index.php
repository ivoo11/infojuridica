<?php
require_once __DIR__.'/../app/analytics.php';
$privacyConfig=ij_analytics_config();
if(!ij_analytics_policy_ready($privacyConfig)){http_response_code(404);exit('Página no disponible.');}
$analyticsPrivacyPage=true;$hideNewsletterSignup=true;$seoNoIndex=true;
$noticia=['titulo'=>'Privacidad y cookies','bajada'=>'Información sobre datos personales y estadísticas opcionales.'];
require __DIR__.'/../includes/listing-head.php';require __DIR__.'/../includes/header.php';
?>
<main class="container article-page"><header class="listing-heading"><h1>Privacidad y cookies</h1></header>
<div class="article-body" style="max-width:760px;margin:0 auto 48px;">
<h2>Responsable y contacto</h2>
<p>El responsable del tratamiento es <?= ij_e($privacyConfig['controller']) ?>, con domicilio en <?= ij_e($privacyConfig['address']) ?>. Podés escribir a <a href="mailto:<?= ij_e($privacyConfig['privacy_email']) ?>"><?= ij_e($privacyConfig['privacy_email']) ?></a> para consultar sobre tus datos o solicitar acceso, rectificación o supresión.</p>
<h2>Estadísticas de visitas</h2>
<?php if(!ij_analytics_enabled($privacyConfig)): ?><p>La medición con Google Analytics todavía está desactivada.</p><?php endif; ?>
<p>Usamos Google Analytics 4 para medir visitas, únicamente si aceptás. Google recibe identificadores de cookies y datos técnicos del navegador y dispositivo, incluida la IP necesaria para la conexión. Rechazar no afecta el uso del sitio.</p>
<p>El proveedor es Google y sus empresas vinculadas. El tratamiento puede implicar transferencias a Estados Unidos y otros países sin protección equivalente. Al aceptar estadísticas, consentís esta transferencia para esa finalidad. Consultá la <a href="https://policies.google.com/privacy" rel="noopener noreferrer">política de privacidad de Google</a>.</p>
<h2>Cookies y conservación</h2>
<p>Las cookies estadísticas duran hasta 30 días, sin renovación automática. La retención de usuarios y eventos en Analytics es de dos meses; los informes agregados pueden conservarse durante más tiempo. Recordamos tu elección durante 180 días en este navegador.</p>
<h2 id="preferencias">Cambiar tu elección</h2>
<p><?php if(ij_analytics_enabled($privacyConfig)): ?>Podés <a href="/privacidad/#preferencias" data-analytics-preferences>revisar tus preferencias de estadísticas</a>.<?php else: ?>Mientras la medición siga desactivada, no necesitás aceptarla ni rechazarla.<?php endif; ?> Podés retirar tu consentimiento en cualquier momento. Esto detiene nuevos envíos, pero no borra los datos ya recibidos por Google.</p>
<h2>Newsletter</h2>
<p>La suscripción es voluntaria. Guardamos tu correo y el registro de suscripción para enviarte el newsletter; no los compartimos con Google Analytics. Podés darte de baja desde cada envío o solicitar la supresión por correo. Sin tu dirección no podemos enviarte el newsletter.</p>
<p>La <a href="https://www.argentina.gob.ar/aaip/datospersonales" rel="noopener noreferrer">Agencia de Acceso a la Información Pública</a> es la autoridad de control en materia de protección de datos personales en Argentina y recibe denuncias y consultas.</p>
</div></main>
<?php require __DIR__.'/../includes/footer.php'; ?>
<script src="/assets/js/app.js?v=<?= filemtime(__DIR__.'/../assets/js/app.js') ?>"></script><script src="/assets/js/navigation.js?v=<?= filemtime(__DIR__.'/../assets/js/navigation.js') ?>"></script></body></html>
