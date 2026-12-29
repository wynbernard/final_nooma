<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function publicReservationEnv(string $name): string
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }

    static $fileValues = null;
    if ($fileValues === null) {
        $filePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        $fileValues = [];
        if (is_file($filePath)) {
            $contents = file_get_contents($filePath);
            if ($contents === false) {
                throw new RuntimeException('Unable to read the local .env file.');
            }
            foreach (preg_split('/\r\n|\r|\n/', $contents) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                $separator = strpos($line, '=');
                if ($separator === false) {
                    continue;
                }
                $key = trim(substr($line, 0, $separator));
                $entry = trim(substr($line, $separator + 1));
                if (
                    strlen($entry) >= 2 &&
                    (($entry[0] === '"' && substr($entry, -1) === '"') ||
                     ($entry[0] === "'" && substr($entry, -1) === "'"))
                ) {
                    $entry = substr($entry, 1, -1);
                }
                $fileValues[$key] = $entry;
            }
        }
    }

    return (string) ($fileValues[$name] ?? '');
}

function publicReservationMailer(): PHPMailer
{
    $host = trim(publicReservationEnv('MAIL_HOST'));
    $username = trim(publicReservationEnv('MAIL_USERNAME'));
    $password = publicReservationEnv('MAIL_PASSWORD');
    $from = trim(publicReservationEnv('MAIL_FROM')) ?: $username;
    $port = filter_var(publicReservationEnv('MAIL_PORT') ?: '587', FILTER_VALIDATE_INT);
    if ($host === '' || $username === '' || $password === '' || $from === '' || $port === false) {
        throw new RuntimeException('Reservation email delivery is not configured.');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->SMTPAuth = true;
    $mail->Username = $username;
    $mail->Password = $password;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $port;
    $mail->Timeout = 15;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($from, 'Nooma Kitchen + Bar');
    return $mail;
}

function publicReservationConfirmationToken(array $payload): string
{
    $secret = publicReservationEnv('RESERVATION_CONFIRMATION_SECRET');
    if (strlen($secret) < 32) {
        throw new RuntimeException('Reservation confirmation secret must be at least 32 characters.');
    }
    $plainText = json_encode($payload, JSON_UNESCAPED_SLASHES);
    if ($plainText === false) {
        throw new RuntimeException('Unable to encode confirmation details.');
    }
    $nonce = random_bytes(12);
    $tag = '';
    $cipherText = openssl_encrypt(
        $plainText,
        'aes-256-gcm',
        hash('sha256', $secret, true),
        OPENSSL_RAW_DATA,
        $nonce,
        $tag
    );
    if ($cipherText === false) {
        throw new RuntimeException('Unable to encrypt confirmation details.');
    }
    return rtrim(strtr(base64_encode($nonce . $tag . $cipherText), '+/', '-_'), '=');
}

function publicReservationDecodeConfirmationToken(string $token): ?array
{
    $secret = publicReservationEnv('RESERVATION_CONFIRMATION_SECRET');
    if (strlen($secret) < 32 || !preg_match('/^[A-Za-z0-9_-]+$/', $token)) {
        return null;
    }
    $encoded = strtr($token, '-_', '+/');
    $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 29) {
        return null;
    }
    $plainText = openssl_decrypt(
        substr($raw, 28),
        'aes-256-gcm',
        hash('sha256', $secret, true),
        OPENSSL_RAW_DATA,
        substr($raw, 0, 12),
        substr($raw, 12, 16)
    );
    if ($plainText === false) {
        return null;
    }
    $payload = json_decode($plainText, true);
    if (
        !is_array($payload) ||
        (int) ($payload['expires_at'] ?? 0) < time() ||
        filter_var((string) ($payload['email'] ?? ''), FILTER_VALIDATE_EMAIL) === false
    ) {
        return null;
    }
    return $payload;
}

function publicReservationActionUrl(string $endpoint, string $token): string
{
    if (!preg_match('#^/backend/Reservation/[A-Za-z0-9]+\.php$#', $endpoint)) {
        throw new RuntimeException('Invalid reservation action endpoint.');
    }

    $appUrl = rtrim(trim(publicReservationEnv('APP_URL')), '/');
    if ($appUrl === '') {
        $serverName = trim((string) ($_SERVER['SERVER_NAME'] ?? ''));
        if ($serverName === '' || !preg_match('/^[a-z0-9.-]+$/i', $serverName)) {
            throw new RuntimeException('Set APP_URL to the site origin for email confirmation links.');
        }
        $secure = function_exists('isHttpsRequest') && isHttpsRequest();
        $scheme = $secure ? 'https' : 'http';
        $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
        $defaultPort = $secure ? 443 : 80;
        $appUrl = $scheme . '://' . $serverName
            . ($port > 0 && $port !== $defaultPort ? ':' . $port : '');
    }

    $parts = parse_url($appUrl);
    if (
        filter_var($appUrl, FILTER_VALIDATE_URL) === false ||
        !is_array($parts) ||
        !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) ||
        empty($parts['host']) ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        isset($parts['query']) ||
        isset($parts['fragment']) ||
        !in_array((string) ($parts['path'] ?? ''), ['', '/'], true)
    ) {
        throw new RuntimeException('APP_URL must contain only the site origin.');
    }

    return $appUrl . url($endpoint)
        . '?token=' . rawurlencode($token);
}

function publicReservationConfirmationUrl(string $token): string
{
    return publicReservationActionUrl('/backend/Reservation/PublicReservationConfirmation.php', $token);
}

function publicReservationCancellationUrl(string $token): string
{
    return publicReservationActionUrl('/backend/Reservation/PublicReservationCancel.php', $token);
}
