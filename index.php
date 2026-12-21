<?php
require __DIR__ . '/Landing_Assets/valimex-copy.php';
require_once __DIR__ . '/Config/Portal_Urls.php';
require_once __DIR__ . '/Config/Seller_Legal.php';

$portalBases = valimexPortalBases('', 'Vendeur');
$login = $portalBases['seller'] . 'Connecter';
$loginIcons = ['admin' => 'shield-check', 'courier' => 'truck-delivery', 'seller' => 'building-store'];
$register = $portalBases['seller'] . 'Inscription';
$sellerLegalLinks = sellerLegalLinks($portalBases['seller'], $language);
$pricing = 'Tarifs' . $languageQuery;
$logo = 'Landing_Assets/img/valimex/wordmark-purple.png';
$navigation = [
    'solutions' => '#solutions',
    'rates' => '#tarifs',
    'tracking' => '#suivi',
    'contact' => '#ContactUs',
];
$services = [
    'pickup' => 'truck-delivery',
    'delivery' => 'package',
    'cod' => 'cash',
    'returns' => 'package-import',
];
$steps = [
    'step_create' => 'clipboard-plus',
    'step_collect' => 'truck-loading',
    'step_deliver' => 'map-pin',
    'step_pay' => 'wallet',
];

$submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$postedTracking = $_POST['tracking'] ?? '';
$tracking = $submitted && is_string($postedTracking) ? trim($postedTracking) : '';
$trackingError = $submitted && !preg_match('/^(?=.*[\p{L}\p{N}])[^\p{C}]{1,100}$/us', $tracking);
$trackingMessage = $submitted ? $t($trackingError ? 'track_invalid' : 'track_unavailable') : '';
?>
<!doctype html>
<html class="valimex-public landing-home" lang="<?= $language ?>" dir="<?= $arabic ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffaff">
    <meta name="description" content="<?= $t('description') ?>">
    <title><?= $t('title') ?></title>
    <?php require_once __DIR__ . '/Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,900&amp;family=Noto+Sans+Arabic:wght@400;500;600;700;800;900&amp;display=swap">
    <link rel="stylesheet" href="Landing_Assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="Landing_Assets/css/valimex.css">
    <link rel="stylesheet" href="Landing_Assets/css/valimex-public.css">
    <link rel="stylesheet" href="Landing_Assets/css/valimex-home.css?v=4">
    <script defer src="Landing_Assets/js/valimex.js?v=4"></script>
</head>
<body>
    <a class="skip-link" href="#main"><?= $t('skip') ?></a>
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand" href="./<?= $languageQuery ?>" aria-label="<?= $t('home') ?>">
                <span class="landing-wordmark"><img src="<?= $logo ?>" alt="VALIMEX" width="1254" height="1254"></span>
            </a>
            <nav class="desktop-nav" aria-label="<?= $t('navigation') ?>">
                <?php foreach ($navigation as $key => $href): ?>
                    <a href="<?= $href ?>"><?= $t($key) ?><?php if ($key === 'solutions'): ?> <i class="ti ti-chevron-down" aria-hidden="true"></i><?php endif; ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="header-actions">
                <nav class="language-switch" aria-label="<?= $t('language') ?>">
                    <a href="./" lang="fr" aria-label="Français"<?= !$arabic ? ' aria-current="page"' : '' ?>>FR</a>
                    <a href="./?lang=ar" lang="ar" aria-label="العربية"<?= $arabic ? ' aria-current="page"' : '' ?>>AR</a>
                </nav>
                <details class="login-menu">
                    <summary class="login-button" aria-label="<?= $t('login') ?>" aria-controls="login-roles">
                        <i class="ti ti-user" aria-hidden="true"></i><span><?= $t('login') ?></span>
                    </summary>
                    <nav class="login-roles" id="login-roles" aria-label="<?= $t('login_roles') ?>">
                        <?php foreach ($loginIcons as $role => $icon): ?>
                            <a href="<?= htmlspecialchars($portalBases[$role] . 'Connecter', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <i class="ti ti-<?= $icon ?> login-role-icon" aria-hidden="true"></i>
                                <span><?= $t('login_' . $role) ?></span>
                                <i class="ti ti-arrow-right forward" aria-hidden="true"></i>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </details>
                <details class="mobile-menu">
                    <summary aria-label="<?= $t('menu') ?>"><i class="ti ti-menu-2" aria-hidden="true"></i></summary>
                    <nav aria-label="<?= $t('navigation') ?>">
                        <?php foreach ($navigation as $key => $href): ?>
                            <a href="<?= $href ?>"><?= $t($key) ?></a>
                        <?php endforeach; ?>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main id="main">
        <div class="hero-zone">
            <div class="hero-ribbon" aria-hidden="true"></div>
            <section class="shell hero" aria-labelledby="hero-heading">
                <div class="hero-copy">
                    <h1 id="hero-heading">
                        <span><?= $t('headline') ?></span>
                        <em><?= $t('headline_accent') ?></em>
                    </h1>
                    <p class="hero-intro"><?= $t('hero_intro') ?><br><strong><?= $t('hero_location') ?></strong></p>
                    <div class="hero-actions">
                        <a class="button primary" href="<?= $register ?>"><?= $t('start') ?><i class="ti ti-arrow-right forward" aria-hidden="true"></i></a>
                        <a class="button secondary" href="#solutions"><?= $t('discover') ?></a>
                    </div>
                </div>

                <div class="hero-art" aria-hidden="true">
                    <div class="hero-parcel">
                        <img class="hero-parcel-image" src="Landing_Assets/img/valimex/parcel-purple.webp" alt="" width="1536" height="1024" fetchpriority="high">
                        <span class="parcel-mark landing-wordmark"><img src="<?= $logo ?>" alt="" width="1254" height="1254"></span>
                        <div class="parcel-sheen"></div>
                    </div>
                    <div class="glass float-card transit-card">
                        <div class="transit-label"><i class="ti ti-map-pin-filled"></i><span><?= $t('in_transit') ?></span></div>
                        <div class="transit-progress"><span></span><span></span><span></span></div>
                    </div>
                    <div class="glass float-card cod-card">
                        <i class="ti ti-cash"></i><span><?= $t('cod') ?></span><i class="ti ti-circle-check-filled check"></i>
                    </div>
                    <div class="glass float-card route-card">
                        <i class="ti ti-map-pin-filled"></i><span class="route-line"></span><i class="ti ti-map-pin-filled"></i>
                    </div>
                </div>
            </section>

            <section class="shell track-wrap" id="suivi" aria-labelledby="tracking-heading">
                <form class="glass tracking-panel" action="./<?= $languageQuery ?>#suivi" method="post" novalidate
                      data-invalid="<?= $t('track_invalid') ?>" data-unavailable="<?= $t('track_unavailable') ?>">
                    <span class="tracking-pulse" aria-hidden="true"></span>
                    <h2 id="tracking-heading"><span class="tracking-icon"><i class="ti ti-package" aria-hidden="true"></i></span><?= $t('track_title') ?></h2>
                    <div class="tracking-field">
                        <label class="visually-hidden" for="tracking-number"><?= $t('track_placeholder') ?></label>
                        <input id="tracking-number" name="tracking" type="text" autocomplete="off" spellcheck="false" maxlength="100" required
                               dir="auto" placeholder="<?= $t('track_placeholder') ?>" aria-describedby="tracking-feedback"
                               <?= $trackingError ? 'aria-invalid="true"' : '' ?>>
                        <button class="button primary tracking-submit" type="submit" aria-label="<?= $t('track_submit') ?>"><i class="ti ti-arrow-right forward" aria-hidden="true"></i></button>
                    </div>
                    <p id="tracking-feedback" class="tracking-feedback" role="status"<?= $trackingError ? ' data-error' : '' ?>><?= $trackingMessage ?></p>
                </form>
            </section>
        </div>

        <section class="services-strip" id="solutions" aria-labelledby="services-heading">
            <h2 class="visually-hidden" id="services-heading"><?= $t('solutions') ?></h2>
            <ul class="shell service-list" role="list">
                <?php foreach ($services as $key => $icon): ?>
                    <li><i class="ti ti-<?= $icon ?>" aria-hidden="true"></i><span><?= $t($key) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="shell section-space process-section" aria-labelledby="process-heading">
            <p class="eyebrow"><?= $t('process') ?></p>
            <h2 id="process-heading"><?= $t('process_title') ?></h2>
            <ol class="process-list" role="list">
                <?php foreach ($steps as $key => $icon): ?>
                    <li><span class="step-icon"><i class="ti ti-<?= $icon ?>" aria-hidden="true"></i></span><h3><?= $t($key) ?></h3></li>
                <?php endforeach; ?>
            </ol>
        </section>

        <div class="shell feature-grid">
            <section class="feature feature-pricing" id="tarifs" aria-labelledby="rates-heading">
                <div class="feature-content">
                    <i class="ti ti-receipt feature-icon" aria-hidden="true"></i>
                    <h2 id="rates-heading"><?= $t('rates_title') ?></h2>
                    <p><?= $t('rates_intro') ?></p>
                    <a class="button secondary" href="<?= $pricing ?>"><?= $t('see_rates') ?></a>
                </div>
            </section>
            <section class="feature feature-coverage" id="couverture" aria-labelledby="coverage-heading">
                <img src="Landing_Assets/img/valimex/coverage.webp" alt="" width="1040" height="693" loading="lazy" decoding="async">
                <div class="feature-content">
                    <p class="eyebrow"><?= $t('coverage') ?></p>
                    <h2 id="coverage-heading"><?= $t('coverage_title') ?></h2>
                    <p><?= $t('coverage_intro') ?></p>
                    <a class="button secondary" href="<?= $pricing ?>#villes"><?= $t('see_cities') ?></a>
                </div>
            </section>
        </div>

        <section class="shell section-space" aria-labelledby="partner-heading">
            <div class="partner-card">
                <div><h2 id="partner-heading"><?= $t('partner_title') ?></h2><p><?= $t('partner_intro') ?></p></div>
                <a class="button primary" href="<?= $register ?>"><?= $t('partner') ?><i class="ti ti-arrow-right forward" aria-hidden="true"></i></a>
            </div>
        </section>

        <section class="shell faq-section" id="faq" aria-labelledby="faq-heading">
            <h2 id="faq-heading"><?= $t('faq_title') ?></h2>
            <div class="faq-list">
                <?php foreach (['create', 'track', 'cod', 'contact'] as $topic): ?>
                    <details name="valimex-faq">
                        <summary><?= $t('faq_' . $topic) ?><i class="ti ti-plus" aria-hidden="true"></i></summary>
                        <p><?= $t('answer_' . $topic) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <footer class="site-footer" id="ContactUs">
        <div class="shell">
            <div class="footer-main">
                <a class="brand" href="./<?= $languageQuery ?>" aria-label="<?= $t('home') ?>">
                    <span class="landing-wordmark"><img src="<?= $logo ?>" alt="VALIMEX" width="1254" height="1254" loading="lazy"></span>
                </a>
                <nav class="footer-links" aria-label="<?= $t('navigation') ?>">
                    <a href="#solutions"><?= $t('solutions') ?></a>
                    <a href="<?= $pricing ?>"><?= $t('rates') ?></a>
                    <a href="#suivi"><?= $t('tracking') ?></a>
                    <a href="#faq"><?= $t('faq_title') ?></a>
                    <?php foreach ($sellerLegalLinks as [$legalHref, $legalLabel]): ?>
                        <a href="<?= htmlspecialchars($legalHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($legalLabel, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </nav>
                <div class="footer-contact">
                    <h2><?= $t('contact') ?></h2>
                    <a href="<?= $login ?>"><?= $t('support_link') ?></a>
                    <div class="social-links">
                        <a href="https://www.facebook.com/profile.php?id=61552925746838" aria-label="Facebook"><i class="ti ti-brand-facebook" aria-hidden="true"></i></a>
                        <a href="https://www.instagram.com/vitliv.ma/" aria-label="Instagram"><i class="ti ti-brand-instagram" aria-hidden="true"></i></a>
                    </div>
                </div>
            </div>
            <p class="copyright">© <?= gmdate('Y') ?> VALIMEX. <?= $t('rights') ?></p>
        </div>
    </footer>
</body>
</html>
