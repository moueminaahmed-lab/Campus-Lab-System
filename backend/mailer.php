
<?php
function sendVerificationEmail(
    string $toEmail,
    string $toName,
    string $code
): bool {

    $driver = getenv('MAIL_DRIVER') ?: 'dev';

    if ($driver === 'dev') {
        return true;
    }

    $apiKey = getenv('MAIL_API_KEY');

    if (!$apiKey) {
        return false;
    }

    $payload = [
        'sender' => [
            'name' => 'Campus Lab System',
            'email' => getenv('MAIL_FROM') ?: 'no-reply@example.com'
        ],
        'to' => [
            ['email' => $toEmail, 'name' => $toName]
        ],
        'subject' => 'Your Campus Lab verification code',
        'htmlContent' =>
            '<p>Your verification code is <b>' .
            htmlspecialchars($code) .
            '</b>.</p><p>It expires in 15 minutes.</p>'
    ];

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'accept: application/json',
            'api-key: ' . $apiKey,
            'content-type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);

    curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $status >= 200 && $status < 300;
}
