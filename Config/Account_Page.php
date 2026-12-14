<?php
require_once __DIR__ . '/Account.php';
require_once __DIR__ . '/Public_Auth.php';
require_once __DIR__ . '/Upload_Security.php';

$settings = valimexAccountSettings($accountRole);
$accountId = (int) $user_id;
$accountUrl = $settings['base'] . 'Parametre_Account';
$portal = $accountRole === 'seller' ? 'Vendeur' : ($accountRole === 'courier' ? 'Livreur' : 'Admin');
$includes = dirname(__DIR__) . '/' . $portal . '/includes/';
$account = valimexAccountRecord($pdo, $settings, $accountId);
if ($account === null) {
    header('Location: ' . $settings['base'] . 'Connecter', true, 303);
    exit;
}
valimexAccountSession($accountRole, $account);

$profileFields = ['name', 'email', 'phone', 'address'];
if ($accountRole === 'seller') {
    $profileFields = [...$profileFields, 'shop', 'city'];
}
$values = array_intersect_key($account, array_flip($profileFields));
$profileErrors = $passwordErrors = [];
$notice = $_SESSION['account_notice'] ?? null;
unset($_SESSION['account_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = valimexPostText('account_action');
    if (!in_array($action, ['profile', 'password'], true)) {
        http_response_code(400);
        exit('Formulaire de compte invalide.');
    }
    valimexRequireFormToken('account-' . $action);
    $errors = [];
    $submittedProfile = $values;
    try {
        if ($action === 'profile') {
            foreach ($profileFields as $field) {
                $values[$field] = valimexPostText($field);
            }
            $submittedProfile = $values;
            $errors = valimexSaveAccountProfile($pdo, $accountRole, $settings, $accountId, $account,
                $values, valimexPostText('profile_password'));
        } else {
            $errors = valimexAccountPasswordErrors($pdo, $accountRole, $accountId, valimexPostText('current_password'),
                valimexPostText('new_password'), valimexPostText('confirm_password'));
        }
    } catch (Throwable $error) {
        $errors['form'] = valimexSafeError($error);
    }
    if (!$errors) {
        $_SESSION['account_notice'] = $action;
        header('Location: ' . $accountUrl . ($action === 'password' ? '#mot-de-passe' : ''), true, 303);
        exit;
    }
    http_response_code(422);
    if ($action === 'profile') {
        $values = $submittedProfile;
        $profileErrors = $errors;
    } else {
        $passwordErrors = $errors;
    }
}

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$avatar = valimexAccountAvatarUrl($account['avatar']);
$initial = mb_strtoupper(mb_substr($account['name'], 0, 1)) ?: 'V';
$roleLabel = match ($account['courier_type'] ?? null) {
    'Ramasser' => 'Ramasseur',
    'Sous Livreur' => 'Sous-livreur',
    default => $settings['label'],
};
$cities = [];
if ($accountRole === 'seller') {
    $cities = $pdo->query("SELECT DISTINCT name FROM villes WHERE statu = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($account['city']) && !in_array($account['city'], $cities, true)) {
        array_unshift($cities, $account['city']);
    }
}

$field = static function (string $key, string $label, string $type, string $autocomplete, bool $required,
    array $valueSet, array $errors, string $hint = '', int $limit = 0) use ($e): void {
    $id = 'account-' . str_replace('_', '-', $key);
    $password = $type === 'password';
    $error = $errors[$key] ?? '';
    ?>
    <div class="account-field">
        <label for="<?= $id ?>"><?= $e($label) ?><?= $required ? ' <span aria-hidden="true">*</span>' : '' ?></label>
        <div class="<?= $password ? 'account-password-input' : '' ?>">
            <input class="form-control" id="<?= $id ?>" name="<?= $key ?>" type="<?= $type ?>"
                autocomplete="<?= $autocomplete ?>"<?= $required ? ' required' : '' ?>
                <?= $limit ? ' maxlength="' . $limit . '"' : '' ?>
                <?= !$password ? ' value="' . $e($valueSet[$key] ?? '') . '"' : '' ?>
                <?= $error ? ' aria-invalid="true"' : '' ?>
                <?= ($error || $hint) ? ' aria-describedby="' . $id . '-feedback"' : '' ?>>
            <?php if ($password): ?>
                <button class="account-password-toggle" type="button" data-account-password aria-controls="<?= $id ?>"
                    aria-label="Afficher <?= $e(mb_strtolower($label)) ?>" aria-pressed="false" hidden>
                    <i class="ti ti-eye" aria-hidden="true"></i>
                </button>
            <?php endif; ?>
        </div>
        <?php if ($error || $hint): ?>
            <p class="<?= $error ? 'account-error' : 'account-hint' ?>" id="<?= $id ?>-feedback"><?= $e($error ?: $hint) ?></p>
        <?php endif; ?>
    </div>
    <?php
};
?>
<!doctype html>
<html lang="fr" dir="ltr" class="<?= $accountRole === 'admin' ? 'valimex-admin' : ($accountRole === 'seller' ? 'valimex-seller' : 'account-courier') ?> light-style layout-compact layout-menu-fixed"
    data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($accountRole !== 'seller'): ?><title>Mon compte — VALIMEX</title><?php endif; ?>
    <?php require_once __DIR__ . '/Favicon_Head.php'; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css">
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php if ($accountRole === 'courier'): ?>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap">
    <?php else: ?>
        <?php require $includes . 'Workspace_Head.php'; ?>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/valimex-account.css">
    <script defer src="<?= Cdn_URL_ ?>assets/js/valimex-account.js"></script>
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php require $includes . 'Menu.php'; ?>
            <div class="layout-page">
                <?php require $includes . 'Navbar.php'; ?>
                <main id="<?= $accountRole === 'seller' ? 'seller-main' : ($accountRole === 'admin' ? 'admin-content' : 'livreur-content') ?>"
                    class="account-content content-wrapper">
                    <?php if ($accountRole !== 'seller'): ?><h1>Mon compte</h1><?php endif; ?>
                    <div class="account-overview">
                        <span class="account-avatar" aria-hidden="true">
                            <?php if ($avatar): ?><img src="<?= $e($avatar) ?>" width="56" height="56" alt=""><?php else: ?><?= $e($initial) ?><?php endif; ?>
                        </span>
                        <div class="account-overview-name">
                            <strong><?= $e($account['name']) ?></strong>
                            <span><?= $e($roleLabel) ?><?= $accountRole === 'seller' ? ' · ' . $e($account['shop']) : '' ?></span>
                        </div>
                        <div class="account-overview-links">
                            <a href="#mot-de-passe"><i class="ti ti-lock" aria-hidden="true"></i> Mot de passe</a>
                            <?php if ($accountRole !== 'admin' && valimexCanRoute($accountRole, 'Parametre_Paiement')): ?>
                                <a href="<?= $settings['base'] ?>Parametre_Paiement"><i class="ti ti-credit-card" aria-hidden="true"></i> Paiement</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($notice === 'profile'): ?>
                        <div class="account-notice" role="status"><i class="ti ti-circle-check" aria-hidden="true"></i> Vos informations ont été enregistrées.</div>
                    <?php endif; ?>
                    <div class="account-grid">
                        <section class="account-card" aria-labelledby="account-profile-heading">
                            <h2 id="account-profile-heading"><i class="ti ti-user" aria-hidden="true"></i> Informations personnelles</h2>
                            <?php if ($profileErrors): ?>
                                <div class="account-alert" role="alert"><?= $e($profileErrors['form'] ?? 'Vérifiez les champs signalés.') ?></div>
                            <?php endif; ?>
                            <form class="account-form" action="<?= $accountUrl ?>" method="post" enctype="multipart/form-data" novalidate>
                                <?= valimexFormTokenField('account-profile') ?>
                                <input type="hidden" name="account_action" value="profile">
                                <div class="account-form-grid">
                                    <?php $field('name', 'Nom complet', 'text', 'name', true, $values, $profileErrors, '', 255); ?>
                                    <?php $field('phone', 'Téléphone', 'tel', 'tel', true, $values, $profileErrors, '', 30); ?>
                                </div>
                                <?php $field('email', 'Adresse e-mail', 'email', 'email', true, $values, $profileErrors, '', 254); ?>
                                <?php if ($accountRole === 'admin'): ?>
                                    <div class="account-readonly"><span>Identifiant administrateur</span><strong><?= $e($account['login']) ?></strong></div>
                                <?php endif; ?>
                                <?php if ($accountRole === 'seller'): ?>
                                    <fieldset class="account-extra">
                                        <legend>Boutique et ramassage</legend>
                                        <div class="account-form-grid">
                                            <?php $field('shop', 'Nom de la boutique', 'text', 'organization', true, $values, $profileErrors, '', 255); ?>
                                            <div class="account-field">
                                                <label for="account-city">Ville de ramassage</label>
                                                <select class="form-select" id="account-city" name="city" autocomplete="address-level2"
                                                    <?= isset($profileErrors['city']) ? 'aria-invalid="true" aria-describedby="account-city-feedback"' : '' ?>>
                                                    <option value="">Sélectionnez une ville</option>
                                                    <?php foreach ($cities as $city): ?>
                                                        <option value="<?= $e($city) ?>"<?= $city === $values['city'] ? ' selected' : '' ?>><?= $e($city) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php if (isset($profileErrors['city'])): ?>
                                                    <p class="account-error" id="account-city-feedback"><?= $e($profileErrors['city']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php $field('address', 'Adresse de ramassage', 'text', 'street-address', false, $values, $profileErrors, '', 500); ?>
                                    </fieldset>
                                <?php else: ?>
                                    <?php $field('address', 'Adresse', 'text', 'street-address', false, $values, $profileErrors, '', $accountRole === 'admin' ? 255 : 500); ?>
                                <?php endif; ?>
                                <div class="account-field">
                                    <label for="account-avatar">Photo de profil</label>
                                    <input class="form-control" type="file" id="account-avatar" name="avatar"
                                        accept="image/jpeg,image/png,image/gif" aria-describedby="account-avatar-feedback"
                                        <?= isset($profileErrors['avatar']) ? 'aria-invalid="true"' : '' ?>>
                                    <p class="<?= isset($profileErrors['avatar']) ? 'account-error' : 'account-hint' ?>" id="account-avatar-feedback">
                                        <?= $e($profileErrors['avatar'] ?? 'JPG, PNG ou GIF · ' . $settings['avatar_hint'] . ' maximum.') ?>
                                    </p>
                                </div>
                                <?php if (array_key_exists('document', $account)): ?>
                                    <?php if ($account['document']): ?>
                                        <p class="account-hint"><i class="ti ti-file-check" aria-hidden="true"></i> Pièce d’identité enregistrée.</p>
                                    <?php else: ?>
                                        <div class="account-field">
                                            <label for="account-document">Pièce d’identité</label>
                                            <input class="form-control" type="file" id="account-document" name="document"
                                                accept="image/jpeg,image/png,application/pdf" aria-describedby="account-document-feedback"
                                                <?= isset($profileErrors['document']) ? 'aria-invalid="true"' : '' ?>>
                                            <p class="<?= isset($profileErrors['document']) ? 'account-error' : 'account-hint' ?>" id="account-document-feedback">
                                                <?= $e($profileErrors['document'] ?? 'JPG, PNG ou PDF · 2 Mo maximum.') ?>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php
                                    $confirmHint = match ($accountRole) {
                                        'seller' => 'Requis si vous modifiez l’adresse e-mail ou le nom de la boutique.',
                                        'courier' => 'Requis si vous modifiez l’adresse e-mail ou le numéro de téléphone.',
                                        'admin' => 'Requis si vous modifiez l’adresse e-mail.',
                                    };
                                    $field('profile_password', 'Mot de passe actuel pour confirmer', 'password', 'current-password',
                                        false, [], $profileErrors, $confirmHint);
                                ?>
                                <div><button class="account-submit" type="submit">Enregistrer mes informations</button></div>
                            </form>
                        </section>
                        <section class="account-card" id="mot-de-passe" aria-labelledby="account-password-heading">
                            <h2 id="account-password-heading"><i class="ti ti-lock" aria-hidden="true"></i> Changer le mot de passe</h2>
                            <?php if ($notice === 'password'): ?>
                                <div class="account-notice" role="status"><i class="ti ti-circle-check" aria-hidden="true"></i> Votre mot de passe a été modifié.</div>
                            <?php endif; ?>
                            <?php if ($passwordErrors): ?>
                                <div class="account-alert" role="alert"><?= $e($passwordErrors['form'] ?? 'Vérifiez les champs signalés.') ?></div>
                            <?php endif; ?>
                            <form class="account-form" action="<?= $accountUrl ?>#mot-de-passe" method="post" novalidate>
                                <?= valimexFormTokenField('account-password') ?>
                                <input type="hidden" name="account_action" value="password">
                                <?php $field('current_password', 'Mot de passe actuel', 'password', 'current-password', true, [], $passwordErrors); ?>
                                <?php
                                    $rule = 'Au moins 8 caractères et au plus 72 octets.';
                                    if ($accountRole !== 'seller') {
                                        $rule .= ' Ajoutez une minuscule et un chiffre ou un caractère spécial.';
                                    }
                                    $field('new_password', 'Nouveau mot de passe', 'password', 'new-password', true, [], $passwordErrors, $rule);
                                    $field('confirm_password', 'Confirmer le nouveau mot de passe', 'password', 'new-password', true, [], $passwordErrors);
                                ?>
                                <div><button class="account-submit" type="submit">Modifier le mot de passe</button></div>
                            </form>
                        </section>
                    </div>
                </main>
                <?php require $includes . 'Footer.php'; ?>
                <div class="content-backdrop fade"></div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/hammer/hammer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>
</body>
</html>
