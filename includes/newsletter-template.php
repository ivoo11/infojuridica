<?php
$newsletterDate=(new DateTimeImmutable($edition['send_date'] ?? ij_now(),new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Argentina/Buenos_Aires'));
$newsletterDays=['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$newsletterMonths=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$newsletterDay=$newsletterDays[(int)$newsletterDate->format('w')];
$newsletterFullDate=$newsletterDate->format('j').' de '.$newsletterMonths[(int)$newsletterDate->format('n')-1].' de '.$newsletterDate->format('Y');
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?= ij_e($edition['subject']) ?></title><style>
@media only screen and (max-width:600px){
.newsletter-edition-name{font-size:24px!important}
.newsletter-secondary-grid,.newsletter-secondary-grid>tbody,.newsletter-secondary-grid>tbody>tr{display:block!important;width:100%!important}
.newsletter-secondary-card{display:block!important;width:100%!important;box-sizing:border-box!important}
.newsletter-secondary-empty{display:none!important}
.newsletter-secondary,.newsletter-secondary tbody,.newsletter-secondary tr{display:block!important;width:100%!important}
.newsletter-secondary td{display:block!important;width:100%!important;box-sizing:border-box!important}
.newsletter-thumb-cell{padding:0 0 16px!important}
.newsletter-thumb{width:100%!important;height:auto!important}
.newsletter-secondary h3{font-size:20px!important;line-height:1.3!important}
.newsletter-debate-copy,.newsletter-debate-image{display:block!important;width:100%!important;box-sizing:border-box!important}
.newsletter-debate-image img{width:100%!important;height:auto!important}
.newsletter-value-cell{display:inline-block!important;width:50%!important;box-sizing:border-box!important;vertical-align:top!important;height:auto!important;min-height:78px!important}
.newsletter-value-empty{display:none!important}
}
</style></head>
<body style="margin:0;background:#f2f2f2;color:#171717;font-family:Arial,Helvetica,sans-serif;">
<?php if (empty($newsletterIsEmail)): ?><div style="padding:14px;text-align:center;font-size:13px;background:#fff;border-bottom:1px solid #ddd;">Vista previa · No se envió ningún correo · <a style="color:#711b2d;" href="/admin/newsletter-editar.php?id=<?= (int)$edition['id'] ?>">Volver a editar</a></div><?php endif; ?>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#fff;"><tr><td style="padding:30px 24px 24px;border-bottom:2px solid #8c1832;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
<tr><td align="center" style="text-align:center;padding-bottom:28px;"><a href="https://infojuridica.com.ar/" style="text-decoration:none;color:#171717;"><img src="https://infojuridica.com.ar/assets/img/logo-infojuridica.png" width="240" alt="INFO JURÍDICA" style="display:block;width:240px;max-width:100%;height:auto;margin:0 auto;border:0;"></a></td></tr>
<tr><td><table class="newsletter-edition-heading" role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="table-layout:fixed;"><tr>
<td width="50%" align="left" valign="bottom" style="width:50%;vertical-align:bottom;"><span class="newsletter-edition-name" style="display:block;color:#8c1832;font-family:Georgia,serif;font-size:30px;line-height:1.15;">Newsletter</span></td>
<td width="50%" align="right" valign="bottom" style="width:50%;text-align:right;vertical-align:bottom;"><span style="display:block;color:#8c1832;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.5;font-weight:600;letter-spacing:1px;text-transform:uppercase;"><?= ij_e($newsletterDay) ?></span><span style="display:block;margin-top:3px;color:#666;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;"><?= ij_e($newsletterFullDate) ?></span></td>
</tr></table></td></tr>
</table></td></tr>
<?php if ($edition['introduction']!==''): ?><tr><td style="padding:24px 24px 0;font-size:16px;line-height:1.6;"><?= nl2br(ij_e($edition['introduction'])) ?></td></tr><?php endif; ?>
<?php if (count($posts)!==count($edition['ids'])): ?><tr><td style="padding:24px;color:#711b2d;">Una noticia seleccionada ya no está disponible. Volvé al editor para reemplazarla.</td></tr><?php endif; ?>
<?php foreach ($posts as $index=>$post): $url=ij_newsletter_url($post['url']); $hasImage=!empty($post['image']); ?>
<?php if($index===0): ?>
<tr><td style="padding:0;border-bottom:1px solid #dedede;">
<?php if($hasImage): ?><a href="<?= ij_e($url) ?>" style="display:block;padding:24px 24px 20px;text-decoration:none;"><img src="<?= ij_e(ij_newsletter_url($post['image'])) ?>" alt="<?= ij_e($post['image_alt']) ?>" width="552" style="display:block;width:100%;height:auto;border:0;"></a><?php endif; ?>
<a href="<?= ij_e($url) ?>" style="display:block;padding:<?= $hasImage ? '0' : '24px' ?> 24px 10px;color:#8c1832;font-size:11px;letter-spacing:1px;text-decoration:none;"><?= ij_e($post['categoria']) ?></a>
<h2 style="font-family:Georgia,serif;font-size:30px;line-height:1.2;margin:0;font-weight:normal;"><a href="<?= ij_e($url) ?>" style="display:block;padding:0 24px 12px;color:#171717;text-decoration:none;"><?= ij_e($post['title']) ?></a></h2>
<p style="font-size:15px;line-height:1.6;margin:0;"><a data-newsletter-summary href="<?= ij_e($url) ?>" style="display:block;padding:0 24px 14px;color:#555;text-decoration:none;"><?= ij_e($post['summary']) ?></a></p>
<a href="<?= ij_e($url) ?>" style="display:block;padding:0 24px 26px;color:#8c1832;font-size:13px;line-height:18px;text-decoration:underline;">Leer noticia</a>
</td></tr>
<?php else: ?>
<?php if($index===1): ?><tr><td style="padding:26px 24px 0;"><h2 style="font-family:Georgia,serif;font-size:23px;line-height:1.2;font-weight:normal;margin:0;">Más noticias</h2></td></tr><?php endif; ?>
<?php if($index%2===1): ?><tr><td style="padding:16px 16px 0;"><table class="newsletter-secondary-grid" role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="table-layout:fixed;"><tr><?php endif; ?>
<td class="newsletter-secondary-card" width="50%" valign="top" style="width:50%;vertical-align:top;padding:8px 8px 24px;">
<table class="newsletter-secondary" role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td>
<?php if($hasImage): ?><a href="<?= ij_e($url) ?>" style="display:block;padding-bottom:14px;text-decoration:none;"><img class="newsletter-thumb" src="<?= ij_e(ij_newsletter_url($post['image'])) ?>" alt="<?= ij_e($post['image_alt']) ?>" width="260" style="display:block;width:100%;height:auto;border:0;"></a><?php endif; ?>
<a href="<?= ij_e($url) ?>" style="display:block;padding-bottom:8px;color:#8c1832;font-family:Arial,Helvetica,sans-serif;font-size:10px;line-height:1.4;letter-spacing:1px;text-decoration:none;"><?= ij_e($post['categoria']) ?></a>
<h3 style="font-family:Arial,Helvetica,sans-serif;font-size:20px;line-height:1.3;margin:0 0 10px;font-weight:600;"><a href="<?= ij_e($url) ?>" style="color:#171717;text-decoration:none;"><?= ij_e($post['title']) ?></a></h3>
<?php if($post['summary']!==''): ?><p style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;margin:0 0 12px;"><a data-newsletter-summary href="<?= ij_e($url) ?>" style="color:#555;text-decoration:none;"><?= ij_e($post['summary']) ?></a></p><?php endif; ?>
<a href="<?= ij_e($url) ?>" style="color:#8c1832;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;text-decoration:underline;">Leer noticia</a>
</td></tr></table></td>
<?php if($index%2===0 || $index===count($posts)-1): ?><?php if($index%2===1): ?><td class="newsletter-secondary-empty" width="50%" style="width:50%;"></td><?php endif; ?></tr></table></td></tr><?php endif; ?>
<?php endif; ?>
<?php endforeach; ?>
<?php if(!empty($debate)): $debateUrl=ij_newsletter_url($debate['url']); ?>
<tr><td style="padding:28px 24px;">
<h2 style="font-family:Georgia,serif;font-size:26px;line-height:1.2;font-weight:normal;margin:0 0 18px;color:#171717;">El Debate</h2>
<table class="newsletter-debate" role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#171717" style="background:#171717;table-layout:fixed;"><tr>
<td class="newsletter-debate-copy" valign="middle" width="<?= !empty($debate['image']) ? '60%' : '100%' ?>" style="width:<?= !empty($debate['image']) ? '60%' : '100%' ?>;padding:0;vertical-align:middle;"><div style="padding:24px;">
<h3 style="font-family:Georgia,serif;font-size:24px;line-height:1.2;font-weight:normal;margin:0;"><a href="<?= ij_e($debateUrl) ?>" style="display:block;padding-bottom:14px;color:#fff;text-decoration:none;"><?= ij_e($debate['title']) ?></a></h3>

<a href="<?= ij_e($debateUrl) ?>" style="display:block;color:#fff;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;text-decoration:underline;">Leer el debate</a>
</div></td>
<?php if(!empty($debate['image'])): ?><td class="newsletter-debate-image" valign="middle" width="40%" style="width:40%;vertical-align:middle;"><a href="<?= ij_e($debateUrl) ?>" style="display:block;text-decoration:none;"><img src="<?= ij_e(ij_newsletter_url($debate['image'])) ?>" alt="<?= ij_e($debate['image_alt']) ?>" width="220" style="display:block;width:100%;max-width:100%;height:auto;border:0;"></a></td><?php endif; ?>
</tr></table></td></tr>
<?php endif; ?>
<?php if ($events): ?><tr><td style="padding:24px;"><h2 style="font-family:Georgia,serif;font-size:24px;font-weight:normal;margin:0 0 18px;">Próximas actividades</h2><?php foreach ($events as $event): ?><p style="margin:0 0 18px;font-size:14px;line-height:1.5;"><a style="color:#711b2d;" href="<?= ij_e(ij_newsletter_url('/agenda/actividad.php?id='.(int)$event['id'])) ?>"><?= ij_e($event['title']) ?></a><br><span style="color:#666;"><?= ij_e($event['newsletter_dates'] ?? ij_event_card_schedule(ij_event_days($event))['dates']) ?></span></p><?php endforeach; ?></td></tr><?php endif; ?>
<?php if(!empty($newsletterValues)): ?>
<tr><td style="padding:28px 24px;border-top:1px solid #dedede;">
<h2 style="font-family:Georgia,serif;font-size:24px;line-height:1.2;font-weight:normal;margin:0 0 18px;color:#171717;">Valores profesionales</h2>
<table class="newsletter-values" role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="table-layout:fixed;border-top:3px solid #8c1832;">
<?php foreach(array_chunk($newsletterValues,4) as $pair): ?><tr><?php foreach($pair as $value): ?><td class="newsletter-value-cell" width="25%" height="86" valign="top" style="width:25%;height:86px;vertical-align:top;padding:10px 8px;border-bottom:1px solid #dedede;overflow-wrap:anywhere;">
<p style="font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.45;margin:0 0 5px;color:#666;"><?= ij_e($value['name']) ?></p>
<strong style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.4;font-weight:600;color:#8c1832;"><?= ij_e(ij_professional_money($value['amount'])) ?></strong>
</td><?php endforeach; ?><?php for($empty=count($pair);$empty<4;$empty++): ?><td class="newsletter-value-empty" width="25%" style="width:25%;border-bottom:1px solid #dedede;"></td><?php endfor; ?></tr><?php endforeach; ?>
</table></td></tr>
<?php endif; ?>
<tr><td align="center" bgcolor="#171717" style="padding:22px 24px;background:#171717;text-align:center;">
<table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin:0 auto;"><tr><td align="center"><a href="https://www.instagram.com/infojuridicaarg/" title="Instagram · @infojuridicaarg" aria-label="Instagram de INFO JURÍDICA: @infojuridicaarg" style="display:inline-block;padding:8px;text-decoration:none;color:#fff;"><img src="https://infojuridica.com.ar/assets/img/instagram-white.png" width="28" height="28" alt="Instagram" style="display:block;width:28px;height:28px;border:0;"></a></td><td valign="middle" style="vertical-align:middle;"><a href="https://www.instagram.com/infojuridicaarg/" style="display:block;padding:10px 8px 10px 4px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:20px;font-weight:600;color:#fff;text-decoration:none;">Seguinos en Instagram</a></td></tr></table>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:16px;border-top:1px solid #3c3c3c;"><tr>
<td align="left" valign="top" style="padding-top:16px;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.6;"><a href="https://infojuridica.com.ar/" style="color:#ddd;text-decoration:underline;">Visitar el portal</a></td>
<td align="right" valign="top" style="padding-top:16px;padding-left:16px;text-align:right;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.6;color:#aaa;"><?php if (!empty($newsletterIsEmail) && !empty($unsubscribeUrl)): ?><a href="<?= ij_e($unsubscribeUrl) ?>" style="color:#aaa;text-decoration:underline;">Darme de baja</a><?php else: ?><?= !empty($newsletterIsEmail) ? 'Correo de prueba. El envío real incluirá tu enlace de baja.' : 'Darme de baja · Enlace personal en el envío.' ?><?php endif; ?></td>
</tr></table>
</td></tr>
</table></td></tr></table><?php if (empty($newsletterIsEmail)): ?><script>if(window.opener)window.opener.postMessage({type:"newsletter-saved",id:<?= (int)$edition['id'] ?>},location.origin);</script><?php endif; ?></body></html>
