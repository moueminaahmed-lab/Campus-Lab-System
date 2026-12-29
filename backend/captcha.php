<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}
?>

<?php
function verifyCaptcha(string $token): bool
{
    $secret = getenv('CAPTCHA_SECRET');

    if (!$secret) {
        return true; // Development mode
    }

    if ($token === '') {
        return false;
    }

    $ch = curl_init(
        'https://www.google.com/recaptcha/api/siteverify'
    );

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_POSTFIELDS => http_build_query([
            'secret' => $secret,
            'response' => $token
        ])
    ]);

    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 200 || !$body) {
        return false;
    }

    $json = json_decode($body, true);

    return !empty($json['success']);
}
