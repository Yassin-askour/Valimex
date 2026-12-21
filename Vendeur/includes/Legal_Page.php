<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Seller_Legal.php';
require_once __DIR__ . '/../../Landing_Assets/valimex-auth.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex');
$language = sellerLegalLanguage();
$arabic = $language === 'ar';
$documents = sellerLegalLinks(Vendeur_URL_, $language);
$otherLanguage = sellerLegalLinks(Vendeur_URL_, $arabic ? 'fr' : 'ar');
$registerUrl = Vendeur_URL_ . 'Inscription' . ($arabic ? '?lang=ar' : '');
$title = $documents[$legalDocument][1];
$version = $legalDocument === 'terms' ? SELLER_TERMS_VERSION : SELLER_PRIVACY_VERSION;
$content = (require __DIR__ . '/Legal_Content.php')[$language][$legalDocument];
$references = $legalDocument === 'terms' ? [
    ['https://adala.justice.gov.ma/api/uploads/2024/03/01/protection%20de%20consommateur-1709283839988.pdf#page=3', $arabic ? 'القانون 31-08، الفصل المتعلق بنطاق التطبيق' : 'Loi 31-08, champ d’application et article 2'],
] : [
    [$arabic ? 'https://www.cndp.ma/wp-content/uploads/2022/08/Loi-09-08-Ar.pdf' : 'https://www.cndp.ma/wp-content/uploads/2023/11/Loi-09-08-Fr.pdf', $arabic ? 'القانون 09-08' : 'Loi 09-08'],
    ['https://www.cndp.ma/personnes-concernees/', $arabic ? 'اللجنة الوطنية، حقوق الأشخاص المعنيين والشكاوى' : 'CNDP, droits des personnes et dépôt de plainte'],
];
?>
<!doctype html>
<html lang="<?= $language ?>" dir="<?= $arabic ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= publicPageText($title) ?> — VALIMEX</title>
    <?php require __DIR__ . '/../../Config/Favicon_Head.php'; ?>
    <link rel="stylesheet" href="<?= publicPageText(publicPageAsset('css/valimex-seller-legal.css')) ?>">
</head>
<body class="seller-legal">
    <header class="legal-header"><div class="legal-shell legal-header-inner">
        <a class="legal-brand" href="<?= publicPageText(Website_URL_) ?>" aria-label="VALIMEX"><?php publicPageLogo(); ?></a>
        <a href="<?= publicPageText($registerUrl) ?>"><?= $arabic ? 'العودة إلى التسجيل' : 'Revenir à l’inscription' ?></a>
    </div></header>
    <main class="legal-shell legal-main" id="contenu">
        <header class="legal-heading">
            <nav class="legal-nav" aria-label="<?= $arabic ? 'الوثائق القانونية' : 'Documents légaux' ?>">
                <?php foreach ($documents as $key => [$href, $label]): ?>
                    <a href="<?= publicPageText($href) ?>"<?= $key === $legalDocument ? ' aria-current="page"' : '' ?>><?= publicPageText($label) ?></a>
                <?php endforeach; ?>
                <a href="<?= publicPageText($otherLanguage[$legalDocument][0]) ?>" lang="<?= $arabic ? 'fr' : 'ar' ?>"><?= $arabic ? 'Français' : 'العربية' ?></a>
            </nav>
            <h1><?= publicPageText($title) ?></h1>
            <p><?= $arabic ? 'آخر تحديث' : 'Mis à jour le' ?> <time datetime="<?= SELLER_LEGAL_UPDATED ?>"><?= SELLER_LEGAL_UPDATED ?></time> · <span dir="ltr"><?= publicPageText($version) ?></span></p>
        </header>
        <p class="legal-draft"><?= $arabic ? 'مشروع للمراجعة. يجب استكمال البيانات المحددة قبل نشر النصوص.' : 'Projet à vérifier. Les mentions à compléter doivent être renseignées avant publication.' ?></p>
        <div class="legal-grid">
            <nav class="legal-toc" aria-label="<?= $arabic ? 'المحتويات' : 'Sommaire' ?>">
                <h2><?= $arabic ? 'المحتويات' : 'Sommaire' ?></h2>
                <ul><?php foreach ($content as $id => [$heading]): ?><li><a href="#<?= $id ?>"><?= publicPageText($heading) ?></a></li><?php endforeach; ?></ul>
            </nav>
            <article class="legal-article">
                <?php foreach ($content as $id => [$heading, $paragraph]): ?>
                    <section id="<?= $id ?>">
                        <h2><?= publicPageText($heading) ?></h2>
                        <?php $parts = preg_split('/(?=\[)/u', $paragraph, 2); ?>
                        <p><?= publicPageText(trim($parts[0])) ?></p>
                        <?php if (isset($parts[1])): ?><p class="legal-pending"><?= publicPageText($parts[1]) ?></p><?php endif; ?>
                    </section>
                <?php endforeach; ?>
                <section aria-labelledby="references-title">
                    <h2 id="references-title"><?= $arabic ? 'المراجع الرسمية' : 'Références officielles' ?></h2>
                    <ul><?php foreach ($references as [$href, $label]): ?><li><a href="<?= publicPageText($href) ?>"><?= publicPageText($label) ?></a></li><?php endforeach; ?></ul>
                </section>
            </article>
        </div>
    </main>
    <footer class="legal-shell legal-footer">
        <div>© <?= gmdate('Y') ?> VALIMEX<br>
            <small><?= $arabic ? 'إذا كان التسجيل مفتوحاً في علامة تبويب أخرى، فارجع إليها لاستئناف إدخال بياناتك.' : 'Si l’inscription est déjà ouverte dans un autre onglet, revenez à cet onglet pour retrouver votre saisie.' ?></small></div>
        <a href="<?= publicPageText($registerUrl) ?>"><?= $arabic ? 'العودة إلى التسجيل' : 'Revenir à l’inscription' ?></a>
    </footer>
</body>
</html>
