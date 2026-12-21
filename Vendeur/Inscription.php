<?php
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/../Landing_Assets/valimex-auth.php';
require_once __DIR__ . '/../Config/Seller_Legal.php';
session_start();

$legalLanguage = sellerLegalLanguage();
$legalArabic = $legalLanguage === 'ar';
$legalLinks = sellerLegalLinks(Vendeur_URL_, $legalLanguage);
$legalFeedback = $_SESSION['seller_registration_legal'] ?? [];
unset($_SESSION['seller_registration_legal']);
$previous = $legalFeedback['values'] ?? [];
$old = static fn (string $key): string => publicPageText($previous[$key] ?? '');
$legalRequired = $legalArabic ? 'يرجى قبول شروط الاستخدام وسياسة الخصوصية لإنشاء الحساب.'
    : 'Acceptez les Conditions d’utilisation et la Politique de confidentialité pour créer votre compte.';
$legalError = ($legalFeedback['error'] ?? '') === 'version'
    ? ($legalArabic ? 'تم تحديث الوثائق. يرجى قراءتها وقبولها مجدداً.' : 'Les documents ont changé. Consultez les versions actuelles et acceptez-les de nouveau.')
    : (isset($legalFeedback['error']) ? $legalRequired : '');
$cities = $pdo->query("SELECT name FROM villes WHERE statu = 'Active' ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
publicAuthStart('vendeur', 'register', 'Créer un compte vendeur', 'Renseignez vos coordonnées pour ouvrir votre espace vendeur.');
?>
<p class="auth-required"><span aria-hidden="true">*</span> Champs obligatoires</p>
<form id="formAuthentication" class="auth-form" data-public-auth data-seller-registration action="<?= publicPageText(Vendeur_URL_ . 'operations/Inscription' . ($legalArabic ? '?lang=ar' : '')) ?>" method="post" enctype="application/x-www-form-urlencoded">
    <?= valimexFormTokenField('register') ?>
    <fieldset>
        <legend>Votre activité</legend>
        <div class="auth-fields">
            <div class="auth-field mb-6">
                <label for="full_name">Nom complet <span aria-hidden="true">*</span></label>
                <input class="form-control" type="text" id="full_name" name="full_name" autocomplete="name" value="<?= $old('full_name') ?>" required>
            </div>
            <div class="auth-field mb-6">
                <label for="brand_name">Nom de la marque <span aria-hidden="true">*</span></label>
                <input class="form-control" type="text" id="brand_name" name="brand_name" autocomplete="organization" value="<?= $old('brand_name') ?>" required>
            </div>
        </div>
    </fieldset>
    <fieldset>
        <legend>Vos coordonnées</legend>
        <div class="auth-fields">
            <div class="auth-field mb-6">
                <label for="phone">Téléphone <span aria-hidden="true">*</span></label>
                <input class="form-control" type="tel" id="phone" name="phone" autocomplete="tel" value="<?= $old('phone') ?>" required>
            </div>
            <div class="auth-field mb-6">
                <label for="email">Adresse e-mail <span aria-hidden="true">*</span></label>
                <input class="form-control" type="email" id="email" name="email" autocomplete="email" autocapitalize="none" spellcheck="false" value="<?= $old('email') ?>" required>
            </div>
            <?php publicAuthCity($cities, $previous['ville'] ?? ''); ?>
        </div>
    </fieldset>
    <?php publicAuthPassword('password', 'Mot de passe *', 'new-password', true, '8 caractères minimum.'); ?>
    <input type="hidden" name="terms_version" value="<?= SELLER_TERMS_VERSION ?>">
    <input type="hidden" name="privacy_version" value="<?= SELLER_PRIVACY_VERSION ?>">
    <div class="auth-seller-legal" lang="<?= $legalLanguage ?>" dir="<?= $legalArabic ? 'rtl' : 'ltr' ?>">
        <label class="auth-legal-choice">
            <input type="checkbox" name="seller_legal_acceptance" id="seller-legal-acceptance" value="1" required
                   data-required-message="<?= publicPageText($legalRequired) ?>" aria-describedby="seller-legal-hint seller-legal-error"
                   <?= $legalError !== '' ? 'aria-invalid="true"' : '' ?>>
            <span>
                <?= $legalArabic ? 'قرأت وأوافق على' : 'J’ai lu et j’accepte les' ?>
                <a href="<?= publicPageText($legalLinks['terms'][0]) ?>" target="_blank" rel="noopener"><?= publicPageText($legalLinks['terms'][1]) ?></a>
                <?= $legalArabic ? 'و' : 'et la' ?>
                <a href="<?= publicPageText($legalLinks['privacy'][0]) ?>" target="_blank" rel="noopener"><?= publicPageText($legalLinks['privacy'][1]) ?></a>
                <?= $legalArabic ? 'الخاصة بـ VALIMEX.' : 'de VALIMEX.' ?>
            </span>
        </label>
        <p class="auth-hint" id="seller-legal-hint"><?= $legalArabic ? 'تفتح الوثائق في علامة تبويب جديدة وتبقى البيانات المدخلة هنا.' : 'Les documents s’ouvrent dans un nouvel onglet. Votre saisie reste ici.' ?></p>
        <p class="auth-legal-error" id="seller-legal-error" role="alert" <?= $legalError === '' ? 'hidden' : '' ?>><?= publicPageText($legalError) ?></p>
    </div>
    <button class="auth-submit" type="submit">Créer mon compte <i class="ti ti-arrow-right" aria-hidden="true"></i></button>
</form>
<p class="auth-related">Déjà un compte ? <a href="Connecter">Se connecter</a></p>
<?php publicAuthEnd($legalLinks, $legalLanguage);
