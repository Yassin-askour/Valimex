<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Public_Account_Recovery.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    publicAccountRedirect('../Verify_Email', 'Ce lien doit être renouvelé. Connectez-vous pour obtenir un nouveau lien.');
}
valimexRequireFormToken('activate');
$token = valimexPostText('recovery_code');
if (!preg_match('/^[a-f0-9]{64}$/D', $token) || !valimexRateAllowed($pdo, 'seller-activate', '', 25)) {
    publicAccountRedirect('../Verify_Email', 'Code de vérification non valide ou expiré.');
}
$prefix = 'v1:' . hash('sha256', $token) . ':';
$stmt = $pdo->prepare("UPDATE vendeurs SET verification_code = NULL, statut_compte = 'actif'
    WHERE statut_compte = 'non_verifie' AND verification_code LIKE ?
    AND CAST(SUBSTRING_INDEX(verification_code, ':', -1) AS UNSIGNED) > ?");
$stmt->execute([$prefix . '%', time()]);
if ($stmt->rowCount() !== 1) {
    publicAccountRedirect('../Verify_Email', 'Code de vérification non valide ou expiré.');
}
unset($_SESSION['mail'], $_SESSION['valimex_resend_csrf']);
publicAccountRedirect('../Connecter', 'Votre compte a été activé avec succès ! Vous pouvez désormais vous connecter.', 'success');

