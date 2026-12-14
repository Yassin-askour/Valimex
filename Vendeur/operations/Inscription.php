<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Public_Account_Recovery.php';
require_once __DIR__ . '/../../Config/Public_Auth.php';
session_start();

valimexRequireFormToken('register');
if (!valimexRateAllowed($pdo, 'register-seller', '', 12)) {
    publicAccountRedirect('../Inscription', 'Trop de tentatives. Veuillez réessayer dans quelques minutes.');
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
    publicAccountRedirect('../Inscription', 'Vérifiez le nom, la boutique, le téléphone, l’e-mail et la ville.');
}
if (!valimexNewPasswordValid($password)) {
    publicAccountRedirect('../Inscription', 'Le mot de passe doit comporter au moins 8 caractères et au plus 72 octets.');
}

try {
    $mail = publicAccountMailer();
    $token = bin2hex(random_bytes(32));
    $issued = valimexSellerVerificationRecord($token);
    $insert = $pdo->prepare("INSERT INTO vendeurs
        (code_vendeur, nom_store, nom_complet, email, telephone, password, ville_ramassage, statut_compte, verification_code)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'non_verifie', ?)");
    $insert->execute(['VL' . strtoupper(bin2hex(random_bytes(4))), $store, $name, $email, $phone,
        password_hash($password, PASSWORD_DEFAULT), $city, $issued]);
    $_SESSION['mail'] = $email;
    sendSellerActivation($mail, $email, $token);
} catch (PDOException $error) {
    if ($error->getCode() !== '23000') {
        error_log('VALIMEX seller registration: database write failed.');
        publicAccountRedirect('../Inscription', 'Une erreur inattendue est survenue. Veuillez réessayer plus tard.');
    }
} catch (Exception $error) {
    error_log('VALIMEX seller registration: activation email unavailable.');
    if (!isset($_SESSION['mail']) || $_SESSION['mail'] !== $email) {
        publicAccountRedirect('../Inscription', 'L’inscription est momentanément indisponible. Veuillez réessayer plus tard.');
    }
}
publicAccountRedirect('../Verify_Email', 'Si votre demande a pu être enregistrée, vous recevrez un lien d’activation.', 'success');

