<?php
declare(strict_types=1);

/** Construct the approved five-parameter Tiparii image-header template request. */
function tiparii_speedx_request(array $message, array $config): array {
    $base = rtrim((string)($config['whatsapp_base_url'] ?? ''), '/');
    $version = (string)($config['whatsapp_api_version'] ?? '');
    $phoneId = (string)($config['whatsapp_phone_number_id'] ?? '');
    $token = (string)($config['whatsapp_access_token'] ?? '');
    $image = (string)($config['whatsapp_image_url'] ?? '');
    $address = trim((string)($config['office_address'] ?? ''));
    $recipient = preg_replace('/\D+/', '', (string)($message['recipient'] ?? ''));
    if (preg_match('/^[6-9][0-9]{9}$/', $recipient)) $recipient = '91' . $recipient;
    if ($base !== 'https://speedx.visionhlt.com' || !preg_match('/^v\d+\.\d+$/D', $version) || !preg_match('/^\d+$/D', $phoneId) || $token === '' || !preg_match('/^91[6-9]\d{9}$/D', $recipient) || !filter_var($image, FILTER_VALIDATE_URL) || strtolower((string)parse_url($image, PHP_URL_SCHEME)) !== 'https' || $address === '') throw new InvalidArgumentException('SpeedX configuration is incomplete.');
    $template = (string)($message['template'] ?? '');
    if (!preg_match('/^[a-z0-9_]+$/D', $template) || ($message['language'] ?? '') !== 'en') throw new InvalidArgumentException('Invalid WhatsApp template.');
    $utc = new DateTimeZone('UTC'); $ist = new DateTimeZone('Asia/Kolkata');
    $start = new DateTimeImmutable((string)($message['start_utc'] ?? ''), $utc);
    $end = new DateTimeImmutable((string)($message['end_utc'] ?? ''), $utc);
    $start = $start->setTimezone($ist); $end = $end->setTimezone($ist);
    $values = [(string)($message['name'] ?? ''), (string)($message['reference'] ?? ''), $start->format('d/m/Y'), $start->format('g:i A') . ' - ' . $end->format('g:i A'), $address];
    foreach ($values as $value) if (trim($value) === '' || mb_strlen($value) > 1024) throw new InvalidArgumentException('Invalid WhatsApp parameter.');
    return [
        'url' => $base . '/' . $version . '/' . $phoneId . '/messages',
        'payload' => [
            'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $recipient, 'type' => 'template',
            'template' => ['name' => $template, 'language' => ['code' => 'en'], 'components' => [
                ['type' => 'header', 'parameters' => [['type' => 'image', 'image' => ['link' => $image]]]],
                ['type' => 'body', 'parameters' => array_map(static fn(string $value): array => ['type' => 'text', 'text' => $value], $values)],
            ]],
        ],
    ];
}

return static function (array $message, array $config): array {
    $request = tiparii_speedx_request($message, $config);
    $handle = curl_init($request['url']);
    if ($handle === false) throw new RuntimeException('Unable to initialize message request.');
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($request['payload'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $config['whatsapp_access_token'], 'Accept: application/json', 'Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    $body = curl_exec($handle); $status = curl_getinfo($handle, CURLINFO_HTTP_CODE); curl_close($handle);
    if ($body === false || $status < 200 || $status >= 300) throw new RuntimeException('Message request not confirmed.');
    $response = json_decode($body, true);
    $id = is_array($response) ? ($response['messages'][0]['id'] ?? null) : null;
    if (!is_string($id) || $id === '' || strlen($id) > 255 || !empty($response['error'])) throw new RuntimeException('Message acceptance could not be verified.');
    return ['accepted' => true, 'message_id' => $id];
};
