<?php
declare(strict_types=1);
// Run by CLI only, using the private config outside all public document roots.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$privateRoot = getenv('TIPARII_APPOINTMENT_PRIVATE_ROOT') ?: (is_file(dirname(__DIR__) . '/private/config.php') ? dirname(__DIR__) : dirname(__DIR__, 3) . '/tiparii-appointment-private');
$path = $privateRoot . '/private/config.php';
if (!is_file($path)) { fwrite(STDERR, "Private configuration missing.\n"); exit(1); }
$config = require $path;
try {
    $db = new PDO($config['dsn'], $config['db_user'], $config['db_password'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
    $deleted = $db->exec('DELETE FROM tiparii_booking_rate_limits WHERE expires_at_utc < UTC_TIMESTAMP() LIMIT 5000');
    echo "Expired rate-limit buckets removed: " . (int)$deleted . "\n";
} catch (Throwable $error) {
    error_log('Tiparii rate-limit cleanup failed: ' . get_class($error));
    fwrite(STDERR, "Cleanup failed; check private server logs.\n");
    exit(1);
}
