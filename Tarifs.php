<?php
require __DIR__ . '/Landing_Assets/valimex-copy.php';
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/Landing_Assets/valimex-auth.php';

try {
    $villes = valimexCityCatalog($pdo);
} catch (PDOException $error) {
    error_log($error->getMessage());
    $villes = [];
}

$home = './' . $languageQuery;
$rates = [
    'frais_livraison_m' => $t('same_city'),
    'frais_livraison_a' => $t('other_city'),
    'frais_retour_m' => $t('same_return'),
    'frais_retour_a' => $t('other_return'),
    'frais_refus_m' => $t('same_refusal'),
    'frais_refus_a' => $t('other_refusal'),
];
?>
<!doctype html>
<html class="valimex-public public-rates" lang="<?= $language ?>" dir="<?= $arabic ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6effc">
    <meta name="description" content="<?= $t('rates_intro') ?>">
    <title><?= $t('city_list') ?> — VALIMEX</title>
    <?php require_once __DIR__ . '/Config/Favicon_Head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&amp;family=Noto+Sans+Arabic:wght@400;500;600;700;800;900&amp;display=swap">
    <link rel="stylesheet" href="Landing_Assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="Landing_Assets/css/valimex.css">
    <link rel="stylesheet" href="Landing_Assets/css/valimex-public.css">
    <script defer src="<?= publicPageText(Cdn_URL_) ?>assets/js/city-catalog.js?v=3"></script>
</head>
<body>
    <header class="site-header pricing-header">
        <div class="shell header-inner">
            <a class="brand" href="<?= $home ?>" aria-label="<?= $t('home') ?>">
                <?php publicPageLogo(); ?>
            </a>
            <nav class="language-switch" aria-label="<?= $t('language') ?>">
                <a href="Tarifs" lang="fr" aria-label="Français"<?= !$arabic ? ' aria-current="page"' : '' ?>>FR</a>
                <a href="Tarifs?lang=ar" lang="ar" aria-label="العربية"<?= $arabic ? ' aria-current="page"' : '' ?>>AR</a>
            </nav>
        </div>
    </header>
    <main class="pricing-page">
        <section class="shell" id="villes" aria-labelledby="city-heading">
            <h1 id="city-heading"><?= $t('city_list') ?></h1>
            <p class="section-intro"><?= $t('rates_intro') ?></p>
            <?php if ($villes): ?>
                <label for="tariff-city-search"><?= $arabic ? 'البحث عن مدينة' : 'Rechercher une ville' ?></label>
                <input type="search" id="tariff-city-search" class="form-control" autocomplete="off">
                <p id="tariff-city-empty" role="status" hidden><?= $arabic ? 'لم يتم العثور على مدينة.' : 'Aucune ville trouvée.' ?></p>
                <div class="rates-table" role="region" tabindex="0" aria-labelledby="city-heading">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col"><?= $t('city') ?></th>
                                <?php foreach ($rates as $label): ?>
                                    <th scope="col"><?= $label ?></th>
                                <?php endforeach; ?>
                                <th scope="col"><?= $t('estimates') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($villes as $ville): ?>
                                <tr data-tariff-city="<?= publicPageText(valimexCityKey(implode(' ', [$ville['name'], ...$ville['search_names']]))) ?>">
                                    <th scope="row"><bdi><?= htmlspecialchars($ville['name'], ENT_QUOTES, 'UTF-8') ?></bdi></th>
                                    <?php $sameFee = valimexCityDeliveryFee($ville, 'same'); $otherFee = valimexCityDeliveryFee($ville, 'other'); ?>
                                    <?php foreach (array_keys($rates) as $column):
                                        $deliveryFee = str_ends_with($column, '_m') ? $sameFee : $otherFee;
                                        $fee = $deliveryFee === null || str_starts_with($column, 'frais_livraison_') ? $deliveryFee : (int) $ville[$column]; ?>
                                        <td><?= $fee === null ? '—' : $fee . ' ' . $t('currency') ?></td>
                                    <?php endforeach; ?>
                                    <td><?php if ($sameFee === null && $otherFee === null): ?>—<?php else: ?><bdi><?= (int) $ville['delai_min'] ?><?= $ville['delai_min'] !== $ville['delai_max'] ? '–' . (int) $ville['delai_max'] : '' ?></bdi> <?= $t('hours') ?><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p><?= $t('rates_empty') ?></p>
            <?php endif; ?>
        </section>
    </main>
    <footer class="site-footer">
        <div class="shell">
            <nav class="footer-links" aria-label="<?= $t('navigation') ?>">
                <a href="<?= $home ?>"><?= $t('back_home') ?></a>
                <a href="<?= $home ?>#ContactUs"><?= $t('contact') ?></a>
            </nav>
        </div>
    </footer>
</body>
</html>
