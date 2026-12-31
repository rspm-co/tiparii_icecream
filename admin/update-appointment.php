<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
require_admin();
require_tiparii_booking_role(['super_admin','admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
if (!verify_admin_csrf($_POST['csrf'] ?? null)) { http_response_code(403); exit('Invalid request. Please reload and try again.'); }
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
if (!$id || !is_string($status) || !in_array($status, ['completed','cancelled','no_show'], true)) { http_response_code(422); exit('Invalid appointment update.'); }
$reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
$outcome = trim(is_string($_POST['outcome'] ?? null) ? $_POST['outcome'] : '');
$remarks = trim(is_string($_POST['remarks'] ?? null) ? $_POST['remarks'] : '');
$reasons = ['Customer unavailable','Customer not interested','Travel issue','Personal reason','Unable to contact','Other'];
$outcomes = ['Interested','Highly Interested','Needs More Information','Follow-up Required','Investment Discussion Pending','Location Discussion Pending','Franchise Confirmed','Not Interested'];
if (($status === 'no_show' && !in_array($reason, $reasons, true)) || ($status === 'completed' && !in_array($outcome, $outcomes, true)) || mb_strlen($remarks) > 2000) { http_response_code(422); exit('Select a valid no-show reason or meeting outcome and keep remarks under 2,000 characters.'); }
try {
    $pdo = db();
    $pdo->beginTransaction();
    $query = $pdo->prepare("SELECT b.status, s.ends_at_utc FROM tiparii_bookings b JOIN brands br ON br.id=b.brand_id JOIN tiparii_booking_slots s ON s.id=b.slot_id AND s.brand_id=b.brand_id WHERE b.id=? AND br.slug='tiparii' FOR UPDATE");
    $query->execute([$id]); $booking = $query->fetch();
    if (!$booking || $booking['status'] !== 'confirmed') { $pdo->rollBack(); http_response_code(409); exit('The appointment is no longer active.'); }
    if ($status !== 'cancelled' && strtotime($booking['ends_at_utc'] . ' UTC') > time()) { $pdo->rollBack(); http_response_code(422); exit('A meeting can only be completed or marked no-show after it ends.'); }
    $update = $pdo->prepare('UPDATE tiparii_bookings SET status=?,no_show_reason=?,meeting_outcome=?,meeting_remarks=? WHERE id=?');
    $update->execute([$status, $status === 'no_show' ? $reason : null, $status === 'completed' ? $outcome : null, $remarks !== '' ? $remarks : null, $id]);
    $skip = $pdo->prepare("UPDATE tiparii_booking_notifications SET status='skipped' WHERE booking_id=? AND status IN ('awaiting_configuration','pending')"); $skip->execute([$id]);
    $audit = $pdo->prepare('INSERT INTO tiparii_booking_audit (booking_id,admin_user_id,previous_status,new_status) VALUES (?,?,?,?)'); $audit->execute([$id, (int)$_SESSION['admin_id'], $booking['status'], $status]);
    $pdo->commit();
    header('Location: appointments.php', true, 303);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Appointment update failed: ' . get_class($error));
    http_response_code(503); exit('Unable to update the appointment. Please try again.');
}
