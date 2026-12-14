<?php

function valimexAccountSettings(string $role): array
{
    return match ($role) {
        'seller' => [
            'table' => 'vendeurs', 'active' => "statut_compte = 'actif'",
            'password' => 'password', 'base' => Vendeur_URL_, 'label' => 'Vendeur',
            'columns' => ['name' => 'nom_complet', 'phone' => 'telephone', 'avatar' => 'image_profil',
                'shop' => 'nom_store', 'city' => 'ville_ramassage', 'address' => 'adresse_complete', 'document' => 'cin_image'],
            'avatar_limit' => 2000 * 1024, 'avatar_hint' => '2 Mo',
        ],
        'courier' => [
            'table' => 'livreurs', 'active' => "statut = 'Active'",
            'password' => 'mot_de_passe', 'base' => Livreur_URL_, 'label' => 'Livreur',
            'columns' => ['name' => 'nom_complet', 'phone' => 'telephone', 'avatar' => 'photo_profil',
                'address' => 'adresse', 'document' => 'fichier_cin', 'courier_type' => 'type'],
            'avatar_limit' => 5 * 1024 * 1024, 'avatar_hint' => '5 Mo',
        ],
        'admin' => [
            'table' => 'users', 'active' => "type = 'Admin' AND is_active = 1 AND statu = 'Active'",
            'password' => 'password', 'base' => Admin_URL_, 'label' => 'Administration',
            'columns' => ['name' => 'name', 'phone' => 'phone', 'avatar' => 'profile_image',
                'address' => 'adresse', 'login' => 'username'],
            'avatar_limit' => 800 * 1024, 'avatar_hint' => '800 Ko',
        ],
    };
}

function valimexAccountRecord(PDO $pdo, array $settings, int $id, bool $lock = false): ?array
{
    $fields = ['email'];
    foreach ($settings['columns'] as $alias => $column) {
        $fields[] = "`$column` AS `$alias`";
    }
    if ($lock) {
        $fields[] = $settings['password'] . ' AS password_hash';
    }
    $query = $pdo->prepare('SELECT ' . implode(', ', $fields)
        . " FROM {$settings['table']} WHERE id = ? AND {$settings['active']}"
        . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function valimexAccountAvatarUrl(?string $name): ?string
{
    if (!$name || $name === 'default_avatar.png'
        || !preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_. -]*\.(jpg|jpeg|png|gif|webp)$/iD', $name)
        || !is_file(Cdn_Path_ . 'doc/avatars/' . $name)) {
        return null;
    }
    return Cdn_URL_ . 'doc/avatars/' . rawurlencode($name);
}

function valimexAccountSession(string $role, array $record): void
{
    $fields = match ($role) {
        'seller' => ['nom_complet' => 'name', 'nom_store' => 'shop', 'telephone' => 'phone',
            'ville' => 'city', 'image_profil' => 'avatar'],
        'courier', 'admin' => ['name' => 'name', 'phone' => 'phone', 'adresse' => 'address', 'profile_image' => 'avatar'],
    };
    foreach ($fields + ['email' => 'email'] as $key => $field) {
        $_SESSION[$key] = $record[$field] ?? '';
    }
}

function valimexAccountNeedsPassword(string $role, array $record, array $values): bool
{
    return $record['email'] !== $values['email']
        || ($role === 'courier' && $record['phone'] !== $values['phone'])
        || ($role === 'seller' && $record['shop'] !== $values['shop']);
}

function valimexAccountProfileErrors(PDO $pdo, string $role, array $record, array &$values): array
{
    $errors = [];
    if (($values['name'] === '' || $values['name'] !== $record['name']) &&
        !preg_match("/^[\p{L}\p{M}][\p{L}\p{M} .’'\-]{1,254}$/uD", $values['name'])) {
        $errors['name'] = 'Saisissez un nom complet valide.';
    }
    if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Saisissez une adresse e-mail valide.';
    }
    if ($values['phone'] === '' || $values['phone'] !== $record['phone']) {
        $phone = $values['phone'];
        $validCharacters = preg_match('/^\+?[0-9 ().\-]+$/D', $phone);
        $normalized = $role === 'admin' ? $phone : valimexMoroccanPhone($phone);
        $digits = strlen(preg_replace('/\D/', '', $phone));
        if (!$validCharacters || $normalized === null || strlen($phone) > 30
            || ($role === 'admin' && ($digits < 7 || $digits > 15))) {
            $errors['phone'] = $role === 'admin' ? 'Saisissez un numéro de téléphone valide.'
                : 'Saisissez un numéro marocain valide, par exemple 06 00 00 00 00.';
        } else {
            $values['phone'] = $normalized;
        }
    }
    if (mb_strlen($values['address']) > ($role === 'admin' ? 255 : 500)) {
        $errors['address'] = 'L’adresse saisie est trop longue.';
    }
    if ($role === 'seller') {
        if ($values['shop'] !== $record['shop']) {
            $values['shop'] = str_replace(' ', '_', $values['shop']);
            if (!preg_match('/^[\p{L}\p{M}\p{N}_.-]{2,100}$/uD', $values['shop'])) {
                $errors['shop'] = 'Utilisez des lettres, chiffres, points, tirets ou underscores.';
            }
        }
        if ($values['city'] !== (string) $record['city'] && !valimexRegistrationCity($pdo, $values['city'])) {
            $errors['city'] = 'Sélectionnez une ville de ramassage disponible.';
        }
    }
    return $errors;
}

function valimexAccountIdentityErrors(PDO $pdo, string $role, string $table, int $id, array $record, array $values): array
{
    $errors = [];
    $loginColumn = match ($role) {
        'admin' => 'username',
        'seller' => 'nom_store',
        default => null,
    };
    if ($record['email'] !== $values['email']) {
        $query = $pdo->prepare("SELECT 1 FROM $table WHERE id <> ? AND (email = ?"
            . ($loginColumn ? " OR $loginColumn = ?" : '') . ') LIMIT 1');
        $args = [$id, $values['email']];
        if ($loginColumn) {
            $args[] = $values['email'];
        }
        $query->execute($args);
        if ($query->fetchColumn()) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }
    if ($role === 'courier' && $record['phone'] !== $values['phone']) {
        $phone = $values['phone'];
        $national = substr($phone, 1);
        $query = $pdo->prepare("SELECT 1 FROM livreurs WHERE id <> ?
            AND (telephone = ? OR REGEXP_REPLACE(telephone, '[^0-9]', '') IN (?, ?, ?, ?)) LIMIT 1");
        $query->execute([$id, $phone, $phone, $national, '212' . $national, '00212' . $national]);
        if ($query->fetchColumn()) {
            $errors['phone'] = 'Ce numéro de téléphone est déjà utilisé.';
        }
    }
    if ($role === 'seller' && $record['shop'] !== $values['shop']) {
        $query = $pdo->prepare('SELECT 1 FROM vendeurs WHERE id <> ? AND (nom_store = ? OR email = ?) LIMIT 1');
        $query->execute([$id, $values['shop'], $values['shop']]);
        if ($query->fetchColumn()) {
            $errors['shop'] = 'Ce nom de boutique est déjà utilisé.';
        }
    }
    return $errors;
}

function valimexAccountUpload(array $settings, array $record, array &$errors): array
{
    $uploads = [];
    foreach (['avatar', 'document'] as $field) {
        $file = $_FILES[$field] ?? null;
        if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $avatar = $field === 'avatar';
        if (!$avatar && (!array_key_exists('document', $record) || !empty($record['document']))) {
            $errors[$field] = 'Une pièce d’identité est déjà enregistrée ou ce formulaire ne permet pas cet envoi.';
            continue;
        }
        $limit = $avatar ? $settings['avatar_limit'] : 2 * 1024 * 1024;
        $formats = $avatar ? ['jpg', 'jpeg', 'png', 'gif'] : ['jpg', 'jpeg', 'png', 'pdf'];
        $extension = valimexUploadExtension($file, $formats, $limit);
        if ($extension === null || ($extension !== 'pdf' && @getimagesize($file['tmp_name']) === false)) {
            $errors[$field] = $avatar ? 'Choisissez une image JPG, PNG ou GIF de ' . $settings['avatar_hint'] . ' maximum.'
                : 'Choisissez un fichier JPG, PNG ou PDF de 2 Mo maximum.';
            continue;
        }
        $uploads[$field] = [
            'file' => $file['tmp_name'],
            'name' => bin2hex(random_bytes(16)) . '.' . $extension,
            'folder' => $avatar ? 'avatars' : 'CIN',
        ];
    }
    return $uploads;
}

function valimexSaveAccountProfile(PDO $pdo, string $role, array $settings, int $id,
    array $record, array &$values, string $password): array
{
    $errors = valimexAccountProfileErrors($pdo, $role, $record, $values);
    $uploads = valimexAccountUpload($settings, $record, $errors);
    if ($errors) {
        return $errors;
    }
    $reauthenticate = valimexAccountNeedsPassword($role, $record, $values);
    if ($reauthenticate && ($password === '' || strlen($password) > 1024 || str_contains($password, "\0"))) {
        return ['profile_password' => 'Saisissez votre mot de passe actuel pour confirmer cette modification.'];
    }
    if ($reauthenticate && !valimexRateAllowed($pdo, 'password-change-' . $role, (string) $id, 20, 6)) {
        return ['profile_password' => 'Trop de tentatives. Réessayez dans quelques minutes.'];
    }
    if ($role === 'courier' && $reauthenticate) {
        valimexLockCourierIdentity($pdo);
    }
    $paths = [];
    $pdo->beginTransaction();
    try {
        $current = valimexAccountRecord($pdo, $settings, $id, true);
        $stamp = $_SESSION['valimex_auth']['stamp'] ?? '';
        if (!$current || !hash_equals($stamp, hash('sha256', $current['password_hash']))) {
            throw new DomainException('Votre session a changé. Reconnectez-vous pour modifier votre compte.');
        }
        if (valimexAccountNeedsPassword($role, $current, $values)
            && (!$reauthenticate || !password_verify($password, $current['password_hash']))) {
            $pdo->rollBack();
            return ['profile_password' => 'Le mot de passe actuel est incorrect.'];
        }
        $table = $settings['table'];
        $errors = valimexAccountIdentityErrors($pdo, $role, $table, $id, $current, $values);
        if ($errors || (isset($uploads['document']) && !empty($current['document']))) {
            $pdo->rollBack();
            return $errors ?: ['document' => 'Une pièce d’identité est déjà enregistrée.'];
        }

        $changes = array_filter($values, static fn (string $value, string $field): bool =>
            $value !== (string) $current[$field], ARRAY_FILTER_USE_BOTH);
        foreach ($uploads as $field => $upload) {
            $path = Cdn_Path_ . 'doc/' . $upload['folder'] . '/' . $upload['name'];
            if (!move_uploaded_file($upload['file'], $path)) {
                throw new DomainException('Le fichier n’a pas pu être enregistré. Réessayez.');
            }
            $paths[] = $path;
            $changes[$field] = $upload['name'];
        }
        $assignments = [];
        foreach ($changes as $field => $value) {
            $column = $field === 'email' ? 'email' : $settings['columns'][$field];
            $assignments[] = "`$column` = ?";
        }
        if ($role === 'seller' && isset($uploads['document'])) {
            $assignments[] = "statut_cin = 'non_verifie'";
        }
        if ($current['email'] !== $values['email']) {
            $assignments[] = 'reset_code = NULL';
            if ($role !== 'seller') {
                $assignments[] = 'reset_requested_at = NULL';
            }
            if ($role !== 'admin') {
                $pdo->prepare('DELETE FROM auth_password_resets WHERE account_role = ? AND account_id = ?')
                    ->execute([$role, $id]);
            }
        }
        if ($assignments) {
            $pdo->prepare("UPDATE $table SET " . implode(', ', $assignments) . ' WHERE id = ?')
                ->execute([...array_values($changes), $id]);
        }
        $pdo->commit();
        valimexAccountSession($role, $changes + $current);
        return [];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($paths as $path) {
            unlink($path);
        }
        if ($error instanceof PDOException && $error->getCode() === '23000') {
            return ['email' => 'Cette adresse e-mail ou ce nom de boutique est déjà utilisé.'];
        }
        throw $error;
    }
}

function valimexAccountPasswordErrors(PDO $pdo, string $role, int $id, string $current, string $new, string $confirm): array
{
    $errors = [];
    if ($current === '' || strlen($current) > 1024 || str_contains($current, "\0")) {
        $errors['current_password'] = 'Saisissez votre mot de passe actuel.';
    }
    if (!valimexNewPasswordValid($new)) {
        $errors['new_password'] = 'Utilisez au moins 8 caractères et au plus 72 octets.';
    } elseif ($role !== 'seller' && (!preg_match('/[a-z]/', $new) || !preg_match('/[\d\s\W]/', $new))) {
        $errors['new_password'] = 'Ajoutez une lettre minuscule et un chiffre ou un caractère spécial.';
    }
    if ($confirm === '' || $new !== $confirm) {
        $errors['confirm_password'] = 'Les deux nouveaux mots de passe doivent correspondre.';
    }
    if ($errors) {
        return $errors;
    }
    if (!valimexRateAllowed($pdo, 'password-change-' . $role, (string) $id, 20, 6)) {
        return ['current_password' => 'Trop de tentatives. Réessayez dans quelques minutes.'];
    }
    return valimexChangePassword($pdo, $role, $id, $current, $new) ? []
        : ['current_password' => 'Le mot de passe actuel est incorrect.'];
}
