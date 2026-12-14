<?php

function valimexDatabaseSettings(bool $localWebApplication = false): array
{
    $runtimeConfig = [];
    $runtimeFile = dirname(__DIR__, 2) . '/valimex-runtime/database.json';
    if (is_file($runtimeFile)) {
        $contents = @file_get_contents($runtimeFile);
        $runtimeConfig = $contents === false ? null : json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($runtimeConfig)
            || !is_string($runtimeConfig['user'] ?? null) || $runtimeConfig['user'] === ''
            || strtolower($runtimeConfig['user']) === 'root'
            || !is_string($runtimeConfig['password'] ?? null) || $runtimeConfig['password'] === '') {
            throw new InvalidArgumentException('Invalid runtime database configuration.');
        }
        foreach (['name', 'host', 'port'] as $key) {
            if (isset($runtimeConfig[$key]) && !is_string($runtimeConfig[$key])) {
                throw new InvalidArgumentException('Invalid runtime database configuration.');
            }
        }
    }

    $value = static function (string $environmentKey, string $configKey, string $default) use ($runtimeConfig): string {
        $configured = getenv($environmentKey);
        return $configured === false ? ($runtimeConfig[$configKey] ?? $default) : $configured;
    };

    return [
        'name' => $value('VALIMEX_DB_NAME', 'name', 'valimex'),
        'host' => $value('VALIMEX_DB_HOST', 'host', 'localhost'),
        'port' => $value('VALIMEX_DB_PORT', 'port', '3306'),
        'user' => $value('VALIMEX_DB_USER', 'user', 'root'),
        'password' => $value('VALIMEX_DB_PASSWORD', 'password', ''),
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
