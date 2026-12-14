<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Public_Account_Recovery.php';
require_once __DIR__ . '/../../Config/Public_Auth.php';
session_start();

valimexRequireFormToken('register');
if (!valimexRateAllowed($pdo, 'register-courier', '', 12)) {
    publicAccountRedirect('../Inscription', 'Trop de tentatives. Veuillez réessayer dans quelques minutes.');
}
$name = valimexPostText('full_name');
$cin = strtoupper(valimexPostText('cin'));
$phone = valimexMoroccanPhone(valimexPostText('phone'));
$email = valimexPostText('email');
$password = valimexPostText('password');
$city = valimexPostText('ville');

if (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M} ’'\-]{4,99}$/uD", $name) || !str_contains($name, ' ')) {
    publicAccountRedirect('../Inscription', 'Nom complet invalide.');
}
if (!preg_match('/^[A-Z0-9]{5,8}$/D', $cin)) {
    publicAccountRedirect('../Inscription', 'Le numéro CIN est invalide.');
}
if ($phone === null || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !valimexRegistrationCity($pdo, $city)) {
    publicAccountRedirect('../Inscription', 'Vérifiez le téléphone, l’e-mail et la ville.');
}
if (!valimexNewPasswordValid($password) || valimexPostText('terms') !== 'on') {
    publicAccountRedirect('../Inscription', 'Utilisez un mot de passe de 8 caractères minimum et acceptez les conditions.');
}
$confirmation = 'Si votre candidature a pu être enregistrée, VALIMEX la vérifiera avant d’activer le compte.';
try {
    valimexLockCourierIdentity($pdo);
    if (valimexCourierIdentityAvailable($pdo, $email, $phone, $cin)) {
        // The existing admin activation and assignment screens approve the account.
        $insert = $pdo->prepare("INSERT INTO livreurs
            (nom_complet, email, mot_de_passe, telephone, hub_id, type, cin, statut)
            VALUES (?, ?, ?, ?, 0, 'Livreur', ?, 'Inactive')");
        $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $cin]);
    }
} catch (PDOException | RuntimeException $error) {
    if ($error->getCode() !== '23000') {
        error_log('VALIMEX courier registration: account write unavailable.');
        publicAccountRedirect('../Inscription', 'Une erreur inattendue est survenue. Veuillez réessayer plus tard.');
    }
}
publicAccountRedirect('../Connecter', $confirmation, 'success');

