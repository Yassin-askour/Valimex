<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

valimexRequireFormToken('change-password');
$redirect = Livreur_URL_ . 'Parametre_Security';
$current = valimexPostText('currentPassword');
$password = valimexPostText('newPassword');
$confirm = valimexPostText('confirmPassword');

if (!valimexNewPasswordValid($password) || !preg_match('/[a-z]/', $password) || !preg_match('/[\d\s\W]/', $password)) {
    message('Le nouveau mot de passe ne répond pas aux exigences.', $redirect, 'error');
}
if ($password !== $confirm) {
    message('Le nouveau mot de passe et sa confirmation ne correspondent pas.', $redirect, 'error');
}
if (!valimexRateAllowed($pdo, 'password-change-courier', (string) $user_id, 20, 6)) {
    message('Trop de tentatives. Veuillez réessayer dans quelques minutes.', $redirect, 'error');
}
try {
    if (!valimexChangePassword($pdo, 'courier', (int) $user_id, $current, $password)) {
        message('Le mot de passe actuel est incorrect.', $redirect, 'error');
    }
} catch (PDOException | ValueError $error) {
    message(valimexSafeError($error), $redirect, 'error');
}
message('Mot de passe mis à jour avec succès.', $redirect, 'success');

