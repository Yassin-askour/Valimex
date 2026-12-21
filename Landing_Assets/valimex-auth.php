<?php

function publicPageText(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function publicPageAsset(string $path): string
{
    return (defined('Website_URL_') ? Website_URL_ : '/') . 'Landing_Assets/' . $path;
}

function publicPageLogo(): void
{
    ?>
    <span class="landing-wordmark"><img src="<?= publicPageText(publicPageAsset('img/valimex/wordmark-purple.png')) ?>" alt="VALIMEX" width="1254" height="1254"></span>
    <?php
}

function publicAuthNotice(string $errorKey = 'error'): void
{
    $failed = isset($_SESSION[$errorKey]) || isset($_SESSION['error']);
    $text = $_SESSION[$errorKey] ?? $_SESSION['error'] ?? $_SESSION['success'] ?? null;
    unset($_SESSION[$errorKey], $_SESSION['error'], $_SESSION['success']);

    if (is_string($text) && $text !== ''): ?>
        <p id="auth-feedback" class="auth-notice" role="<?= $failed ? 'alert' : 'status' ?>">
            <i class="ti <?= $failed ? 'ti-alert-circle' : 'ti-circle-check' ?>" aria-hidden="true"></i>
            <span><?= publicPageText(str_replace('+', ' ', rawurldecode($text))) ?></span>
        </p>
    <?php endif;
}

function publicAuthStart(string $role, string $layout, string $title, string $intro = '', bool $validation = true): void
{
    // Auth forms contain session-bound CSRF tokens and must never be served from a cache.
    header('Cache-Control: no-store, private, max-age=0');
    header('Pragma: no-cache');

    $roleClass = $role === 'admin' ? 'administration' : $role;
    $icon = match ($roleClass) {
        'vendeur' => 'ti-package',
        'livreur' => 'ti-truck-delivery',
        'administration' => 'ti-shield-lock',
        default => 'ti-info-circle',
    };
    [$deskTitle, $deskCopy] = match ($roleClass) {
        'vendeur' => ['Gérez vos expéditions', 'Retrouvez vos colis, vos demandes de ramassage et vos paiements.'],
        'livreur' => ['Retrouvez vos tournées', 'Accédez à vos ramassages, vos livraisons et leur suivi.'],
        'administration' => ['Opérations VALIMEX', 'Accès réservé à l’équipe chargée des opérations.'],
        default => ['', ''],
    };
    $roleTitle = $roleClass === 'administration' ? 'Espace administration' : 'Espace ' . $role;
    $layoutIcon = match ($layout) {
        'recovery' => 'ti-key',
        'verify' => 'ti-mail',
        'register' => 'ti-user-plus',
        default => $icon,
    };
    ?>
    <!doctype html>
    <html lang="fr" class="valimex-public public-auth auth-<?= $layout ?> role-<?= $roleClass ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f6effc">
        <title><?= publicPageText($title) ?> — VALIMEX</title>
        <?php require_once __DIR__ . '/../Config/Favicon_Head.php'; ?>
        <link rel="stylesheet" href="<?= publicPageText(publicPageAsset('vendor/fonts/tabler-icons.css')) ?>">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&amp;display=swap">
        <link rel="stylesheet" href="<?= publicPageText(publicPageAsset('css/valimex.css')) ?>">
        <link rel="stylesheet" href="<?= publicPageText(publicPageAsset('css/valimex-public.css')) ?>">
        <?php if ($layout === 'register'): ?>
            <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css">
            <script defer src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
            <script defer src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
            <script defer src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
            <script defer src="<?= Cdn_URL_ ?>assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
        <?php endif; ?>
        <?php if ($validation): ?>
            <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/form-validation.css">
            <script defer src="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/popular.js"></script>
            <script defer src="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/bootstrap5.js"></script>
            <script defer src="<?= Cdn_URL_ ?>assets/vendor/libs/@form-validation/auto-focus.js"></script>
            <script defer src="<?= Cdn_URL_ ?>assets/js/pages-auth.js?v=3"></script>
        <?php endif; ?>
        <link rel="stylesheet" href="<?= publicPageText(publicPageAsset('css/valimex-auth.css?v=3')) ?>">
        <script defer src="<?= publicPageText(publicPageAsset('js/valimex-auth.js?v=3')) ?>"></script>
    </head>
    <body>
        <header class="auth-header">
            <div class="auth-shell">
                <a class="brand auth-brand" href="<?= publicPageText(defined('Website_URL_') ? Website_URL_ : '/') ?>" aria-label="Accueil VALIMEX"><?php publicPageLogo(); ?></a>
                <a class="auth-home" href="<?= publicPageText(defined('Website_URL_') ? Website_URL_ : '/') ?>"><i class="ti ti-arrow-left" aria-hidden="true"></i> Accueil</a>
            </div>
        </header>
        <main class="auth-shell auth-layout">
            <?php if ($layout === 'login' || $layout === 'register'): ?>
                <aside class="auth-aside">
                    <div class="auth-aside-copy">
                        <span class="auth-orb"><i class="ti <?= $icon ?>" aria-hidden="true"></i></span>
                        <p class="auth-aside-title"><?= publicPageText($deskTitle) ?></p>
                        <p><?= publicPageText($deskCopy) ?></p>
                    </div>
                    <picture class="auth-illustration" aria-hidden="true">
                        <source media="(min-width: 50rem)" srcset="<?= publicPageText(publicPageAsset('img/valimex/parcel-purple.webp')) ?>">
                        <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" width="1536" height="1024">
                    </picture>
                    <span class="auth-trail" aria-hidden="true"></span>
                </aside>
            <?php endif; ?>
            <section class="auth-card" aria-labelledby="auth-title">
                <div class="auth-heading">
                    <?php if ($role !== 'public'): ?><p class="auth-role"><i class="ti <?= $layoutIcon ?>" aria-hidden="true"></i> <?= publicPageText($roleTitle) ?></p><?php endif; ?>
                    <h1 id="auth-title"><?= publicPageText($title) ?></h1>
                    <?php if ($intro !== ''): ?><p class="auth-intro"><?= publicPageText($intro) ?></p><?php endif; ?>
                </div>
                <?php if ($role !== 'public') publicAuthNotice($roleClass === 'administration' && $layout === 'login' ? 'admin_login_error' : 'error');
}

function publicAuthEnd(array $legalLinks = [], string $language = 'fr'): void
{
    ?>
            </section>
        </main>
        <footer class="auth-footer auth-shell">© <?= gmdate('Y') ?> VALIMEX
            <?php if ($legalLinks): ?>
                <nav class="auth-legal-links" lang="<?= $language ?>" dir="<?= $language === 'ar' ? 'rtl' : 'ltr' ?>" aria-label="<?= $language === 'ar' ? 'الوثائق القانونية' : 'Documents légaux' ?>">
                    <?php foreach ($legalLinks as [$href, $label]): ?>
                        <a href="<?= publicPageText($href) ?>" target="_blank" rel="noopener"><?= publicPageText($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </footer>
    </body>
    </html>
    <?php
}

function publicAuthPassword(string $id, string $label, string $autocomplete, bool $required = false, string $hint = ''): void
{
    ?>
    <div class="auth-field mb-6">
        <label for="<?= $id ?>"><?= publicPageText($label) ?></label>
        <div class="input-group auth-password">
            <input type="password" class="form-control" id="<?= $id ?>" name="<?= $id ?>" autocomplete="<?= $autocomplete ?>"
                   <?= $required ? 'required' : '' ?> <?= $hint !== '' ? 'aria-describedby="' . $id . '-hint"' : '' ?>>
            <button class="auth-password-toggle" type="button" aria-controls="<?= $id ?>" aria-label="Afficher le mot de passe" hidden><i class="ti ti-eye" aria-hidden="true"></i></button>
        </div>
        <?php if ($hint !== ''): ?><p class="auth-hint" id="<?= $id ?>-hint"><?= publicPageText($hint) ?></p><?php endif; ?>
    </div>
    <?php
}

function publicAuthCity(array $cities, string $selected = ''): void
{
    ?>
    <div class="auth-field auth-city mb-6">
        <label for="Select_Ville" id="seller-city-label">Ville <span aria-hidden="true">*</span></label>
        <select id="Select_Ville" name="ville" class="form-control" required data-style="form-control" data-width="100%" data-live-search="true">
            <option value="">Sélectionnez votre ville</option>
            <?php foreach ($cities as $city): ?><option value="<?= publicPageText($city) ?>"<?= $city === $selected ? ' selected' : '' ?>><?= publicPageText($city) ?></option><?php endforeach; ?>
        </select>
    </div>
    <?php
}

function publicAuthLogin(string $role): void
{
    [$title, $label] = match ($role) {
        'vendeur' => ['Connexion à l’espace vendeur', 'E-mail ou nom de boutique'],
        'livreur' => ['Connexion à l’espace livreur', 'E-mail ou téléphone'],
        'administration' => ['Connexion à l’administration', 'E-mail ou nom d’utilisateur'],
    };
    $action = ($role === 'administration' ? Admin_URL_ : '') . 'operations/Connecter';
    publicAuthStart($role, 'login', $title);
    ?>
    <form id="formAuthentication" class="auth-form" data-public-auth action="<?= publicPageText($action) ?>" method="post">
        <?= valimexFormTokenField('login') ?>
        <div class="auth-field mb-6">
            <label for="email"><?= publicPageText($label) ?></label>
            <input type="text" class="form-control" id="email" name="email-username" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus>
        </div>
        <?php publicAuthPassword('password', 'Mot de passe', 'current-password'); ?>
        <?php if ($role !== 'administration'): ?><div class="auth-form-options"><a href="Forgot_Password">Mot de passe oublié ?</a></div><?php endif; ?>
        <button class="auth-submit" type="submit">Se connecter <i class="ti ti-arrow-right" aria-hidden="true"></i></button>
    </form>
    <?php if ($role !== 'administration'): ?>
        <p class="auth-related"><?= $role === 'livreur' ? 'Nouveau livreur ?' : 'Nouveau vendeur ?' ?> <a href="Inscription">Créer un compte</a></p>
    <?php endif;
    publicAuthEnd();
}

function publicAuthRecovery(string $role): void
{
    publicAuthStart($role, 'recovery', 'Mot de passe oublié ?', 'Saisissez l’adresse e-mail de votre compte pour recevoir un lien de réinitialisation.');
    ?>
    <form id="formAuthentication" class="auth-form" data-public-auth action="operations/Forgot_Password" method="post">
        <?= valimexFormTokenField('recover') ?>
        <div class="auth-field mb-6">
            <label for="email">Adresse e-mail</label>
            <input type="email" class="form-control" id="email" name="email" autocomplete="email" spellcheck="false" required>
        </div>
        <button class="auth-submit" type="submit">Envoyer le lien <i class="ti ti-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="auth-related"><a href="Connecter"><i class="ti ti-arrow-left" aria-hidden="true"></i> Revenir à la connexion</a></p>
    <?php
    publicAuthEnd();
}

function publicAuthReset(string $role, bool $claimed): void
{
    $portalBase = $role === 'admin' ? Admin_URL_ : '';
    $resetUrl = publicPageText($portalBase . 'Reset_Password');
    if (!$claimed) {
        publicAuthStart($role, 'recovery', 'Ouvrir votre lien de réinitialisation',
            'Ouvrez votre e-mail de réinitialisation ou copiez le code indiqué dans le lien.', false);
        ?>
        <form id="auth-reset-link" class="auth-form" action="<?= $resetUrl ?>" method="post" data-email-link="code">
            <?= valimexFormTokenField('reset-link') ?>
            <input type="hidden" name="claim_link" value="1">
            <div class="auth-field">
                <label for="recovery-code">Code de réinitialisation</label>
                <input class="form-control" id="recovery-code" name="recovery_code" autocomplete="off" type="password" required>
            </div>
            <button type="submit" class="auth-submit">Continuer</button>
        </form>
        <p class="auth-related">
            <?php if ($role === 'admin'): ?>Contactez VALIMEX pour demander une nouvelle invitation.
            <?php else: ?><a href="Forgot_Password">Demander un nouveau lien</a><?php endif; ?>
        </p>
        <?php
        publicAuthEnd();
        return;
    }
    publicAuthStart($role, 'recovery', 'Choisir un nouveau mot de passe');
    ?>
    <form id="formAuthentication" class="auth-form" data-public-auth action="<?= $resetUrl ?>" method="post">
        <?= valimexFormTokenField('reset-password') ?>
        <?php publicAuthPassword('password', 'Nouveau mot de passe', 'new-password', true, $role === 'admin' ? 'De 12 caractères à 72 octets.' : 'De 8 caractères à 72 octets.'); ?>
        <?php publicAuthPassword('confirm_password', 'Confirmer le mot de passe', 'new-password', true); ?>
        <button class="auth-submit" type="submit">Confirmer le nouveau mot de passe</button>
    </form>
    <form action="<?= $resetUrl ?>" method="post" data-email-link="code" hidden>
        <?= valimexFormTokenField('reset-link') ?>
        <input type="hidden" name="claim_link" value="1">
        <input type="hidden" name="recovery_code">
    </form>
    <p class="auth-related"><a href="<?= publicPageText($portalBase . 'Connecter') ?>"><i class="ti ti-arrow-left" aria-hidden="true"></i> Revenir à la connexion</a></p>
    <?php
    publicAuthEnd();
}

function publicAuthVerification(string $role): void
{
    $canResend = $role === 'vendeur' && isset($_SESSION['mail']) && is_string($_SESSION['mail']);
    $intro = $canResend
        ? 'Ouvrez le lien envoyé à votre adresse e-mail pour activer votre compte vendeur.'
        : ($role === 'vendeur'
            ? 'Utilisez le lien reçu lors de votre inscription ou connectez-vous pour retrouver votre demande d’activation.'
            : 'Votre compte livreur doit être validé par VALIMEX avant votre première connexion.');
    publicAuthStart($role, 'verify', $role === 'vendeur' ? 'Vérifier votre adresse e-mail' : 'Accéder à votre compte livreur', $intro, false);
    if ($canResend):
        $_SESSION['valimex_resend_csrf'] ??= bin2hex(random_bytes(32)); ?>
        <form id="resend-form" class="auth-form" method="post" action="operations/Resend_Email">
            <input type="hidden" name="email" value="">
            <input type="hidden" name="csrf" value="<?= publicPageText($_SESSION['valimex_resend_csrf']) ?>">
            <button class="auth-submit" type="submit"><i class="ti ti-mail-forward" aria-hidden="true"></i> Renvoyer le lien</button>
        </form>
    <?php endif; ?>
    <?php if ($role === 'vendeur'): ?>
        <details class="auth-related">
            <summary>Saisir un code d’activation</summary>
            <form class="auth-form" action="operations/Verify_Account" method="post" data-email-link="activate">
                <?= valimexFormTokenField('activate') ?>
                <div class="auth-field">
                    <label for="activation-code">Code d’activation</label>
                    <input class="form-control" id="activation-code" name="recovery_code" type="password" autocomplete="off" required>
                </div>
                <button class="auth-submit" type="submit">Activer mon compte</button>
            </form>
        </details>
    <?php endif; ?>
    <p class="auth-related"><a href="Connecter">Revenir à la connexion</a> <span aria-hidden="true">·</span> <a href="<?= publicPageText(Website_URL_) ?>">Passer pour l’instant</a></p>
    <?php
    publicAuthEnd();
}

