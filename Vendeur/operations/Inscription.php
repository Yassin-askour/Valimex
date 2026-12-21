<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Public_Account_Recovery.php';
require_once __DIR__ . '/../../Config/Public_Auth.php';
require_once __DIR__ . '/../../Config/Seller_Legal.php';
session_start();

valimexRequireFormToken('register');
$registerUrl = Vendeur_URL_ . 'Inscription' . (sellerLegalLanguage() === 'ar' ? '?lang=ar' : '');
if (!valimexRateAllowed($pdo, 'register-seller', '', 12)) {
    publicAccountRedirect($registerUrl, 'Trop de tentatives. Veuillez réessayer dans quelques minutes.');
}
$accepted = ($_POST['seller_legal_acceptance'] ?? null) === '1';
$current = ($_POST['terms_version'] ?? null) === SELLER_TERMS_VERSION
    && ($_POST['privacy_version'] ?? null) === SELLER_PRIVACY_VERSION;
if (!$accepted || !$current) {
    $values = [];
    foreach (['full_name' => 100, 'brand_name' => 100, 'email' => 254, 'phone' => 30, 'ville' => 255] as $field => $limit) {
        $values[$field] = mb_substr(valimexPostText($field), 0, $limit, 'UTF-8');
    }
    $_SESSION['seller_registration_legal'] = ['values' => $values, 'error' => $accepted ? 'version' : 'required'];
    header('Location: ' . $registerUrl . '#seller-legal-acceptance', true, 303);
    exit;
}
$name = valimexPostText('full_name');
$store = str_replace(' ', '_', valimexPostText('brand_name'));
$phone = valimexMoroccanPhone(valimexPostText('phone'));
$email = valimexPostText('email');
$password = valimexPostText('password');
$city = valimexPostText('ville');
if (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M} ’'\-]{1,99}$/uD", $name)
    || !preg_match('/^[\p{L}\p{M}\p{N}_.-]{2,100}$/uD', $store)
    || $phone === null || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !valimexRegistrationCity($pdo, $city)) {
    publicAccountRedirect($registerUrl, 'Vérifiez le nom, la boutique, le téléphone, l’e-mail et la ville.');
}
if (!valimexNewPasswordValid($password)) {
    publicAccountRedirect($registerUrl, 'Le mot de passe doit comporter au moins 8 caractères et au plus 72 octets.');
}

try {
    $mail = publicAccountMailer();
    $token = bin2hex(random_bytes(32));
    $issued = valimexSellerVerificationRecord($token);
    $insert = $pdo->prepare("INSERT INTO vendeurs
        (code_vendeur, nom_store, nom_complet, email, telephone, password, ville_ramassage, statut_compte, verification_code,
         terms_accepted_version, privacy_accepted_version, legal_accepted_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'non_verifie', ?, ?, ?, UTC_TIMESTAMP())");
    $insert->execute(['VL' . strtoupper(bin2hex(random_bytes(4))), $store, $name, $email, $phone,
        password_hash($password, PASSWORD_DEFAULT), $city, $issued, SELLER_TERMS_VERSION, SELLER_PRIVACY_VERSION]);
    $_SESSION['mail'] = $email;
    sendSellerActivation($mail, $email, $token);
} catch (PDOException $error) {
    if ($error->getCode() !== '23000') {
        error_log('VALIMEX seller registration: database write failed.');
        publicAccountRedirect($registerUrl, 'Une erreur inattendue est survenue. Veuillez réessayer plus tard.');
    }
} catch (Exception $error) {
    error_log('VALIMEX seller registration: activation email unavailable.');
    if (!isset($_SESSION['mail']) || $_SESSION['mail'] !== $email) {
        publicAccountRedirect($registerUrl, 'L’inscription est momentanément indisponible. Veuillez réessayer plus tard.');
    }
}
publicAccountRedirect('../Verify_Email', 'Si votre demande a pu être enregistrée, vous recevrez un lien d’activation.', 'success');

