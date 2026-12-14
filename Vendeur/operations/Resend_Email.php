<?php
require __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../../Config/Public_Account_Recovery.php';
session_start();

$email = $_SESSION['mail'] ?? '';
$csrf = $_POST['csrf'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrf) || !isset($_SESSION['valimex_resend_csrf'])
    || !hash_equals($_SESSION['valimex_resend_csrf'], $csrf) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(403);
    exit('Impossible de renvoyer le lien. Veuillez vous reconnecter.');
}
if (valimexRateAllowed($pdo, 'seller-resend', $email, 12, 3)) {
    try {
        $mail = publicAccountMailer();
        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("UPDATE vendeurs SET verification_code = ? WHERE email = ? AND statut_compte = 'non_verifie'");
        $stmt->execute([valimexSellerVerificationRecord($token), $email]);
        if ($stmt->rowCount() === 1) {
            sendSellerActivation($mail, $email, $token);
        }
    } catch (Exception $error) {
        error_log('VALIMEX seller verification: message could not be resent.');
    }
}
publicAccountRedirect('../Verify_Email', 'Si une activation est en attente, un nouveau lien sera envoyé.', 'success');

