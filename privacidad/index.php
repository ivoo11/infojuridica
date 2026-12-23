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
<p>Google Analytics 4 es una herramienta opcional para conocer las visitas a las páginas del portal. Solo se carga si aceptás las estadísticas. Rechazar no impide leer noticias, consultar servicios ni suscribirte al newsletter. La aceptación del newsletter es independiente de la aceptación de estadísticas.</p>
<p>La configuración limita la medición a páginas públicas aprobadas e identificadores internos de publicaciones. No enviamos a Analytics los términos de búsqueda, datos de formularios, DNI, correos, títulos de notas, parámetros de URL ni el referente de navegación. Padrón, buscadores, altas y bajas del newsletter, CMS y vistas previas están excluidos. Tampoco activamos User-ID, Google Signals ni funciones publicitarias.</p>
<p>Si aceptás, Google recibe identificadores de cookies y datos técnicos del navegador y del dispositivo, incluida la dirección IP necesaria para la conexión. Esto no vuelve anónima la conexión con Google. El proveedor es Google y sus empresas vinculadas; el tratamiento puede implicar transferencias a Estados Unidos y otros países, incluidos países que no ofrecen un nivel equivalente de protección. La aceptación expresa de estadísticas comprende esta transferencia para la finalidad indicada. Podés consultar las <a href="https://policies.google.com/privacy" rel="noopener noreferrer">condiciones de privacidad de Google</a> y sus <a href="https://business.safety.google/adsprocessorterms/" rel="noopener noreferrer">condiciones de tratamiento de datos</a>.</p>
<h2>Cookies y conservación</h2>
<p>Las cookies estadísticas propias de Google Analytics, como <code>_ga</code> y <code>_ga_…</code>, se configuran con una duración de hasta 30 días, sin renovación automática en cada visita. La retención de usuarios y eventos en GA4 está configurada en dos meses; los informes agregados pueden conservarse durante más tiempo.</p>
<p>Recordamos tu elección durante 180 días en el almacenamiento local del navegador, sin un identificador aleatorio. Los mecanismos de sesión y seguridad del CMS y de los formularios cumplen funciones necesarias y no se usan como consentimiento para Analytics.</p>
<h2 id="preferencias">Cambiar tu elección</h2>
<p><?php if(ij_analytics_enabled($privacyConfig)): ?>Podés <a href="/privacidad/#preferencias" data-analytics-preferences>revisar tus preferencias de estadísticas</a>.<?php else: ?>Mientras la medición siga desactivada, no necesitás aceptarla ni rechazarla.<?php endif; ?> Si retirás la aceptación, se bloquean nuevos envíos y se eliminan las cookies de Analytics accesibles en este dominio. Esto no borra retroactivamente los datos ya recibidos por Google; para ejercer tus derechos, contactá al responsable.</p>
<h2>Newsletter y padrón</h2>
<p>Para el newsletter conservamos el correo, el estado de suscripción y el registro de aceptación. Usamos esos datos para gestionar la suscripción y los envíos. Cada correo incluye una opción de baja; estos datos no se transmiten a Google Analytics. Podés solicitar su supresión al contacto indicado, sin perjuicio de los registros que deban conservarse por obligaciones aplicables.</p>
<p>El padrón consulta información en CPACF. Su contenido, las búsquedas y sus resultados no se miden con Google Analytics.</p>
<p>La <a href="https://www.argentina.gob.ar/aaip/datospersonales" rel="noopener noreferrer">Agencia de Acceso a la Información Pública</a> es la autoridad de control en materia de protección de datos personales en Argentina y recibe denuncias y consultas.</p>
</div></main>
<?php require __DIR__.'/../includes/footer.php'; ?>
<script src="/assets/js/app.js?v=<?= filemtime(__DIR__.'/../assets/js/app.js') ?>"></script><script src="/assets/js/navigation.js?v=<?= filemtime(__DIR__.'/../assets/js/navigation.js') ?>"></script></body></html>
