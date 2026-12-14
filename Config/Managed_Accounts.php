<?php
require_once __DIR__ . '/Public_Auth.php';
require_once __DIR__ . '/Public_Account_Recovery.php';
require_once __DIR__ . '/Locations.php';

function valimexUserManagement(): bool
{
    return ($_SESSION['valimex_auth']['role'] ?? '') === 'admin' && !valimexManagedAccess('admin');
}

function valimexManagedTypes(): array
{
    return ['seller' => 'Vendeur', 'courier' => 'Livreur', 'admin' => 'Administrateur', 'legacy' => 'Ancien type'];
}

function valimexManagedStatus(array $row): array
{
    if ((int) $row['enabled'] === 1) {
        return (int) $row['setup_pending'] === 1 ? ['Invitation en attente', 'warning'] : ['Actif', 'success'];
    }
    return match ($row['state']) {
        'non_verifie', 'Non Vérifié' => ['À vérifier', 'warning'],
        'bloque' => ['Bloqué', 'danger'],
        'suspendu', 'Suspendu' => ['Suspendu', 'secondary'],
        default => ['Inactif', 'secondary'],
    };
}

function valimexAccountDirectory(PDO $pdo, string $query, string $role, string $status, int $page): array
{
    $sources = [
        "SELECT id, 'seller' AS role, nom_complet AS name, email, telephone AS phone, COALESCE(type_vendeur, '') AS kind,
            COALESCE(statut_compte, '') AS state, (statut_compte = 'actif') AS enabled, created_at AS created,
            managed_access, setup_pending FROM vendeurs",
        "SELECT id, 'courier' AS role, nom_complet AS name, email, telephone AS phone, type AS kind,
            COALESCE(statut, '') AS state, (statut = 'Active') AS enabled, created_at AS created,
            managed_access, setup_pending FROM livreurs",
        "SELECT id, IF(type = 'Admin', 'admin', 'legacy') AS role, name, email, phone, type AS kind,
            statu AS state, (is_active = 1 AND statu = 'Active' AND type = 'Admin') AS enabled, creation_date AS created,
            managed_access, setup_pending FROM users",
    ];
    $from = ' FROM (' . implode(' UNION ALL ', $sources) . ') accounts WHERE 1 = 1';
    $parameters = [];
    if (isset(valimexManagedTypes()[$role])) {
        $from .= ' AND role = ?';
        $parameters[] = $role;
    }
    if (isset(['active' => true, 'inactive' => true, 'pending' => true][$status])) {
        $from .= match ($status) {
            'active' => ' AND enabled = 1 AND setup_pending = 0',
            'inactive' => ' AND COALESCE(enabled, 0) = 0',
            'pending' => ' AND enabled = 1 AND setup_pending = 1',
        };
    }
    if ($query !== '') {
        $match = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $from .= " AND (name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')";
        array_push($parameters, $match, $match, $match);
    }
    $count = $pdo->prepare('SELECT COUNT(*)' . $from);
    $count->execute($parameters);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / 15));
    $page = min($pages, max(1, $page));
    $offset = ($page - 1) * 15;
    $data = $pdo->prepare('SELECT *' . $from . " ORDER BY created DESC, role, id DESC LIMIT 15 OFFSET $offset");
    $data->execute($parameters);
    return [$data->fetchAll(PDO::FETCH_ASSOC), $total, $page, $pages];
}

function valimexManagedRecord(PDO $pdo, string $role, int $id, bool $lock = false): ?array
{
    $sql = match ($role) {
        'seller' => "SELECT id, nom_complet AS name, email, telephone AS phone, nom_store AS login, type_vendeur AS kind,
            ville_ramassage AS city, adresse_complete AS address, COALESCE(statut_compte, '') AS state, (statut_compte = 'actif') AS enabled,
            created_at AS created, managed_access, setup_pending FROM vendeurs WHERE id = ?",
        'courier' => "SELECT id, nom_complet AS name, email, telephone AS phone, type AS kind, cin, hub_id, zone_id,
            adresse AS address, COALESCE(statut, '') AS state, (statut = 'Active') AS enabled,
            created_at AS created, managed_access, setup_pending FROM livreurs WHERE id = ?",
        'admin', 'legacy' => "SELECT id, name, email, phone, username AS login, type AS kind, adresse AS address, statu AS state,
            (is_active = 1 AND statu = 'Active' AND type = 'Admin') AS enabled, creation_date AS created,
            managed_access, setup_pending FROM users WHERE id = ? AND type " . ($role === 'admin' ? '=' : '<>') . " 'Admin'",
    };
    $query = $pdo->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function valimexManagedEditable(string $role, ?array $row): bool
{
    return $role !== 'legacy' && ($role !== 'admin' || $row === null
        || ((int) $row['managed_access'] === 1 && (int) $row['id'] !== (int) $_SESSION['user_id']));
}

function valimexAccountEvent(PDO $pdo, string $role, int $id, int $actor, string $action, array $changes = []): void
{
    [, $owner] = valimexAccessTable($role);
    $audit = $pdo->prepare("INSERT INTO account_admin_events (actor_id, $owner, action, changes) VALUES (?, ?, ?, ?)");
    $audit->execute([$actor, $id, $action, json_encode($changes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
}

function valimexAccountEvents(PDO $pdo, string $role, int $id): array
{
    [, $owner] = valimexAccessTable($role);
    $stmt = $pdo->prepare("SELECT e.action, e.changes, e.created_at, u.name AS actor
        FROM account_admin_events e JOIN users u ON u.id = e.actor_id WHERE e.$owner = ? ORDER BY e.id DESC LIMIT 15");
    $stmt->execute([$id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function valimexManagedGrantErrors(string $role, mixed $raw): array
{
    $catalog = valimexPermissionCatalog($role);
    if (!is_array($raw) || count($raw) > count($catalog)) {
        return ['permissions' => 'La sélection d’autorisations est invalide.'];
    }
    foreach ($raw as $code) {
        if (!is_string($code) || !isset($catalog[$code])) {
            return ['permissions' => 'Une autorisation ne peut pas être attribuée à ce type de compte.'];
        }
    }
    foreach (['parcels.create' => 'parcels.read', 'parcels.edit' => 'parcels.read', 'stock.create' => 'stock.read'] as $action => $requires) {
        if (in_array($action, $raw, true) && !in_array($requires, $raw, true)) {
            return ['permissions' => 'Activez aussi l’autorisation de consultation du module sélectionné.'];
        }
    }
    return [];
}

function valimexManagedValidate(PDO $pdo, string $role, array $values, ?array $record): array
{
    $errors = [];
    if (($record['name'] ?? null) !== $values['name']
        && !preg_match("/^[\p{L}\p{M}][\p{L}\p{M} .’'\-]{1,149}$/uD", $values['name'])) {
        $errors['name'] = 'Renseignez un nom complet valide.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
        $errors['email'] = 'Renseignez une adresse e-mail valide.';
    }
    $phone = $values['phone'];
    if (($record['phone'] ?? null) !== $phone && (!preg_match('/^\+?[0-9 ().\-]+$/D', $phone)
        || strlen($phone) > 30 || ($role === 'admin'
            ? !preg_match('/^[0-9]{7,15}$/D', preg_replace('/\D/', '', $phone))
            : valimexMoroccanPhone($phone) === null))) {
        $errors['phone'] = 'Renseignez un numéro de téléphone valide.';
    }
    if ($values['address'] !== (string) ($record['address'] ?? '') && mb_strlen($values['address']) > 255) {
        $errors['address'] = 'Limitez l’adresse à 255 caractères.';
    }
    if ($role !== 'courier' && $values['login'] !== ($record['login'] ?? null)
        && !preg_match('/^[\p{L}\p{M}\p{N}_.-]{2,100}$/uD', $values['login'])) {
        $errors['login'] = 'Utilisez des lettres, des chiffres, des points, des tirets ou des underscores.';
    }
    if ($role === 'seller') {
        if (!in_array($values['kind'], ['e-commerce', 'societe', 'auto-entrepreneur'], true)) {
            $errors['kind'] = 'Sélectionnez un type de vendeur.';
        }
        if (($record['city'] ?? null) !== $values['city'] && !valimexRegistrationCity($pdo, $values['city'])) {
            $errors['city'] = 'Sélectionnez une ville de ramassage active.';
        }
    }
    if ($role === 'courier') {
        if (!in_array($values['kind'], ['Livreur', 'Ramasser', 'Sous Livreur'], true)) {
            $errors['kind'] = 'Sélectionnez un type de livreur.';
        }
        if (($record['cin'] ?? null) !== $values['cin'] && !preg_match('/^[A-Z0-9]{5,8}$/D', $values['cin'])) {
            $errors['cin'] = 'Renseignez un CIN de 5 à 8 lettres ou chiffres.';
        }
        $assignment = (int) ($record['hub_id'] ?? 0);
        if (!$record || valimexLocationId($values['hub_id']) !== $assignment) {
            try {
                valimexRequireActiveHub($pdo, valimexLocationId($values['hub_id']));
            } catch (DomainException) {
                $errors['hub_id'] = 'Sélectionnez un hub actif.';
            }
        }
    }
    return $errors;
}

function valimexManagedDuplicates(PDO $pdo, string $role, int $id, array $values, ?array $record): array
{
    [$table] = valimexAccessTable($role);
    $errors = [];
    $loginColumn = match ($role) {'admin' => 'username', 'seller' => 'nom_store', 'courier' => null};
    if (!$record || $record['email'] !== $values['email']) {
        $find = $pdo->prepare("SELECT 1 FROM $table WHERE id <> ? AND (email = ?"
            . ($loginColumn ? " OR $loginColumn = ?" : '') . ') LIMIT 1');
        $args = [$id, $values['email']];
        if ($loginColumn) {
            $args[] = $values['email'];
        }
        $find->execute($args);
        if ($find->fetchColumn()) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }
    if ($loginColumn && (!$record || $record['login'] !== $values['login'])) {
        $find = $pdo->prepare("SELECT 1 FROM $table WHERE id <> ? AND ($loginColumn = ? OR email = ?) LIMIT 1");
        $find->execute([$id, $values['login'], $values['login']]);
        if ($find->fetchColumn()) {
            $errors['login'] = 'Cet identifiant est déjà utilisé.';
        }
    }
    if ($role === 'courier') {
        if (!$record || $record['phone'] !== $values['phone']) {
            $national = substr($values['phone'], 1);
            $find = $pdo->prepare("SELECT 1 FROM livreurs WHERE id <> ? AND
                (telephone = ? OR REGEXP_REPLACE(telephone, '[^0-9]', '') IN (?, ?, ?, ?)) LIMIT 1");
            $find->execute([$id, $values['phone'], $values['phone'], $national, '212' . $national, '00212' . $national]);
            if ($find->fetchColumn()) {
                $errors['phone'] = 'Ce numéro de téléphone est déjà utilisé.';
            }
        }
        if (!$record || $record['cin'] !== $values['cin']) {
            $find = $pdo->prepare('SELECT 1 FROM livreurs WHERE id <> ? AND cin = ? LIMIT 1');
            $find->execute([$id, $values['cin']]);
            if ($find->fetchColumn()) {
                $errors['cin'] = 'Ce numéro CIN est déjà utilisé.';
            }
        }
    }
    return $errors;
}

function valimexRefreshCourierZone(PDO $pdo, int $zoneId): void
{
    if ($zoneId > 0) {
        $pdo->prepare('UPDATE zones SET livreurs = (SELECT COUNT(*) FROM livreurs WHERE zone_id = ?) WHERE id = ?')
            ->execute([$zoneId, $zoneId]);
    }
}

function valimexSaveManagedAccount(PDO $pdo, string $role, int $id, array $values, bool $limit, array $grants, int $actor): array
{
    [$table, $owner] = valimexAccessTable($role);
    if ($role === 'courier') {
        valimexLockCourierIdentity($pdo);
    } else {
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 5)');
        $lock->execute(['valimex-directory-' . $role . '-' . substr(VALIMEX_AUTH_SCOPE, 0, 24)]);
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Account directory is busy.');
        }
    }
    $pdo->beginTransaction();
    try {
        $record = $id ? valimexManagedRecord($pdo, $role, $id, true) : null;
        if (($id && !$record) || !valimexManagedEditable($role, $record)) {
            throw new DomainException('Ce compte ne peut pas être modifié ici.');
        }
        $errors = valimexManagedValidate($pdo, $role, $values, $record);
        if (!$errors && $role !== 'admin' && ($record['phone'] ?? null) !== $values['phone']) {
            $values['phone'] = valimexMoroccanPhone($values['phone']);
        }
        $errors = $errors ?: valimexManagedDuplicates($pdo, $role, $id, $values, $record);
        if ($errors) {
            $pdo->rollBack();
            return [$id, $errors];
        }

        $managed = !$record || $limit || (int) $record['managed_access'] === 1;
        $contact = [$values['name'], $values['email'], $values['phone'], $values['address']];
        $zoneId = (int) ($record['zone_id'] ?? 0);
        $hubId = valimexLocationId($values['hub_id']);
        $newHub = $role === 'courier' && (!$record || $hubId !== (int) $record['hub_id']);
        $hub = $newHub ? valimexRequireActiveHub($pdo, $hubId) : null;
        if (!$record) {
            $password = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $insert = match ($role) {
                'seller' => ['INSERT INTO vendeurs (nom_complet,email,telephone,adresse_complete,nom_store,type_vendeur,ville_ramassage,
                    code_vendeur,password,statut_compte,managed_access,setup_pending) VALUES (?,?,?,?,?,?,?,?,?,\'actif\',1,1)',
                    [...$contact, $values['login'], $values['kind'], $values['city'], 'VL' . strtoupper(bin2hex(random_bytes(4))), $password]],
                'courier' => ['INSERT INTO livreurs (nom_complet,email,telephone,adresse,cin,type,hub_id,hub,zone_id,zone,mot_de_passe,
                    statut,managed_access,setup_pending) VALUES (?,?,?,?,?,?,?,?,?,?,?,\'Active\',1,1)',
                    [...$contact, $values['cin'], $values['kind'], $hubId, $hub['nom'], $hub['zone_id'], $hub['zone'], $password]],
                'admin' => ['INSERT INTO users (name,email,phone,adresse,username,password,verification_code,type,statu,is_active,
                    managed_access,setup_pending) VALUES (?,?,?,?,?,?,\'\',\'Admin\',\'Active\',1,1,1)',
                    [...$contact, $values['login'], $password]],
            };
            $pdo->prepare($insert[0])->execute($insert[1]);
            $id = (int) $pdo->lastInsertId();
        } else {
            [$columns, $params] = match ($role) {
                'seller' => ['nom_complet=?,email=?,telephone=?,adresse_complete=?,nom_store=?,type_vendeur=?,ville_ramassage=?',
                    [...$contact, $values['login'], $values['kind'], $values['city']]],
                'courier' => ['nom_complet=?,email=?,telephone=?,adresse=?,cin=?,type=?',
                    [...$contact, $values['cin'] ?: null, $values['kind']]],
                'admin' => ['name=?,email=?,phone=?,adresse=?,username=?', [...$contact, $values['login']]],
            };
            if ($newHub) {
                $columns .= ', hub_id=?,hub=?,zone_id=?,zone=?';
                array_push($params, $hubId, $hub['nom'], $hub['zone_id'], $hub['zone']);
            }
            if ($record['email'] !== $values['email']) {
                $pdo->prepare('DELETE FROM auth_password_resets WHERE account_role = ? AND account_id = ?')->execute([$role, $id]);
                $columns .= ', reset_code=NULL';
                $columns .= $role === 'seller' ? ', verification_code=NULL' : ', reset_requested_at=NULL';
            }
            $params[] = (int) $managed;
            $params[] = $id;
            $version = $record['email'] !== $values['email'] || $newHub
                || ($role === 'courier' && $record['kind'] !== $values['kind']);
            $pdo->prepare("UPDATE $table SET $columns, managed_access=?"
                . ($version ? ', access_version=access_version+1' : '') . ' WHERE id=?')->execute($params);
        }
        if ($newHub) {
            foreach (array_unique([$zoneId, (int) $hub['zone_id']]) as $zone) {
                valimexRefreshCourierZone($pdo, $zone);
            }
        }
        $previous = $record ? valimexAccountGrants($pdo, $role, $id) : [];
        $effective = array_values(array_unique($grants));
        sort($effective);
        if ($managed && $previous !== $effective) {
            $pdo->prepare("DELETE FROM account_permission_grants WHERE $owner = ?")->execute([$id]);
            $insertGrant = $pdo->prepare("INSERT INTO account_permission_grants ($owner, permission_code, granted_by) VALUES (?, ?, ?)");
            foreach ($effective as $code) {
                $insertGrant->execute([$id, $code, $actor]);
            }
        }
        valimexAccountEvent($pdo, $role, $id, $actor, $record ? 'updated' : 'created', [
            'type_before' => $record['kind'] ?? null, 'type_after' => $role === 'admin' ? 'Admin' : $values['kind'],
            'managed_before' => (bool) ($record['managed_access'] ?? false), 'managed_after' => $managed,
            'grants_before' => $previous, 'grants_after' => $managed ? $effective : $previous,
        ]);
        $pdo->commit();
        return [$id, []];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error instanceof PDOException && $error->getCode() === '23000') {
            return [$id, ['email' => 'Ces coordonnées ou cet identifiant sont déjà utilisés.']];
        }
        throw $error;
    }
}

function valimexSetManagedStatus(PDO $pdo, string $role, int $id, bool $active, int $actor, bool $blockSeller = false): void
{
    $pdo->beginTransaction();
    try {
        $record = valimexManagedRecord($pdo, $role, $id, true);
        if (!$record || !valimexManagedEditable($role, $record)) {
            throw new DomainException('Ce compte ne peut pas changer de statut ici.');
        }
        if ($active && $role === 'courier') {
            if (!(int) $record['zone_id']) {
                throw new DomainException('Affectez une zone et un hub actifs avant l’activation.');
            }
            valimexRequireActiveHub($pdo, (int) $record['hub_id'], (int) $record['zone_id']);
        }
        $sql = match ($role) {
            'seller' => 'UPDATE vendeurs SET statut_compte = ?, verification_code = NULL, reset_code = NULL, access_version=access_version+1 WHERE id = ?',
            'courier' => 'UPDATE livreurs SET statut = ?, reset_code = NULL, reset_requested_at = NULL, access_version=access_version+1 WHERE id = ?',
            'admin' => 'UPDATE users SET statu = ?, is_active = ?, reset_code = NULL, reset_requested_at = NULL, access_version=access_version+1 WHERE id = ?',
        };
        $next = $role === 'seller' ? ($active ? 'actif' : ($blockSeller ? 'bloque' : 'suspendu'))
            : ($active ? 'Active' : ($role === 'admin' ? 'Suspendu' : 'Inactive'));
        if ($record['state'] !== $next || (bool) $record['enabled'] !== $active) {
            $pdo->prepare($sql)->execute($role === 'admin' ? [$next, (int) $active, $id] : [$next, $id]);
            if (!$active) {
                $pdo->prepare('DELETE FROM auth_password_resets WHERE account_role = ? AND account_id = ?')->execute([$role, $id]);
            }
            valimexAccountEvent($pdo, $role, $id, $actor, 'status', ['from' => $record['state'], 'to' => $next]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function valimexSendManagedInvite(PDO $pdo, string $role, int $id, int $actor): void
{
    if (!valimexRateAllowed($pdo, 'staff-invite', $role . ':' . $id, 45, 4)) {
        throw new DomainException('Trop d’envois pour ce compte. Réessayez dans quelques minutes.');
    }
    $mail = publicAccountMailer();
    $pdo->beginTransaction();
    try {
        $record = valimexManagedRecord($pdo, $role, $id, true);
        if (!$record || !valimexManagedEditable($role, $record) || !(int) $record['enabled']) {
            throw new DomainException('Activez le compte avant d’envoyer un lien d’accès.');
        }
        $code = valimexIssueResetToken($pdo, $role, $id);
        valimexAccountEvent($pdo, $role, $id, $actor, 'access_link_issued');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    $mail->addAddress($record['email']);
    $mail->Subject = 'Configurer votre accès VALIMEX';
    $portalBase = $role === 'admin' ? Admin_URL_ : Website_URL_ . valimexAccessPortal($role) . '/';
    $mail->Body = "Utilisez ce lien pour choisir votre mot de passe VALIMEX. Le lien est valable 30 minutes.\r\n\r\n"
        . $portalBase . 'Reset_Password#code=' . $code;
    $mail->send();
}
