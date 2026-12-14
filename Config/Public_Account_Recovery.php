<?php

require_once __DIR__ . '/Public_Mail.php';

function publicAccountRedirect(string $path, string $message, string $type = 'error'): never
{
    $_SESSION[$type] = urlencode($message);
    header('Location: ' . $path, true, 303);
    exit;
}

function valimexIssueResetToken(PDO $pdo, string $role, int $id): string
{
    $code = bin2hex(random_bytes(32));
    $record = $pdo->prepare('INSERT INTO auth_password_resets (account_role, account_id, token_digest, expires_at)
        VALUES (?, ?, UNHEX(?), UTC_TIMESTAMP() + INTERVAL 30 MINUTE)
        ON DUPLICATE KEY UPDATE token_digest = VALUES(token_digest), expires_at = VALUES(expires_at)');
    $record->execute([$role, $id, hash('sha256', $code)]);
    return $code;
}

function requestPublicReset(PDO $pdo, bool $courier): never
{
    valimexRequireFormToken('recover');
    $role = $courier ? 'courier' : 'seller';
    $forgot = '../Forgot_Password';
    $email = valimexPostText('email');
    $confirmation = 'Si un compte correspond à cette adresse, un lien de réinitialisation vous sera envoyé.';
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        publicAccountRedirect($forgot, "Format d'e-mail invalide.");
    }

    if (valimexRateAllowed($pdo, 'recover-' . $role, $email, 15, 3)) {
        try {
            $pdo->beginTransaction();
            $find = $pdo->prepare($courier ? 'SELECT id FROM livreurs WHERE email = ? FOR UPDATE'
                : 'SELECT id FROM vendeurs WHERE email = ? FOR UPDATE');
            $find->execute([$email]);
            $id = $find->fetchColumn();
            if ($id) {
                $mail = publicAccountMailer();
                $code = valimexIssueResetToken($pdo, $role, (int) $id);
            }
            $pdo->commit();
            if ($id) {
                $mail->addAddress($email);
                $mail->Subject = 'Réinitialiser votre mot de passe VALIMEX';
                $mail->Body = "Pour réinitialiser votre mot de passe, ouvrez ce lien :\r\n\r\n"
                    . ($courier ? Livreur_URL_ : Vendeur_URL_) . 'Reset_Password#code=' . $code
                    . "\r\n\r\nCe lien expire dans 30 minutes. Ignorez ce message si vous n’avez pas demandé la réinitialisation.";
                $mail->send();
            }
        } catch (Exception $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('VALIMEX password recovery: message could not be sent.');
        }
    }
    publicAccountRedirect($forgot, $confirmation, 'success');
}

function handlePublicReset(PDO $pdo, bool|string $portal): bool
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    $role = is_bool($portal) ? ($portal ? 'courier' : 'seller') : $portal;
    $login = $role === 'admin' ? Admin_URL_ . 'Connecter' : 'Connecter';
    $reset = $role === 'admin' ? Admin_URL_ . 'Reset_Password' : 'Reset_Password';
    $fallback = $role === 'admin' ? $login : 'Forgot_Password';
    $key = 'valimex_reset_' . $role;
    if (isset($_GET['code'])) {
        publicAccountRedirect($fallback, 'Ce lien doit être renouvelé. Demandez un nouveau lien de réinitialisation.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_link'])) {
        valimexRequireFormToken('reset-link');
        $code = valimexPostText('recovery_code');
        if (!preg_match('/^[a-f0-9]{64}$/D', $code) || !valimexRateAllowed($pdo, 'claim-' . $role, '', 30)) {
            publicAccountRedirect($fallback, 'Code de réinitialisation invalide ou expiré.');
        }
        $digest = hash('sha256', $code);
        $find = $pdo->prepare('SELECT 1 FROM auth_password_resets
            WHERE account_role = ? AND token_digest = UNHEX(?) AND expires_at > UTC_TIMESTAMP()');
        $find->execute([$role, $digest]);
        if (!$find->fetchColumn()) {
            publicAccountRedirect($fallback, 'Code de réinitialisation invalide ou expiré.');
        }
        session_regenerate_id(true);
        $_SESSION[$key] = $digest;
        unset($_SESSION['valimex_forms']['reset-password']);
        header('Location: ' . $reset, true, 303);
        exit;
    }

    $digest = $_SESSION[$key] ?? null;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return is_string($digest);
    }
    valimexRequireFormToken('reset-password');
    $password = valimexPostText('password');
    if (!valimexNewPasswordValid($password) || ($role === 'admin' && strlen($password) < 12)) {
        $minimum = $role === 'admin' ? 12 : 8;
        publicAccountRedirect($reset, "Le mot de passe doit comporter au moins $minimum caractères et au plus 72 octets.");
    }
    if ($password !== valimexPostText('confirm_password')) {
        publicAccountRedirect($reset, 'Les mots de passe ne correspondent pas.');
    }

    try {
        $pdo->beginTransaction();
        $findSql = 'SELECT account_id FROM auth_password_resets
            WHERE account_role = ? AND token_digest = UNHEX(?) AND expires_at > UTC_TIMESTAMP()';
        $find = $pdo->prepare($findSql);
        $find->execute([$role, $digest ?? '']);
        $id = $find->fetchColumn();
        if (!$id) {
            $pdo->rollBack();
            unset($_SESSION[$key]);
            publicAccountRedirect($fallback, 'Code de réinitialisation invalide ou expiré.');
        }
        [$table] = valimexAccessTable($role);
        $lock = $pdo->prepare("SELECT id FROM $table WHERE id = ?"
            . ($role === 'admin' ? " AND type = 'Admin' AND managed_access = 1" : '') . ' FOR UPDATE');
        $lock->execute([$id]);
        $account = $lock->fetchColumn();
        $fresh = $pdo->prepare($findSql . ' FOR UPDATE');
        $fresh->execute([$role, $digest ?? '']);
        if (!$account || (int) $fresh->fetchColumn() !== (int) $id) {
            $pdo->rollBack();
            unset($_SESSION[$key]);
            publicAccountRedirect($fallback, 'Code de réinitialisation invalide ou expiré.');
        }

        $update = $pdo->prepare(match ($role) {
            'admin' => "UPDATE users SET password = ?, reset_code = NULL, reset_requested_at = NULL, setup_pending = 0 WHERE id = ? AND type = 'Admin'",
            'courier' => 'UPDATE livreurs SET mot_de_passe = ?, reset_code = NULL, reset_requested_at = NULL, setup_pending = 0 WHERE id = ?',
            'seller' => 'UPDATE vendeurs SET password = ?, reset_code = NULL, setup_pending = 0 WHERE id = ?',
        });
        $update->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            unset($_SESSION[$key]);
            publicAccountRedirect($fallback, 'Code de réinitialisation invalide ou expiré.');
        }
        $pdo->prepare('DELETE FROM auth_password_resets WHERE account_role = ? AND account_id = ?')->execute([$role, $id]);
        $pdo->commit();
    } catch (PDOException | ValueError $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VALIMEX password recovery: password update failed.');
        publicAccountRedirect($reset, 'Impossible de réinitialiser votre mot de passe. Veuillez réessayer.');
    }
    unset($_SESSION[$key], $_SESSION['valimex_forms']['reset-password'], $_SESSION['valimex_auth']);
    session_regenerate_id(true);
    publicAccountRedirect($login, 'Votre mot de passe a été réinitialisé avec succès.', 'success');
}

