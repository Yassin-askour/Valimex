<?php
require_once __DIR__ . '/Config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: private, no-store');
header('Cross-Origin-Resource-Policy: same-origin');
header("Content-Security-Policy: sandbox; default-src 'none'");

$kind = is_string($_GET['kind'] ?? null) ? strtolower($_GET['kind']) : '';
$name = $_GET['name'] ?? null;
$directories = ['cin' => 'doc/CIN', 'rib' => 'doc/RIB', 'contrat' => 'doc/contrat', 'auto-entrepreneur' => 'doc/Auto Entrepreneur',
    'reclamations' => 'doc/reclamations', 'historique' => 'Storage/historique', 'paiements' => '../Admin/Storage/paiements'];
if (!isset($directories[$kind]) || !is_string($name) || strlen($name) > 255
    || !preg_match('/^[\p{L}\p{M}\p{N}_. -]+\.[a-zA-Z0-9]{2,5}$/uD', $name) || str_contains($name, '..')) {
    http_response_code(404);
    exit;
}

if ($kind === 'auto-entrepreneur' && empty($adminCourierDocument)) {
    // Le sous-domaine d’administration est le seul à recevoir son cookie de session.
    header('Location: ' . Admin_URL_ . 'operations/Get/Courier_Entrepreneur_Document.php?name=' . rawurlencode($name), true, 303);
    exit;
}

$actingAsSeller = !empty($GLOBALS['valimex_vendor_view']);
$admin = !$actingAsSeller && valimexHasRole('admin');
$seller = $actingAsSeller || (!$admin && valimexHasRole('seller'));
$courier = !$admin && !$seller && valimexHasRole('courier');
if (!$admin && !$seller && !$courier) {
    http_response_code(403);
    exit;
}
$id = (int) $_SESSION['user_id'];
$allowed = $admin;
if ($seller || $courier) {
    $check = match ($kind) {
        'cin' => $seller ? 'SELECT 1 FROM vendeurs WHERE id = ? AND BINARY cin_image = BINARY ?'
            : 'SELECT 1 FROM livreurs WHERE id = ? AND BINARY fichier_cin = BINARY ?',
        'rib' => $seller ? 'SELECT 1 FROM vendeurs WHERE id = ? AND BINARY attestation_rib = BINARY ?' : null,
        'contrat' => $courier ? 'SELECT 1 FROM livreurs WHERE id = ? AND BINARY fichier_contrat = BINARY ?' : null,
        'reclamations' => $seller ? 'SELECT 1 FROM tickets WHERE vendeur_id = ? AND id = ?' : null,
        'historique' => $courier ? 'SELECT 1 FROM historique WHERE livreur_id = ? AND BINARY fille = BINARY ?'
            : 'SELECT 1 FROM historique WHERE vendeur_id = ? AND BINARY fille = BINARY ?',
        default => null,
    };
    if ($check !== null) {
        $parameter = $name;
        if ($kind === 'reclamations') {
            $parameter = preg_match('/^ticket_([1-9][0-9]*)_[a-f0-9]+\./D', $name, $parts) ? $parts[1] : null;
        }
        if ($parameter !== null) {
            $stmt = $pdo->prepare($check);
            $stmt->execute([$id, $parameter]);
            $allowed = (bool) $stmt->fetchColumn();
        }
    }
}
$dir = realpath(__DIR__ . '/' . $directories[$kind]);
$file = $dir !== false ? realpath($dir . '/' . $name) : false;
if ($file === false && $kind === 'historique') {
    $dir = realpath(__DIR__ . '/../CdnStorage/historique');
    $file = $dir !== false ? realpath($dir . '/' . $name) : false;
}
if (!$allowed || $file === false || dirname($file) !== $dir || !is_file($file)) {
    http_response_code(404);
    exit;
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
$image = in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);
header('Content-Type: ' . ($image ? $mime : 'application/octet-stream'));
header('Content-Disposition: ' . ($image ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($name));
header('Content-Length: ' . filesize($file));
session_write_close();
readfile($file);

