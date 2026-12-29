<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/conn.php';
require_once __DIR__ . '/ReservationDayBlockStorage.php';
require_once __DIR__ . '/PublicReservationMail.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

function publicReservationRespond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function publicReservationInput(): array
{
    $raw = file_get_contents('php://input');
    $input = json_decode($raw === false ? '' : $raw, true);
    if (!is_array($input)) {
        publicReservationRespond(400, ['message' => 'Invalid request.']);
    }
    return $input;
}

function publicReservationAvailability(PDO $pdo, DateTimeImmutable $reservationDate, int $partySize, int $duration): array
{
    ensureReservationDayBlocksTable($pdo);
    $nextDate = $reservationDate->modify('+1 day');

    $blockedStmt = $pdo->prepare("
        SELECT block_date
        FROM reservation_day_blocks
        WHERE block_date IN (:reservation_date, :next_date)
    ");
    $blockedStmt->execute([
        ':reservation_date' => $reservationDate->format('Y-m-d'),
        ':next_date' => $nextDate->format('Y-m-d'),
    ]);
    $blockedDates = array_fill_keys(
        array_map('strval', $blockedStmt->fetchAll(PDO::FETCH_COLUMN)),
        true
    );
    $blockedStmt->closeCursor();

    $tablesStmt = $pdo->query("
        SELECT table_id, table_number, table_name, capacity
        FROM restaurant_tables
        WHERE is_active = 1
        ORDER BY capacity ASC, table_number ASC, table_id ASC
    ");
    $tables = $tablesStmt->fetchAll();
    $tablesStmt->closeCursor();
    if ($tables === []) {
        return [];
    }

    $busyStmt = $pdo->prepare("
        SELECT rt.table_id, r.start_at, r.end_at
        FROM reservation_tables rt
        INNER JOIN reservations r ON r.reservation_id = rt.reservation_id
        LEFT JOIN reservation_statuses rs ON rs.status_id = r.status_id
        WHERE r.start_at < :window_end
          AND r.end_at > :window_start
          AND LOWER(COALESCE(rs.status_name, '')) NOT IN ('cancelled', 'canceled', 'no-show', 'no show')
    ");
    $busyStmt->execute([
        ':window_start' => $reservationDate->format('Y-m-d') . ' 11:00:00',
        ':window_end' => $nextDate->format('Y-m-d') . ' 02:00:00',
    ]);
    $busyReservations = [];
    foreach ($busyStmt->fetchAll() as $busy) {
        $busyReservations[(int) $busy['table_id']][] = [
            'start_at' => (string) $busy['start_at'],
            'end_at' => (string) $busy['end_at'],
        ];
    }
    $busyStmt->closeCursor();

    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
    $slots = [];
    for ($minutes = 660; $minutes <= 1500; $minutes += 30) {
        $endMinutes = $minutes + $duration;
        if ($endMinutes > 1560) {
            continue;
        }

        $dayOffset = intdiv($minutes, 1440);
        $startDate = $reservationDate->modify('+' . $dayOffset . ' days');
        if (isset($blockedDates[$startDate->format('Y-m-d')])) {
            continue;
        }

        $minuteOfDay = $minutes % 1440;
        $time = sprintf('%02d:%02d', intdiv($minuteOfDay, 60), $minuteOfDay % 60);
        $startAt = $startDate->format('Y-m-d') . ' ' . $time . ':00';
        if (new DateTimeImmutable($startAt, new DateTimeZone('Asia/Manila')) <= $now) {
            continue;
        }
        $endDate = $reservationDate->modify('+' . intdiv($endMinutes, 1440) . ' days');
        $endAt = $endDate->format('Y-m-d') . ' '
            . sprintf('%02d:%02d:00', intdiv($endMinutes % 1440, 60), $endMinutes % 60);

        $availableTables = [];
        foreach ($tables as $table) {
            if ((int) $table['capacity'] < $partySize) {
                continue;
            }
            $hasConflict = false;
            foreach ($busyReservations[(int) $table['table_id']] ?? [] as $busy) {
                if ($busy['start_at'] < $endAt && $busy['end_at'] > $startAt) {
                    $hasConflict = true;
                    break;
                }
            }
            if ($hasConflict) {
                continue;
            }
            $label = 'Table ' . (string) $table['table_number'];
            $tableName = trim((string) ($table['table_name'] ?? ''));
            if ($tableName !== '') {
                $label .= ' - ' . $tableName;
            }
            $availableTables[] = [
                'id' => (int) $table['table_id'],
                'label' => $label,
                'capacity' => (int) $table['capacity'],
            ];
        }
        if ($availableTables === []) {
            continue;
        }

        $label = (new DateTimeImmutable($startAt, new DateTimeZone('Asia/Manila')))->format('g:i A');
        if ($dayOffset > 0) {
            $label .= ' (+1 day)';
        }
        $slots[] = [
            'time' => $time,
            'day_offset' => $dayOffset,
            'label' => $label,
            'tables' => $availableTables,
        ];
    }
    return $slots;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    publicReservationRespond(405, ['message' => 'Method not allowed.']);
}
$csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if ($csrfToken === '' || !hash_equals((string) $_SESSION['csrf'], $csrfToken)) {
    publicReservationRespond(403, ['message' => 'Your session expired. Refresh the page and try again.']);
}

$input = publicReservationInput();
$action = (string) ($input['action'] ?? '');
if (!in_array($action, ['send_code', 'verify_code', 'availability', 'create_reservation'], true)) {
    publicReservationRespond(400, ['message' => 'Invalid reservation action.']);
}

if ($action === 'send_code') {
    $email = trim((string) ($input['email'] ?? ''));
    if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        publicReservationRespond(422, ['message' => 'Enter a valid email address.']);
    }
    $now = time();
    $sentAt = (int) ($_SESSION['public_reservation_code_sent_at'] ?? 0);
    if ($sentAt > 0 && $now - $sentAt < 60) {
        publicReservationRespond(429, ['message' => 'Please wait a minute before requesting another code.']);
    }
    $history = array_values(array_filter(
        (array) ($_SESSION['public_reservation_code_history'] ?? []),
        static fn($timestamp): bool => is_int($timestamp) && $now - $timestamp < 3600
    ));
    if (count($history) >= 5) {
        publicReservationRespond(429, ['message' => 'Too many codes requested. Please try again in an hour.']);
    }

    try {
        $mail = publicReservationMailer();
        $mail->addAddress($email);
        $mail->Subject = 'Your Nooma reservation verification code';
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $mail->isHTML(true);
        $mail->Body = '<p>Your reservation verification code is:</p><p style="font-size:28px;font-weight:bold;letter-spacing:6px">'
            . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</p><p>This code expires in 10 minutes.</p>';
        $mail->AltBody = "Your Nooma reservation verification code is: {$code}\nThis code expires in 10 minutes.";
        $mail->send();
    } catch (Throwable $error) {
        error_log('Reservation verification email failed: ' . $error->getMessage());
        publicReservationRespond(502, ['message' => 'We could not send the verification code. Check the email address or try again later.']);
    }

    $_SESSION['public_reservation_code_sent_at'] = $now;
    $_SESSION['public_reservation_code_history'] = array_merge($history, [$now]);
    $_SESSION['public_reservation_challenge'] = [
        'email' => $email,
        'hash' => hash('sha256', $code),
        'expires_at' => $now + 600,
        'attempts' => 0,
    ];
    unset($_SESSION['public_reservation_verified_email'], $_SESSION['public_reservation_verified_at']);
    publicReservationRespond(200, ['message' => 'A verification code has been sent to your email.']);
}

if ($action === 'verify_code') {
    $code = trim((string) ($input['code'] ?? ''));
    $challenge = $_SESSION['public_reservation_challenge'] ?? null;
    if (
        !is_array($challenge) ||
        (int) ($challenge['expires_at'] ?? 0) < time() ||
        !preg_match('/^\d{6}$/', $code)
    ) {
        unset($_SESSION['public_reservation_challenge']);
        publicReservationRespond(422, ['message' => 'That code has expired. Request a new one and try again.']);
    }
    if ((int) ($challenge['attempts'] ?? 0) >= 5) {
        unset($_SESSION['public_reservation_challenge']);
        publicReservationRespond(429, ['message' => 'Too many incorrect attempts. Request a new code.']);
    }
    if (!hash_equals((string) $challenge['hash'], hash('sha256', $code))) {
        $_SESSION['public_reservation_challenge']['attempts'] = (int) $challenge['attempts'] + 1;
        publicReservationRespond(422, ['message' => 'The code is incorrect. Check it and try again.']);
    }
    $_SESSION['public_reservation_verified_email'] = (string) $challenge['email'];
    $_SESSION['public_reservation_verified_at'] = time();
    unset($_SESSION['public_reservation_challenge']);
    publicReservationRespond(200, ['message' => 'Email verified.']);
}

if ($action === 'availability') {
    $partySize = filter_var($input['party_size'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 200],
    ]);
    $duration = filter_var($input['duration_minutes'] ?? null, FILTER_VALIDATE_INT);
    $date = trim((string) ($input['reservation_date'] ?? ''));
    $reservationDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Manila'));
    if ($partySize === false || !in_array($duration, [60, 90, 120, 180], true)) {
        publicReservationRespond(422, ['message' => 'Choose a valid guest count and reservation duration.']);
    }
    if (!$reservationDate || $reservationDate->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
        publicReservationRespond(422, ['message' => 'Choose a valid reservation date that is not in the past.']);
    }
    try {
        publicReservationRespond(200, [
            'slots' => publicReservationAvailability(db(), $reservationDate, $partySize, $duration),
        ]);
    } catch (Throwable $error) {
        error_log('Public reservation availability lookup failed: ' . $error->getMessage());
        publicReservationRespond(500, ['message' => 'We could not load availability. Please try again.']);
    }
}

$verifiedEmail = (string) ($_SESSION['public_reservation_verified_email'] ?? '');
$verifiedAt = (int) ($_SESSION['public_reservation_verified_at'] ?? 0);
if ($verifiedEmail === '' || $verifiedAt < time() - 1800) {
    unset($_SESSION['public_reservation_verified_email'], $_SESSION['public_reservation_verified_at']);
    publicReservationRespond(403, ['message' => 'Verify your email before sending the reservation request.']);
}

$email = trim((string) ($input['email'] ?? ''));
if (
    filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
    !hash_equals(strtolower($verifiedEmail), strtolower($email))
) {
    publicReservationRespond(403, ['message' => 'The verified email changed. Request a new verification code.']);
}
$customerName = trim((string) ($input['customer_name'] ?? ''));
$phone = trim((string) ($input['phone_number'] ?? ''));
$occasion = trim((string) ($input['occasion'] ?? ''));
$specialRequests = trim((string) ($input['special_requests'] ?? ''));
$partySize = filter_var($input['party_size'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 200],
]);
$date = trim((string) ($input['reservation_date'] ?? ''));
$time = trim((string) ($input['start_time'] ?? ''));
$dayOffset = filter_var($input['start_day_offset'] ?? null, FILTER_VALIDATE_INT);
$duration = filter_var($input['duration_minutes'] ?? null, FILTER_VALIDATE_INT);
$tableId = filter_var($input['table_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($customerName === '' || mb_strlen($customerName) > 150) {
    publicReservationRespond(422, ['message' => 'Enter your name (up to 150 characters).']);
}
if ($phone !== '' && mb_strlen($phone) > 40) {
    publicReservationRespond(422, ['message' => 'Phone number must be 40 characters or fewer.']);
}
if ($partySize === false || $tableId === false) {
    publicReservationRespond(422, ['message' => 'Choose a valid guest count and available table.']);
}
if ($occasion !== '' && mb_strlen($occasion) > 150) {
    publicReservationRespond(422, ['message' => 'Occasion must be 150 characters or fewer.']);
}
if ($specialRequests !== '' && mb_strlen($specialRequests) > 500) {
    publicReservationRespond(422, ['message' => 'Special requests must be 500 characters or fewer.']);
}
$reservationDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Manila'));
if (!$reservationDate || $reservationDate->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
    publicReservationRespond(422, ['message' => 'Choose a valid reservation date that is not in the past.']);
}
if (
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) ||
    !in_array($dayOffset, [0, 1], true) ||
    !in_array($duration, [60, 90, 120, 180], true)
) {
    publicReservationRespond(422, ['message' => 'Choose a valid reservation time and duration.']);
}
$elapsedStart = ((int) substr($time, 0, 2) * 60) + (int) substr($time, 3, 2) + ($dayOffset * 1440);
$elapsedEnd = $elapsedStart + $duration;
if ($elapsedStart < 660 || $elapsedStart >= 1560 || $elapsedEnd > 1560) {
    publicReservationRespond(422, ['message' => 'Reservation times must be between 11:00 AM and 2:00 AM.']);
}
$startDate = $reservationDate->modify('+' . $dayOffset . ' days');
$startAt = $startDate->format('Y-m-d') . ' ' . $time . ':00';
$currentTime = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
if (new DateTimeImmutable($startAt, new DateTimeZone('Asia/Manila')) <= $currentTime) {
    publicReservationRespond(422, ['message' => 'Choose a reservation time that has not passed.']);
}
$endDate = $reservationDate->modify('+' . intdiv($elapsedEnd, 1440) . ' days');
$endAt = $endDate->format('Y-m-d') . ' '
    . sprintf('%02d:%02d:00', intdiv($elapsedEnd % 1440, 60), $elapsedEnd % 60);

try {
    $pdo = db();
    ensureReservationDayBlocksTable($pdo);
    $blockedStmt = $pdo->prepare('SELECT block_date FROM reservation_day_blocks WHERE block_date = :date LIMIT 1');
    $blockedStmt->execute([':date' => $startDate->format('Y-m-d')]);
    $isBlocked = $blockedStmt->fetchColumn() !== false;
    $blockedStmt->closeCursor();
    if ($isBlocked) {
        throw new RuntimeException('Reservations are unavailable on that date.');
    }

    $tableStmt = $pdo->prepare("
        SELECT table_id, table_number, table_name, capacity
        FROM restaurant_tables
        WHERE table_id = :table_id AND is_active = 1
        LIMIT 1
    ");
    $tableStmt->execute([':table_id' => $tableId]);
    $table = $tableStmt->fetch();
    $tableStmt->closeCursor();
    if (!$table) {
        throw new RuntimeException('That table is no longer available.');
    }
    if ((int) $table['capacity'] < $partySize) {
        throw new RuntimeException('The guest count exceeds the selected table capacity.');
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
        throw new RuntimeException('That table was just reserved for the selected time. Choose another option.');
    }

    $tableLabel = 'Table ' . (string) $table['table_number'];
    $tableName = trim((string) ($table['table_name'] ?? ''));
    if ($tableName !== '') {
        $tableLabel .= ' - ' . $tableName;
    }
    $startDisplay = (new DateTimeImmutable($startAt, new DateTimeZone('Asia/Manila')))->format('l, F j, Y g:i A');
    $endDisplay = (new DateTimeImmutable($endAt, new DateTimeZone('Asia/Manila')))->format('g:i A');
    $dispatchDetails = [
        'email' => $verifiedEmail,
        'name' => $customerName,
        'phone' => $phone,
        'party_size' => (int) $partySize,
        'start_at' => $startAt,
        'end_at' => $endAt,
        'table_id' => (int) $table['table_id'],
        'table' => $tableLabel,
        'table_capacity' => (int) $table['capacity'],
        'occasion' => $occasion,
        'special_requests' => $specialRequests,
    ];
    $dispatchJson = json_encode($dispatchDetails, JSON_UNESCAPED_SLASHES);
    if ($dispatchJson === false) {
        throw new RuntimeException('Unable to prepare reservation request.');
    }
    $fingerprint = hash('sha256', $dispatchJson);
    $dispatch = $_SESSION['public_reservation_email_dispatch'] ?? null;
    if (is_array($dispatch) && !hash_equals((string) ($dispatch['fingerprint'] ?? ''), $fingerprint)) {
        throw new RuntimeException('A request is already being emailed for this verification. Request a new code before changing its details.');
    }
    if (!is_array($dispatch)) {
        $reference = 'REQ-' . $reservationDate->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $token = publicReservationConfirmationToken($dispatchDetails + [
            'reference' => $reference,
            'start_display' => $startDisplay,
            'end_display' => $endDisplay,
            'expires_at' => time() + 172800,
        ]);
        $confirmUrl = publicReservationConfirmationUrl($token);
        $dispatch = [
            'fingerprint' => $fingerprint,
            'reference' => $reference,
            'token' => $token,
            'confirm_url' => $confirmUrl,
            'admin_sent' => false,
            'customer_sent' => false,
        ];
        $_SESSION['public_reservation_email_dispatch'] = $dispatch;
    }
    $reference = (string) $dispatch['reference'];
    $confirmUrl = (string) $dispatch['confirm_url'];
    $details = [
        'Reference' => $reference,
        'Name' => $customerName,
        'Email' => $verifiedEmail,
        'Phone' => $phone !== '' ? $phone : 'Not provided',
        'Guests' => (string) $partySize,
        'Date and time' => $startDisplay . ' - ' . $endDisplay,
        'Table' => $tableLabel . ' (' . (int) $table['capacity'] . ' seats)',
        'Occasion' => $occasion !== '' ? $occasion : 'Not provided',
        'Special requests' => $specialRequests !== '' ? $specialRequests : 'None',
    ];
    $adminEmail = trim(publicReservationEnv('MAIL_TO'));
    if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
        throw new RuntimeException('Set MAIL_TO to the restaurant admin email in .env.');
    }
    $rows = implode('', array_map(
        static fn(string $label, string $value): string => '<tr><th style="padding:6px;text-align:left">'
            . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</th><td style="padding:6px">'
            . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td></tr>',
        array_keys($details),
        array_values($details)
    ));
    $textDetails = implode("\n", array_map(
        static fn(string $label, string $value): string => $label . ': ' . $value,
        array_keys($details),
        array_values($details)
    ));

    if (empty($dispatch['admin_sent'])) {
        $adminMail = publicReservationMailer();
        $adminMail->addAddress($adminEmail);
        $adminMail->Subject = 'Reservation request ' . $reference;
        $adminMail->isHTML(true);
        $adminMail->Body = '<h2>New reservation request</h2><table>' . $rows . '</table>'
            . '<p><a href="' . htmlspecialchars($confirmUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '">Review and confirm or decline this request</a></p><p>The link expires in 48 hours. This request is not saved in the database.</p>';
        $adminMail->AltBody = "New reservation request\n\n{$textDetails}\n\nReview and confirm or decline: {$confirmUrl}\n"
            . 'The link expires in 48 hours. The request is not saved in the database.';
        $adminMail->send();
        $_SESSION['public_reservation_email_dispatch']['admin_sent'] = true;
        $dispatch['admin_sent'] = true;
    }

    if (empty($dispatch['customer_sent'])) {
        $customerMail = publicReservationMailer();
        $customerMail->addAddress($verifiedEmail);
        $customerMail->Subject = 'Reservation request received ' . $reference;
        $customerMail->isHTML(true);
        $customerMail->Body = '<h2>We received your reservation request</h2><table>' . $rows . '</table>'
            . '<p>Your request is awaiting restaurant confirmation. This is not a confirmed booking.</p>';
        $customerMail->AltBody = "We received your request. It is not confirmed yet.\n\n{$textDetails}";
        $customerMail->send();
        $_SESSION['public_reservation_email_dispatch']['customer_sent'] = true;
    }

    unset(
        $_SESSION['public_reservation_verified_email'],
        $_SESSION['public_reservation_verified_at'],
        $_SESSION['public_reservation_email_dispatch']
    );
    publicReservationRespond(200, [
        'message' => 'Your reservation request was emailed to the restaurant. A receipt was sent to your email.',
        'reservation_code' => $reference,
    ]);
} catch (RuntimeException $error) {
    publicReservationRespond(422, ['message' => $error->getMessage()]);
} catch (Throwable $error) {
    error_log('Public reservation request failed: ' . $error->getMessage());
    publicReservationRespond(502, ['message' => 'We could not email your reservation request. Please try again.']);
}
