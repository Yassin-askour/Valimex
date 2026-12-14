<?php

function valimexDatabaseSettings(bool $localWebApplication = false): array
{
    $value = static function (string $key, string $default): string {
        $configured = getenv($key);
        return $configured === false ? $default : $configured;
    };

    $localAccount = null;
    if ($localWebApplication && getenv('VALIMEX_DB_USER') === false
        && getenv('VALIMEX_DB_NAME') === false && getenv('VALIMEX_DB_HOST') === false
        && getenv('VALIMEX_DB_PORT') === false && getenv('VALIMEX_DB_PASSWORD') === false) {
        $localFile = dirname(__DIR__, 2) . '/valimex-runtime/database.json';
        if (is_file($localFile)) {
            $contents = @file_get_contents($localFile);
            $localAccount = $contents === false ? null : json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
            if (!is_array($localAccount) || !is_string($localAccount['user'] ?? null)
                || $localAccount['user'] === '' || strtolower($localAccount['user']) === 'root'
                || !is_string($localAccount['password'] ?? null) || $localAccount['password'] === '') {
                throw new InvalidArgumentException('Invalid local runtime database account.');
            }
        }
    }

    return [
        'name' => $value('VALIMEX_DB_NAME', 'valimex'),
        'host' => $value('VALIMEX_DB_HOST', 'localhost'),
        'port' => $value('VALIMEX_DB_PORT', '3306'),
        'user' => $localAccount['user'] ?? $value('VALIMEX_DB_USER', 'root'),
        'password' => $localAccount['password'] ?? $value('VALIMEX_DB_PASSWORD', ''),
    ];
}

function valimexPdo(array $settings, bool $selectDatabase = true): PDO
{
    if (!preg_match('/^[a-zA-Z0-9_.:-]+$/D', $settings['host'])
        || !ctype_digit($settings['port'])
        || (int) $settings['port'] < 1
        || (int) $settings['port'] > 65535
        || ($selectDatabase && !preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $settings['name']))) {
        throw new InvalidArgumentException('Invalid database settings.');
    }

    $dsn = 'mysql:host=' . $settings['host'] . ';port=' . $settings['port'] . ';charset=utf8mb4';
    if ($selectDatabase) {
        $dsn .= ';dbname=' . $settings['name'];
    }

    return new PDO($dsn, $settings['user'], $settings['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}
