<?php
declare(strict_types=1);
// Private CLI setup: grant one existing admin initial Tiparii appointment access.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc !== 2 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Usage: php tiparii-first-admin.php EXISTING_ADMIN_EMAIL\n"); exit(1); }
$privateRoot = getenv('TIPARII_APPOINTMENT_PRIVATE_ROOT') ?: (is_file(dirname(__DIR__) . '/private/config.php') ? dirname(__DIR__) : dirname(__DIR__, 3) . '/tiparii-appointment-private');
$path = $privateRoot . '/private/config.php';
if (!is_file($path)) { fwrite(STDERR, "Private configuration missing.\n"); exit(1); }
$config = require $path;
try {
    $db = new PDO($config['dsn'], $config['db_user'], $config['db_password'] ?? '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    $db->beginTransaction();
    $brand = $db->query("SELECT id FROM brands WHERE slug='tiparii' AND is_active=1 FOR UPDATE")->fetchColumn();
    if (!$brand) throw new RuntimeException('Tiparii brand not found');
    $existing = $db->prepare("SELECT COUNT(*) FROM tiparii_booking_admin_roles WHERE brand_id=? AND role='super_admin'"); $existing->execute([$brand]);
    if ((int)$existing->fetchColumn() !== 0) throw new RuntimeException('Initial Tiparii administrator already exists');
    $query = $db->prepare('SELECT id FROM admin_users WHERE email=? AND is_active=1 LIMIT 1'); $query->execute([$argv[1]]); $admin = $query->fetchColumn();
    if (!$admin) throw new RuntimeException('Active existing admin not found');
    $insert = $db->prepare("INSERT INTO tiparii_booking_admin_roles (admin_user_id,brand_id,role) VALUES (?,?,'super_admin')"); $insert->execute([$admin,$brand]);
    $db->commit(); echo "Tiparii appointment administrator configured.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, $error instanceof RuntimeException ? $error->getMessage()."\n" : "Setup failed; check private server logs.\n"); exit(1);
}
