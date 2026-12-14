<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../Config/Database.php';

$opts = getopt('', ['email:', 'username:', 'name:', 'phone:']);
$email = $opts['email'] ?? '';
$username = $opts['username'] ?? '';
$name = $opts['name'] ?? '';
$phone = $opts['phone'] ?? '';
$password = getenv('VALIMEX_ADMIN_PASSWORD');

if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !is_string($username) || trim($username) === ''
    || !is_string($name) || trim($name) === ''
    || !is_string($phone) || trim($phone) === ''
    || $password === false || strlen($password) < 12) {
    fwrite(STDERR, "Supply --email, --username, --name and --phone, plus VALIMEX_ADMIN_PASSWORD with at least 12 characters.\n");
    exit(1);
}

$settings = valimexDatabaseSettings();
if (!preg_match('/^valimex(?:_test_[a-zA-Z0-9_]{1,48})?$/D', $settings['name'])) {
    fwrite(STDERR, "This command only creates accounts on VALIMEX schemas.\n");
    exit(1);
}

try {
    $pdo = valimexPdo($settings);
    $stmt = $pdo->prepare("INSERT INTO users
        (username, name, email, phone, password, verification_code, type, is_active, statu)
        VALUES (?, ?, ?, ?, ?, '', 'Admin', 1, 'Active')");
    $stmt->execute([trim($username), trim($name), $email, trim($phone), password_hash($password, PASSWORD_DEFAULT)]);
    echo "Administrator created in " . $settings['name'] . ".\n";
} catch (PDOException $error) {
    fwrite(STDERR, $error->getCode() === '23000'
        ? "That email already has an account.\n"
        : "Could not create the administrator. Check the schema and configure database access.\n");
    exit(1);
}
