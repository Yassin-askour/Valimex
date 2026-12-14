<?php
require_once __DIR__ . '/Landing_Assets/valimex-auth.php';

publicAuthStart('public', 'info', 'Page d’accueil de l’hébergement', 'Vous pouvez rejoindre le site VALIMEX ou consulter l’aide de l’hébergeur.', false);
?>
<a class="auth-submit" href="/">Revenir à VALIMEX <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
<ul class="auth-resource-links">
    <li><a href="https://hpanel.hostinger.com" rel="noopener noreferrer" target="_blank">Ouvrir hPanel</a></li>
    <li><a href="https://support.hostinger.com/en/articles/4455931-how-can-i-migrate-website-to-hostinger" rel="noopener noreferrer" target="_blank">Migrer un site vers Hostinger</a></li>
    <li><a href="https://support.hostinger.com/en/articles/3220304-how-to-install-wordpress-using-auto-installer" rel="noopener noreferrer" target="_blank">Installer WordPress</a></li>
</ul>
<?php publicAuthEnd();
