<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';
require_once __DIR__ . '/../../includes/Stock_Catalog.php';

$name = is_string($_GET['name'] ?? null) ? $_GET['name'] : '';
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true) || !preg_match(SELLER_STOCK_PHOTO_PATTERN, $name)) {
    http_response_code(404);
    exit;
}
$stmt = $pdo->prepare('SELECT 1 FROM stock_products WHERE vendeur_id = ? AND photo = ?
    UNION ALL SELECT 1 FROM stock WHERE vendeur_id = ? AND photo = ? LIMIT 1');
$stmt->execute([(int) $user_id, $name, (int) $user_id, $name]);
$file = __DIR__ . '/../../../CdnStorage/stock/' . $name;
if (!$stmt->fetchColumn() || !is_file($file)) {
    http_response_code(404);
    exit;
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-store');
header('Cross-Origin-Resource-Policy: same-origin');
session_write_close();
if ($_SERVER['REQUEST_METHOD'] === 'GET') readfile($file);
