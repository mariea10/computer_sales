<?php
declare(strict_types=1);

function app_turnstile_is_configured(): bool
{
    $config = require __DIR__ . '/../config/app.php';

    return $config['turnstile_site_key'] !== '' && $config['turnstile_secret_key'] !== '';
}

function app_verify_turnstile($responseToken): bool
{
    if (!is_string($responseToken) || $responseToken === '' || strlen($responseToken) > 2048) {
        return false;
    }

    $config = require __DIR__ . '/../config/app.php';
    if ($config['turnstile_secret_key'] === '') {
        throw new RuntimeException('CAPTCHA verification is not configured.');
    }

    $curl = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    if ($curl === false) {
        throw new RuntimeException('CAPTCHA verification is unavailable.');
    }

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'secret' => $config['turnstile_secret_key'],
            'response' => $responseToken,
            'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $errorNumber = curl_errno($curl);
    curl_close($curl);

    if ($body === false || $errorNumber !== 0 || $status !== 200) {
        throw new RuntimeException('CAPTCHA verification is temporarily unavailable.');
    }

    $result = json_decode($body, true);

    return is_array($result) && ($result['success'] ?? false) === true;
}
