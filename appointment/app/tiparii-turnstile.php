<?php
declare(strict_types=1);

/** Verify a Turnstile response. The verifier is injectable for isolated tests. */
function verify_tiparii_turnstile(string $token, array $config, ?callable $verifier = null): bool {
    $secret = $config['turnstile_secret'] ?? '';
    $hostname = $config['turnstile_hostname'] ?? '';
    $action = $config['turnstile_action'] ?? 'appointment_booking';
    if (!is_string($secret) || $secret === '' || !is_string($hostname) || $hostname === '' || $token === '' || strlen($token) > 2048) return false;
    if ($verifier === null) {
        $verifier = static function (array $payload): ?array {
            $handle = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
            if ($handle === false) return null;
            curl_setopt_array($handle, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($payload), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 10, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
            $body = curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
            curl_close($handle);
            if ($body === false || $status !== 200) return null;
            $result = json_decode($body, true);
            return is_array($result) ? $result : null;
        };
    }
    $result = $verifier(['secret' => $secret, 'response' => $token]);
    return is_array($result) && ($result['success'] ?? false) === true
        && is_string($result['hostname'] ?? null) && hash_equals($hostname, $result['hostname'])
        && is_string($result['action'] ?? null) && hash_equals($action, $result['action']);
}
