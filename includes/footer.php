<?php require __DIR__.'/newsletter-signup.php'; require_once __DIR__.'/../app/analytics.php'; $footerPrivacy=ij_analytics_policy_ready(ij_analytics_config()); ?>
<link rel="stylesheet" href="/assets/css/footer.css?v=<?= filemtime(__DIR__.'/../assets/css/footer.css') ?>">
<footer>
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand-block">
                <a class="footer-brand" href="/" aria-label="INFO JURÍDICA — Inicio"><img class="footer-logo" src="/assets/img/logo-infojuridica.png" width="830" height="260" alt="INFO JURÍDICA"></a>
                <p class="footer-description">Todo lo que pasa en la abogacía argentina</p>
                <?php if($footerPrivacy): ?><a class="footer-privacy" href="/privacidad/#preferencias">Privacidad y cookies</a><?php endif; ?>
            </div>
            <nav class="footer-column" aria-label="Secciones del portal">
                <strong>Secciones</strong>
                <a href="/justicia/">Justicia</a>
                <a href="/profesion/">Profesión</a>
                <a href="/colegiatura/">Colegiatura</a>
                <a href="/universidades/">Universidades</a>
            </nav>
            <div class="footer-community">
            <nav class="footer-column" aria-label="Opinión y actividades">
                <strong>Comunidad</strong>
                <a href="<?= ij_e(ij_opinion_url()) ?>">Opinión</a>
                <a href="/agenda/">Agenda</a>
                <a href="/#en-contexto">En contexto</a>
            </nav>
                <a class="footer-instagram" href="https://www.instagram.com/infojuridicaarg/" target="_blank" rel="noopener noreferrer" aria-label="INFO JURÍDICA en Instagram"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.5" cy="6.5" r=".8" fill="currentColor" stroke="none"></circle></svg><span>@infojuridicaarg</span></a>
            </div>
        </div>
    </div>
</footer>
