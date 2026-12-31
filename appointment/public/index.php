<?php
// The live portal stays unavailable until private configuration explicitly enables it.
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && in_array(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0], ['localhost', '127.0.0.1'], true);
$config = [];
if (!$local) {
    $documentRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $privateRoot = getenv('TIPARII_APPOINTMENT_PRIVATE_ROOT') ?: ($documentRoot ? dirname($documentRoot) . '/tiparii-appointment-private' : '');
    $privateRoot = realpath($privateRoot);
    if (!$privateRoot || !$documentRoot || $privateRoot === $documentRoot || str_starts_with($privateRoot, rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) { http_response_code(503); exit('The appointment portal is not available yet.'); }
    $path = $privateRoot . '/private/config.php';
    $config = is_file($path) ? require $path : [];
    if (($_SERVER['HTTPS'] ?? '') !== 'on' || !is_array($config) || ($config['booking_enabled'] ?? false) !== true || empty($config['turnstile_site_key']) || empty($config['turnstile_secret']) || strtolower((string)($_SERVER['HTTP_HOST'] ?? '')) !== strtolower((string)($config['turnstile_hostname'] ?? ''))) {
        http_response_code(503);
        exit('The appointment portal is not available yet.');
    }
}
$settings = ['local' => $local, 'endpoint' => $local ? 'local-booking.php' : 'booking.php', 'siteKey' => $local ? '' : $config['turnstile_site_key'], 'action' => $config['turnstile_action'] ?? 'appointment_booking'];
$nonce = base64_encode(random_bytes(18));
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://challenges.cloudflare.com; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self'; connect-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Tiparii | Franchise Appointment Preview</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/tiparii-preview.css"></head>
<body><main class="portal"><header class="portal-header"><a href="https://tiparii.com/"><img src="assets/tiparii-logo.webp" alt="Tiparii Pure Bliss"></a><p>Franchise appointment portal</p></header><progress id="booking-progress" value="1" max="6" aria-label="Appointment booking progress"></progress><div class="stepbar"><span>Tiparii Pure Bliss</span><span id="step-counter">Step 1 of 6</span></div><?php if ($local): ?><p class="preview-note"><strong>Local test only.</strong> Use fictitious details; bookings are saved in a separate test database.</p><?php endif; ?><section id="booking-app" aria-live="polite">Loading booking form…</section><noscript>Please enable JavaScript to view the booking form.</noscript></main><footer><a href="https://tiparii.com/privacy-policy.html">Privacy Policy</a><span>·</span><a href="https://tiparii.com/terms.html">Terms</a><span>·</span><a href="tel:+919096613295">+91 9096613295</a><br><a href="https://tiparii.com/">← Back to Tiparii</a></footer><script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">window.tipariiBooking=<?= json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script><?php if (!$local): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" defer></script><?php endif; ?><script src="assets/tiparii-booking.js" defer></script></body></html>
