<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/PublicReservationMail.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

function publicReservationCancellationPage(
    int $status,
    string $title,
    string $message,
    ?array $payload = null,
    string $token = '',
    bool $showForm = false
): void {
    http_response_code($status);
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . $safeTitle . ' | Nooma</title><body style="margin:0;background:#10131a;color:#f4f4f5;font:16px/1.6 Arial,sans-serif">'
        . '<main style="max-width:620px;margin:10vh auto;padding:32px;border:1px solid #444;border-radius:16px">'
        . '<h1>' . $safeTitle . '</h1><p>' . $safeMessage . '</p>';

    if ($payload !== null) {
        $reference = htmlspecialchars((string) ($payload['reference'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $when = htmlspecialchars((string) ($payload['start_display'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $csrf = htmlspecialchars((string) $_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<p>Request: <strong>' . $reference . '</strong><br>'
            . $when . '</p>';
        if ($showForm) {
            echo '<form method="post"><input type="hidden" name="token" value="'
                . htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '"><input type="hidden" name="csrf" value="' . $csrf . '">'
                . '<button name="cancel" value="1" style="padding:12px 20px;background:#d9aa4f;border:0;border-radius:24px;font-weight:bold">Confirm cancellation notice</button></form>';
        }
        echo '<p style="color:#aaa;font-size:13px">This is an email-only reservation request. The cancellation notice is emailed to the restaurant and is not saved in the reservation database.</p>';
    }

    echo '</main></body></html>';
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    publicReservationCancellationPage(405, 'Method not allowed', 'Open the cancellation link from your Nooma confirmation email.');
}

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$payload = publicReservationDecodeConfirmationToken($token);
if ($payload === null || ($payload['purpose'] ?? '') !== 'customer_cancellation') {
    publicReservationCancellationPage(400, 'Invalid or expired link', 'This cancellation link is invalid or has expired. Contact the restaurant for help.');
}

$startAt = (string) ($payload['start_at'] ?? '');
try {
    $startDateTime = new DateTimeImmutable($startAt, new DateTimeZone('Asia/Manila'));
} catch (Throwable $error) {
    publicReservationCancellationPage(400, 'Invalid cancellation link', 'The reservation details in this link are invalid.');
}
if ($startDateTime <= new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'))) {
    publicReservationCancellationPage(410, 'Cancellation period ended', 'This cancellation link is no longer available because the reservation time has passed.');
}

$tokenHash = hash('sha256', $token);
$sentCancellations = (array) ($_SESSION['public_reservation_cancellations_sent'] ?? []);
if (isset($sentCancellations[$tokenHash])) {
    publicReservationCancellationPage(200, 'Cancellation notice already sent', 'The restaurant has already been notified about this cancellation.');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    publicReservationCancellationPage(
        200,
        'Cancel reservation request',
        'Confirm below to email a cancellation notice to the restaurant.',
        $payload,
        $token,
        true
    );
}

$csrf = (string) ($_POST['csrf'] ?? '');
if ($csrf === '' || !hash_equals((string) $_SESSION['csrf'], $csrf)) {
    publicReservationCancellationPage(403, 'Session expired', 'Refresh the page and submit the cancellation notice again.', $payload, $token, true);
}
if ((string) ($_POST['cancel'] ?? '') !== '1') {
    publicReservationCancellationPage(400, 'Cancellation not confirmed', 'Use the button below to submit your cancellation notice.', $payload, $token, true);
}

$dispatch = $_SESSION['public_reservation_cancellation_dispatch'][$tokenHash] ?? [
    'admin_sent' => false,
    'customer_sent' => false,
];

try {
    $adminEmail = trim(publicReservationEnv('MAIL_TO'));
    if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
        throw new RuntimeException('Reservation admin email is not configured.');
    }

    $name = trim((string) ($payload['name'] ?? 'Customer'));
    $reference = trim((string) ($payload['reference'] ?? ''));
    $when = trim((string) ($payload['start_display'] ?? ''));
    $table = trim((string) ($payload['table'] ?? ''));
    if (empty($dispatch['admin_sent'])) {
        $adminMail = publicReservationMailer();
        $adminMail->addAddress($adminEmail);
        $adminMail->Subject = 'Customer cancellation notice ' . $reference;
        $adminMail->isHTML(true);
        $adminMail->Body = '<h2>Customer cancellation notice</h2>'
            . '<p>The customer submitted a cancellation notice for this reservation request.</p>'
            . '<p><strong>Reference:</strong> ' . htmlspecialchars($reference, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
            . '<strong>Name:</strong> ' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
            . '<strong>Email:</strong> ' . htmlspecialchars((string) $payload['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
            . '<strong>Date and time:</strong> ' . htmlspecialchars($when, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
            . '<strong>Table:</strong> ' . htmlspecialchars($table, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
            . '<p>This email-only request and its cancellation are not stored in the reservation database.</p>';
        $adminMail->AltBody = "Customer cancellation notice\nReference: {$reference}\nName: {$name}\n"
            . 'Email: ' . (string) $payload['email'] . "\nDate and time: {$when}\nTable: {$table}\n"
            . 'This cancellation notice is not stored in the reservation database.';
        $adminMail->send();
        $_SESSION['public_reservation_cancellation_dispatch'][$tokenHash]['admin_sent'] = true;
        $dispatch['admin_sent'] = true;
    }

    if (empty($dispatch['customer_sent'])) {
        $customerMail = publicReservationMailer();
        $customerMail->addAddress((string) $payload['email']);
        $customerMail->Subject = 'Your Nooma cancellation notice was sent';
        $customerMail->isHTML(true);
        $customerMail->Body = '<p>Hello ' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . ',</p><p>Your cancellation notice for request <strong>'
            . htmlspecialchars($reference, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</strong> was emailed to the restaurant.</p><p>The restaurant has been notified. This email-only request is not stored in the reservation database.</p>';
        $customerMail->AltBody = "Hello {$name}, your cancellation notice for request {$reference} was emailed to the restaurant. "
            . 'The restaurant has been notified. This email-only request is not stored in the reservation database.';
        $customerMail->send();
        $_SESSION['public_reservation_cancellation_dispatch'][$tokenHash]['customer_sent'] = true;
    }

    $_SESSION['public_reservation_cancellations_sent'][$tokenHash] = true;
    if (count($_SESSION['public_reservation_cancellations_sent']) > 100) {
        $_SESSION['public_reservation_cancellations_sent'] = array_slice(
            $_SESSION['public_reservation_cancellations_sent'],
            -100,
            null,
            true
        );
    }
    unset($_SESSION['public_reservation_cancellation_dispatch'][$tokenHash]);
    publicReservationCancellationPage(
        200,
        'Cancellation notice sent',
        'The restaurant and customer have both been emailed.',
        $payload
    );
} catch (Throwable $error) {
    error_log('Reservation cancellation email failed: ' . $error->getMessage());
    publicReservationCancellationPage(
        502,
        'Cancellation email could not be sent',
        'The cancellation notice was not fully sent. Please try again or contact the restaurant.',
        $payload,
        $token,
        true
    );
}
