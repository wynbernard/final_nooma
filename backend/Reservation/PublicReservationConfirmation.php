<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/conn.php';
require_once __DIR__ . '/ReservationDayBlockStorage.php';
require_once __DIR__ . '/PublicReservationMail.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

function publicReservationConfirmationPage(int $status, string $title, string $message, ?array $payload = null): void
{
    http_response_code($status);
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . $safeTitle . ' | Nooma</title><body style="margin:0;background:#10131a;color:#f4f4f5;font:16px/1.6 Arial,sans-serif">'
        . '<main style="max-width:620px;margin:10vh auto;padding:32px;border:1px solid #444;border-radius:16px">'
        . '<h1>' . $safeTitle . '</h1><p>' . $safeMessage . '</p>';
    if ($payload !== null) {
        $reference = htmlspecialchars((string) ($payload['reference'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $csrf = htmlspecialchars((string) $_SESSION['csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $token = htmlspecialchars((string) ($_GET['token'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<p>Request: <strong>' . $reference . '</strong></p>'
            . '<form method="post" style="display:flex;gap:12px;flex-wrap:wrap">'
            . '<input type="hidden" name="token" value="' . $token . '">'
            . '<input type="hidden" name="csrf" value="' . $csrf . '">'
            . '<button name="decision" value="confirm" style="padding:12px 20px;background:#d9aa4f;border:0;border-radius:24px;font-weight:bold">Confirm request</button>'
            . '<button name="decision" value="decline" style="padding:12px 20px;background:transparent;color:#fff;border:1px solid #888;border-radius:24px">Decline request</button>'
            . '</form><p style="color:#aaa;font-size:13px">This is an email-only request and is not stored in the reservation database.</p>';
    }
    echo '</main></body></html>';
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    publicReservationConfirmationPage(405, 'Method not allowed', 'Open the decision link from the restaurant email.');
}

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$payload = publicReservationDecodeConfirmationToken($token);
if ($payload === null) {
    publicReservationConfirmationPage(400, 'Invalid or expired link', 'This decision link is invalid or has expired. Ask the customer to submit a new request.');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    publicReservationConfirmationPage(200, 'Review reservation request', 'Choose whether to confirm or decline this request. The customer will be emailed your decision.', $payload);
}

$csrf = (string) ($_POST['csrf'] ?? '');
if ($csrf === '' || !hash_equals((string) $_SESSION['csrf'], $csrf)) {
    publicReservationConfirmationPage(403, 'Session expired', 'Refresh the page and submit your decision again.');
}
$decision = (string) ($_POST['decision'] ?? '');
if (!in_array($decision, ['confirm', 'decline'], true)) {
    publicReservationConfirmationPage(400, 'Invalid decision', 'Choose confirm or decline.');
}

try {
    if ($decision === 'confirm') {
        $pdo = db();
        ensureReservationDayBlocksTable($pdo);
        $startAt = (string) ($payload['start_at'] ?? '');
        $endAt = (string) ($payload['end_at'] ?? '');
        $tableId = (int) ($payload['table_id'] ?? 0);
        $partySize = (int) ($payload['party_size'] ?? 0);
        $startDateTime = new DateTimeImmutable($startAt, new DateTimeZone('Asia/Manila'));
        if ($startDateTime <= new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'))) {
            publicReservationConfirmationPage(409, 'Reservation time has passed', 'The customer was not sent a confirmation because the reservation time has passed.');
        }
        $blockedStmt = $pdo->prepare('SELECT block_date FROM reservation_day_blocks WHERE block_date = :date LIMIT 1');
        $blockedStmt->execute([':date' => substr($startAt, 0, 10)]);
        $isBlocked = $blockedStmt->fetchColumn() !== false;
        $blockedStmt->closeCursor();
        if ($isBlocked) {
            publicReservationConfirmationPage(409, 'Date no longer available', 'The date has since been blocked. The customer was not sent a confirmation.');
        }

        $tableStmt = $pdo->prepare('SELECT capacity, is_active FROM restaurant_tables WHERE table_id = :table_id LIMIT 1');
        $tableStmt->execute([':table_id' => $tableId]);
        $table = $tableStmt->fetch();
        $tableStmt->closeCursor();
        if (!$table || !(int) $table['is_active'] || (int) $table['capacity'] < $partySize) {
            publicReservationConfirmationPage(409, 'Table no longer available', 'The selected table is no longer available or cannot seat this party. The customer was not sent a confirmation.');
        }

        $conflictStmt = $pdo->prepare("
            SELECT r.reservation_id
            FROM reservation_tables rt
            INNER JOIN reservations r ON r.reservation_id = rt.reservation_id
            LEFT JOIN reservation_statuses rs ON rs.status_id = r.status_id
            WHERE rt.table_id = :table_id
              AND r.start_at < :end_at
              AND r.end_at > :start_at
              AND LOWER(COALESCE(rs.status_name, '')) NOT IN ('cancelled', 'canceled', 'no-show', 'no show')
            LIMIT 1
        ");
        $conflictStmt->execute([
            ':table_id' => $tableId,
            ':start_at' => $startAt,
            ':end_at' => $endAt,
        ]);
        $conflict = $conflictStmt->fetchColumn() !== false;
        $conflictStmt->closeCursor();
        if ($conflict) {
            publicReservationConfirmationPage(409, 'Time no longer available', 'The selected time has since been booked. The customer was not sent a confirmation.');
        }
    }

    $email = (string) $payload['email'];
    $nameValue = (string) ($payload['name'] ?? '');
    $referenceValue = (string) ($payload['reference'] ?? '');
    $whenValue = (string) ($payload['start_display'] ?? '');
    $tableValue = (string) ($payload['table'] ?? '');
    $name = htmlspecialchars($nameValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $reference = htmlspecialchars($referenceValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $when = htmlspecialchars($whenValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $table = htmlspecialchars($tableValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $isConfirmed = $decision === 'confirm';
    $mail = publicReservationMailer();
    $mail->addAddress($email);
    $mail->Subject = $isConfirmed
        ? 'Your Nooma reservation request is confirmed'
        : 'Update on your Nooma reservation request';
    $mail->isHTML(true);
    if ($isConfirmed) {
        $cancelToken = publicReservationConfirmationToken([
            'purpose' => 'customer_cancellation',
            'email' => $email,
            'name' => $nameValue,
            'reference' => $referenceValue,
            'start_at' => (string) $payload['start_at'],
            'start_display' => $whenValue,
            'table' => $tableValue,
            'expires_at' => (new DateTimeImmutable((string) $payload['start_at'], new DateTimeZone('Asia/Manila')))->getTimestamp(),
        ]);
        $cancelUrl = publicReservationCancellationUrl($cancelToken);
        $safeCancelUrl = htmlspecialchars($cancelUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = '<p>Hello ' . $name . ',</p><p>The restaurant confirmed your request for '
            . $when . ' at ' . $table . '.</p><p>Reference: ' . $reference . '</p>'
            . '<p>If you need to cancel, <a href="' . $safeCancelUrl . '">send a cancellation notice to the restaurant</a>.</p>'
            . '<p>This reservation is managed by email; cancellation notices are emailed to the restaurant and are not saved in the reservation database.</p>';
        $mail->AltBody = "Hello {$nameValue}, the restaurant confirmed your request for {$whenValue} at {$tableValue}. "
            . "Reference: {$referenceValue}.\n\nIf you need to cancel, open this link to email a cancellation notice to the restaurant: {$cancelUrl}\n"
            . 'Cancellation notices are not saved in the reservation database.';
        $doneMessage = 'The customer has been emailed that the restaurant confirmed the request.';
    } else {
        $mail->Body = '<p>Hello ' . $name . ',</p><p>The restaurant is unable to confirm your reservation request for '
            . $when . '. Please contact the restaurant if you would like to discuss other times.</p><p>Reference: ' . $reference . '</p>';
        $mail->AltBody = "Hello {$name}, the restaurant is unable to confirm your reservation request for {$when}. Reference: {$reference}.";
        $doneMessage = 'The customer has been emailed that the request was declined.';
    }
    $mail->send();
    publicReservationConfirmationPage(200, 'Decision sent', $doneMessage);
} catch (Throwable $error) {
    error_log('Reservation decision email failed: ' . $error->getMessage());
    publicReservationConfirmationPage(502, 'Email could not be sent', 'The decision email was not sent. Check the mail configuration and try again.');
}
