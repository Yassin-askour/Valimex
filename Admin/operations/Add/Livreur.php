<?php
require __DIR__ . '/../../Config/config.php';
$adminUsesPageFlash = true;
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../../Config/Upload_Security.php';
require_once __DIR__ . '/../../../Config/Public_Auth.php';

header('Content-Type: text/html; charset=UTF-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Cette action nécessite l’envoi du formulaire.');
}
valimexRequireFormToken('admin-add-courier');

$values = [];
foreach (['nom_complet', 'telephone', 'email', 'adresse', 'cin', 'ice', 'nom_banque', 'rib', 'zone_id', 'hub_id'] as $field) {
    $values[$field] = valimexPostText($field);
}
$password = valimexPostText('mot_de_passe');
$phone = valimexMoroccanPhone($values['telephone']);
$cin = strtoupper($values['cin']);
$zoneId = valimexLocationId($values['zone_id']);
$hubId = valimexLocationId($values['hub_id']);

$errors = [];
foreach ([
    'nom_complet' => ['Nom complet', 255, true],
    'cin' => ['CIN', 20, true],
    'ice' => ['ICE', 50, false],
    'nom_banque' => ['Banque', 100, false],
    'rib' => ['RIB', 24, false],
] as $field => [$label, $limit, $required]) {
    if ($required && $values[$field] === '') {
        $errors[$field] = 'Ce champ est obligatoire.';
    } elseif (!mb_check_encoding($values[$field], 'UTF-8') || mb_strlen($values[$field], 'UTF-8') > $limit) {
        $errors[$field] = "$label doit contenir au maximum $limit caractères valides.";
    }
}
if ($phone === null) {
    $errors['telephone'] = 'Saisissez un numéro de téléphone marocain valide.';
}
if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Saisissez une adresse e-mail valide.';
}
if (!valimexNewPasswordValid($password)) {
    $errors['mot_de_passe'] = 'Le mot de passe doit avoir une longueur de 8 à 72 octets.';
}
if ($values['adresse'] === '' || !mb_check_encoding($values['adresse'], 'UTF-8') || strlen($values['adresse']) > 65535) {
    $errors['adresse'] = 'Saisissez une adresse valide.';
}
if ($zoneId === 0) {
    $errors['zone_id'] = 'Choisissez une zone d’affectation.';
}
if ($hubId === 0) {
    $errors['hub_id'] = 'Choisissez un hub actif dans cette zone.';
}

$uploads = [];
$files = [
    'photo_profil' => ['avatars', 'avatar', ['jpg', 'jpeg', 'png', 'gif']],
    'fichier_cin' => ['CIN', 'cin', ['jpg', 'jpeg', 'png', 'pdf']],
    'fichier_contrat' => ['contrat', 'contrat', ['jpg', 'jpeg', 'png', 'pdf']],
    'fichier_auto_entrepreneur' => ['Auto Entrepreneur', 'auto_entrepreneur', ['pdf']],
];
foreach ($files as $field => [$folder, $prefix, $formats]) {
    $file = $_FILES[$field] ?? null;
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    $extension = valimexUploadExtension($file, $formats);
    if ($extension === null) {
        $errors[$field] = 'Vérifiez le format du fichier et sa taille (10 Mo maximum).';
        continue;
    }
    $uploads[$field] = [$file['tmp_name'], Cdn_Path_ . 'doc/' . $folder, $prefix, $extension];
}

$notice = null;
$saved = false;
if (!$errors) {
    $documents = array_fill_keys(array_keys($files), null);
    $moved = [];
    try {
        valimexLockCourierIdentity($pdo);
        $duplicate = $pdo->prepare('SELECT
            EXISTS(SELECT 1 FROM livreurs WHERE email = ?) AS email,
            EXISTS(SELECT 1 FROM livreurs WHERE telephone = ?) AS telephone,
            EXISTS(SELECT 1 FROM livreurs WHERE cin = ?) AS cin');
        $duplicate->execute([$values['email'], $phone, $cin]);
        $conflicts = $duplicate->fetch(PDO::FETCH_ASSOC);
        foreach ([
            'email' => 'Cette adresse e-mail est déjà utilisée par un livreur.',
            'telephone' => 'Ce numéro de téléphone est déjà utilisé par un livreur.',
            'cin' => 'Ce CIN est déjà utilisé par un livreur.',
        ] as $field => $text) {
            if ($conflicts[$field]) {
                $errors[$field] = $text;
            }
        }

        if (!$errors) {
            $pdo->beginTransaction();
            valimexRequireActiveHub($pdo, $hubId, $zoneId);
            foreach ($uploads as $field => [$temporary, $directory, $prefix, $extension]) {
                $filename = $prefix . '_' . bin2hex(random_bytes(16)) . '.' . $extension;
                $path = $directory . '/' . $filename;
                if ((!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory))
                    || !@move_uploaded_file($temporary, $path)) {
                    $errors[$field] = 'Le fichier n’a pas pu être enregistré. Ajoutez-le de nouveau et réessayez.';
                    throw new RuntimeException('Courier file storage failed.');
                }
                $moved[] = $path;
                $documents[$field] = $filename;
            }
            $insert = $pdo->prepare("INSERT INTO livreurs
                (nom_complet, telephone, email, mot_de_passe, zone_id, hub_id, adresse, cin, ice, nom_banque, rib,
                 photo_profil, fichier_cin, fichier_contrat, fichier_auto_entrepreneur, type, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Livreur', 'Active')");
            $insert->execute([
                $values['nom_complet'], $phone, $values['email'], password_hash($password, PASSWORD_DEFAULT),
                $zoneId, $hubId, $values['adresse'], $cin, $values['ice'], $values['nom_banque'], $values['rib'],
                $documents['photo_profil'], $documents['fichier_cin'], $documents['fichier_contrat'],
                $documents['fichier_auto_entrepreneur'],
            ]);
            $updateZone = $pdo->prepare('UPDATE zones SET livreurs = (SELECT COUNT(*) FROM livreurs WHERE zone_id = ?) WHERE id = ?');
            $updateZone->execute([$zoneId, $zoneId]);
            $pdo->commit();
            $saved = true;
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($moved as $path) {
            if (!@unlink($path)) {
                error_log('VALIMEX courier creation: could not remove a staged document.');
            }
        }
        if ($error instanceof DomainException) {
            $errors['hub_id'] = $error->getMessage();
        } elseif ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée par un livreur.';
        } else {
            error_log('VALIMEX courier creation: ' . get_class($error) . ' at line ' . $error->getLine() . ' (' . $error->getCode() . ')');
            if (!$errors) {
                $notice = 'Le compte n’a pas pu être enregistré. Réessayez dans quelques instants.';
            }
        }
    }
}

$_SESSION['admin_courier_creation'] = $saved ? ['saved' => true] : [
    'errors' => $errors,
    'notice' => $notice,
    'values' => $values,
    'reselect_files' => (bool) $uploads,
];
header('Location: ' . Admin_URL_ . 'Ajouter_Livreur', true, 303);
exit;
