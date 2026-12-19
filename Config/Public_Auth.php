<?php

function valimexLogin(PDO $pdo, string $role): never
{
    valimexRequireFormToken('login');
    $identity = valimexPostText('email-username');
    $password = valimexPostText('password');
    $loginUrl = $role === 'admin' ? Admin_URL_ . 'Connecter' : '../Connecter';
    $flashKey = $role === 'admin' ? 'admin_login_error' : 'error';
    $fail = static function (string $text) use ($loginUrl, $flashKey): never {
        $_SESSION[$flashKey] = urlencode($text);
        header('Location: ' . $loginUrl, true, 303);
        exit;
    };
    if ($identity === '' || $password === '') {
        $fail('Veuillez remplir tous les champs.');
    }
    if (strlen($identity) > 255 || strlen($password) > 1024 || str_contains($password, "\0")) {
        $fail($role === 'admin' ? 'Vérifiez le format des identifiants saisis.' : 'Identifiant ou mot de passe invalide.');
    }

    $phone = $role === 'courier' && !str_contains($identity, '@') ? valimexMoroccanPhone($identity) : null;
    if (!valimexRateAllowed($pdo, 'login-' . $role, $phone ?? $identity, 30, 10)) {
        $fail('Trop de tentatives de connexion. Veuillez réessayer dans quelques minutes.');
    }

    $sql = match ($role) {
        'seller' => 'SELECT * FROM vendeurs WHERE email = ? OR nom_store = ? LIMIT 2',
        'courier' => $phone !== null
            ? 'SELECT * FROM livreurs WHERE telephone IN (?, ?) LIMIT 2'
            : 'SELECT * FROM livreurs WHERE email = ? LIMIT 2',
        'admin' => "SELECT * FROM users WHERE type = 'Admin' AND (email = ? OR username = ?) LIMIT 2",
    };
    $values = match (true) {
        $role !== 'courier' => [$identity, $identity],
        $phone !== null => [$phone, $identity],
        default => [$identity],
    };
    $find = $pdo->prepare($sql);
    $find->execute($values);
    $rows = $find->fetchAll(PDO::FETCH_ASSOC);
    $user = count($rows) === 1 ? $rows[0] : null;
    $hash = $user[$role === 'courier' ? 'mot_de_passe' : 'password'] ?? '$2y$12$C2QYMJXqCnUj/2dzvyQ1z.rQIkOgPMgdtC8eIztdUqAvFf8cEyiWK';
    if (!password_verify($password, $hash) || $user === null) {
        $fail($role === 'admin' ? 'L’e-mail ou le mot de passe est invalide.' : 'Identifiant ou mot de passe invalide.');
    }
    if ((int) $user['setup_pending'] === 1) {
        $fail('Ouvrez votre invitation VALIMEX pour configurer votre accès.');
    }

    if ($role === 'seller' && $user['statut_compte'] === 'non_verifie') {
        session_regenerate_id(true);
        $_SESSION = ['mail' => $user['email'], 'error' => urlencode('Votre compte n’est pas encore activé. Veuillez vérifier votre e-mail.')];
        header('Location: ../Verify_Email', true, 303);
        exit;
    }
    $allowed = match ($role) {
        'seller' => $user['statut_compte'] === 'actif',
        'courier' => $user['statut'] === 'Active',
        'admin' => (int) $user['is_active'] === 1 && $user['statu'] === 'Active',
    };
    if (!$allowed) {
        $fail('Ce compte ne peut pas se connecter. Veuillez contacter VALIMEX.');
    }

    valimexSetRole($role, $hash);
    $_SESSION['valimex_auth']['version'] = (int) $user['access_version'];
    $_SESSION['user_id'] = (int) $user['id'];
    $fields = match ($role) {
        'seller' => [
            'code_vendeur' => 'code_vendeur', 'nom_store' => 'nom_store', 'nom_complet' => 'nom_complet',
            'email' => 'email', 'telephone' => 'telephone', 'ville' => 'ville_ramassage', 'image_profil' => 'image_profil',
        ],
        'courier' => [
            'name' => 'nom_complet', 'type' => 'type', 'profile_image' => 'photo_profil', 'email' => 'email',
            'phone' => 'telephone', 'adresse' => 'adresse', 'zone' => 'zone', 'hub' => 'hub',
        ],
        'admin' => [
            'username' => 'username', 'name' => 'name', 'type' => 'type', 'profile_image' => 'profile_image',
            'email' => 'email', 'phone' => 'phone', 'ville' => 'ville', 'adresse' => 'adresse',
        ],
    };
    foreach ($fields as $key => $column) {
        $_SESSION[$key] = $user[$column] ?? '';
    }
    if ($role === 'seller') {
        $pdo->prepare('UPDATE vendeurs SET derniere_connexion = NOW() WHERE id = ?')->execute([$user['id']]);
    } elseif ($role === 'courier') {
        $pdo->prepare('UPDATE livreurs SET derniere_connexion = NOW() WHERE id = ?')->execute([$user['id']]);
    }

    header('Location: ' . ($role === 'admin' ? Admin_URL_ . 'dashboard' : '../dashboard'), true, 303);
    exit;
}

function valimexMoroccanPhone(string $phone): ?string
{
    $phone = preg_replace('/[^0-9]/', '', $phone);
    $phone = preg_replace('/^(?:00212|212)/', '0', $phone);
    if (strlen($phone) === 9) {
        $phone = '0' . $phone;
    }
    return preg_match('/^0[5-7][0-9]{8}$/D', $phone) ? $phone : null;
}

function valimexRegistrationCity(PDO $pdo, string $city): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM villes WHERE name = ? AND statu = 'Active' LIMIT 1");
    $stmt->execute([$city]);
    return (bool) $stmt->fetchColumn();
}

function valimexLockCourierIdentity(PDO $pdo): void
{
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $stmt->execute(['valimex-courier-' . substr(VALIMEX_AUTH_SCOPE, 0, 30)]);
    if ((int) $stmt->fetchColumn() !== 1) {
        throw new RuntimeException('Courier accounts are being updated.');
    }
}

function valimexCourierIdentityAvailable(PDO $pdo, string $email, string $phone, string $cin, int $except = 0): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM livreurs WHERE id <> ? AND
        (email = ? OR telephone = ? OR (? <> '' AND cin = ?)) LIMIT 1");
    $stmt->execute([$except, $email, $phone, $cin, $cin]);
    return !$stmt->fetchColumn();
}

