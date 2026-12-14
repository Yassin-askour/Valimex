<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../Config/Database.php';

$options = getopt('', ['database:', 'help']);
if (isset($options['help'])) {
    echo "php database/migrate.php [--database=valimex_test_name]\n";
    exit;
}

$schema = $options['database'] ?? 'valimex';
if (!is_string($schema) || !preg_match('/^valimex(?:_test_[a-zA-Z0-9_]{1,48})?$/D', $schema)) {
    fwrite(STDERR, "Choose valimex or an isolated schema named valimex_test_<name>.\n");
    exit(1);
}

$settings = valimexDatabaseSettings();
$settings['name'] = $schema;
$step = 'create or connect to the schema';
$lockName = 'valimex_migrate_' . $schema;
$locked = false;
$pdo = null;
$exitCode = 0;

try {
    $server = valimexPdo($settings, false);
    $server->exec('CREATE DATABASE IF NOT EXISTS ' . $schema . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo = valimexPdo($settings);

    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 15)');
    $stmt->execute([$lockName]);
    $locked = (int) $stmt->fetchColumn() === 1;
    if (!$locked) {
        throw new RuntimeException('Another migration is running.');
    }

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if ($tables && !in_array('schema_migrations', $tables, true)) {
        throw new RuntimeException('The schema already contains tables without a migration history. Review them before adopting this baseline.');
    }

    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(100) NOT NULL PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $files = glob(__DIR__ . '/migrations/[0-9][0-9][0-9]_*.sql');
    if (!$files) {
        throw new RuntimeException('No migration files found.');
    }
    sort($files, SORT_STRING);
    $find = $pdo->prepare('SELECT checksum FROM schema_migrations WHERE version = ?');
    $record = $pdo->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (?, ?)');

    foreach ($files as $file) {
        $step = basename($file);
        $checksum = hash_file('sha256', $file);
        $find->execute([$step]);
        $previous = $find->fetchColumn();
        if ($previous !== false) {
            if (!hash_equals($previous, $checksum)) {
                throw new RuntimeException('An applied migration file has changed.');
            }
            echo "Already applied $step\n";
            continue;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('Could not read the migration file.');
        }
        // A delimiter at the end of a line terminates the current SQL statement.
        $delimiter = ';';
        $statement = '';
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            if (trim($statement) === '' && preg_match('/^DELIMITER\s+(\S+)$/iD', $trimmed, $parts)) {
                $delimiter = $parts[1];
                continue;
            }

            $statement .= $line . "\n";
            if (str_ends_with($trimmed, $delimiter)) {
                $pdo->exec(substr(rtrim($statement), 0, -strlen($delimiter)));
                $statement = '';
            }
        }
        if (trim($statement) !== '') {
            throw new RuntimeException('Missing SQL statement terminator.');
        }

        $record->execute([$step, $checksum]);
        echo "Applied $step\n";
    }

    echo "Ready: $schema\n";
} catch (Throwable $error) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $reason = $error instanceof PDOException ? 'SQLSTATE ' . $error->getCode() : $error->getMessage();
    fwrite(STDERR, "Migration failed at $step. $reason\n");
    $exitCode = 1;
} finally {
    if ($locked) {
        $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->execute([$lockName]);
    }
}
exit($exitCode);
