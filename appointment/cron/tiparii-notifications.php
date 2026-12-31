<?php
declare(strict_types=1);
// CLI only. Requires a verified private transport adapter; never sends by default.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$privateRoot = getenv('TIPARII_APPOINTMENT_PRIVATE_ROOT') ?: (is_file(dirname(__DIR__) . '/private/config.php') ? dirname(__DIR__) : dirname(__DIR__, 3) . '/tiparii-appointment-private');
$configPath = $privateRoot . '/private/config.php';
if (!is_file($configPath)) { fwrite(STDERR, "Private configuration missing.\n"); exit(1); }
$config = require $configPath;
if (!is_array($config) || ($config['whatsapp_enabled'] ?? false) !== true) { echo "WhatsApp disabled; no messages sent.\n"; exit; }
$transportPath = $config['whatsapp_transport_file'] ?? '';
if (!is_string($transportPath) || $transportPath === '' || !is_file($transportPath)) { fwrite(STDERR, "Verified private WhatsApp transport is not configured; no messages sent.\n"); exit(1); }
$transport = require $transportPath;
if (!is_callable($transport)) { fwrite(STDERR, "Invalid WhatsApp transport; no messages sent.\n"); exit(1); }
$templates = ['confirmation'=>$config['whatsapp_confirmation_template'] ?? '', 'reminder_24h'=>($config['whatsapp_reminders_same_format'] ?? false) ? ($config['whatsapp_reminder_24h_template'] ?? '') : '', 'reminder_2h'=>($config['whatsapp_reminders_same_format'] ?? false) ? ($config['whatsapp_reminder_2h_template'] ?? '') : ''];
$enabledTypes = array_keys(array_filter($templates, static fn($value): bool => is_string($value) && $value !== ''));
if (!$enabledTypes) { echo "No approved templates configured; no messages sent.\n"; exit; }
try {
    $db = new PDO($config['dsn'], $config['db_user'], $config['db_password'] ?? '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    $db->exec("UPDATE tiparii_booking_notifications SET status='manual_review',last_error_code='worker_interrupted' WHERE status='processing' AND locked_at_utc < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)");
    for ($processed = 0; $processed < 25; $processed++) {
        $db->beginTransaction();
        $placeholders = implode(',', array_fill(0, count($enabledTypes), '?'));
        $query = $db->prepare("SELECT n.id,n.notification_type,n.due_at_utc,b.status AS booking_status,b.booking_reference,b.seat_count,l.name,l.mobile,s.starts_at_utc,s.ends_at_utc FROM tiparii_booking_notifications n JOIN tiparii_bookings b ON b.id=n.booking_id JOIN leads l ON l.id=b.lead_id AND l.brand_id=b.brand_id JOIN tiparii_booking_slots s ON s.id=b.slot_id AND s.brand_id=b.brand_id WHERE n.status IN ('awaiting_configuration','pending') AND n.notification_type IN ($placeholders) AND n.due_at_utc<=UTC_TIMESTAMP() ORDER BY n.due_at_utc,n.id LIMIT 1 FOR UPDATE");
        $query->execute($enabledTypes); $row = $query->fetch();
        if (!$row) { $db->commit(); break; }
        $template = $templates[$row['notification_type']] ?? '';
        $due = strtotime($row['due_at_utc'] . ' UTC');
        $start = strtotime($row['starts_at_utc'] . ' UTC');
        $stale = $row['notification_type'] === 'confirmation' ? $start <= time() : ($start <= time() || time() - $due > 1800);
        if ($row['booking_status'] !== 'confirmed' || $stale) {
            $update = $db->prepare("UPDATE tiparii_booking_notifications SET status='skipped',last_error_code='not_current' WHERE id=?"); $update->execute([$row['id']]); $db->commit(); continue;
        }
        $claim = $db->prepare("UPDATE tiparii_booking_notifications SET status='processing',locked_at_utc=UTC_TIMESTAMP(),attempts=attempts+1 WHERE id=?"); $claim->execute([$row['id']]); $db->commit();
        // No database lock is held across the external request. Any uncertain outcome
        // is marked for manual review, rather than automatically sending it twice.
        try {
            $result = $transport(['template'=>$template,'language'=>'en','recipient'=>$row['mobile'],'name'=>$row['name'],'reference'=>$row['booking_reference'],'start_utc'=>$row['starts_at_utc'],'end_utc'=>$row['ends_at_utc'],'seats'=>(int)$row['seat_count'],'type'=>$row['notification_type']], $config);
            if (!is_array($result) || ($result['accepted'] ?? false) !== true || !is_string($result['message_id'] ?? null) || $result['message_id'] === '' || strlen($result['message_id']) > 255) throw new RuntimeException('Uncertain provider response');
            $done = $db->prepare("UPDATE tiparii_booking_notifications SET status='accepted',provider_message_id=?,locked_at_utc=NULL WHERE id=? AND status='processing'"); $done->execute([$result['message_id'],$row['id']]);
        } catch (Throwable $error) {
            $review = $db->prepare("UPDATE tiparii_booking_notifications SET status='manual_review',last_error_code='uncertain_send',locked_at_utc=NULL WHERE id=? AND status='processing'"); $review->execute([$row['id']]);
            error_log('Tiparii notification requires manual review: ' . get_class($error));
        }
    }
    echo "Notification queue processed.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Tiparii notification worker failed: ' . get_class($error));
    fwrite(STDERR, "Notification worker failed; check private server logs.\n"); exit(1);
}
