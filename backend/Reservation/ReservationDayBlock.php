<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/conn.php';
require_once __DIR__ . '/ReservationDayBlockStorage.php';

$currentUser = auth();
$redirectUrl = url('/frontend/Reservation/Reservation.php');
$blockDate = trim((string) ($_POST['block_date'] ?? ''));
$redirectDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $blockDate)
    ? '?date=' . urlencode($blockDate)
    : '';

if ($currentUser === null) {
    header('Location: ' . url('/'));
    exit;
}

$currentRole = strtolower(trim((string) ($currentUser['role'] ?? '')));
if (!in_array($currentRole, ['admin', 'manager'], true)) {
    $_SESSION['flash_error'] = 'You do not have permission to block reservation days.';
    header('Location: ' . $redirectUrl . $redirectDate);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

$submittedCsrf = (string) ($_POST['_csrf'] ?? '');
$sessionCsrf = (string) ($_SESSION['csrf'] ?? '');
if ($sessionCsrf === '' || $submittedCsrf === '' || !hash_equals($sessionCsrf, $submittedCsrf)) {
    $_SESSION['flash_error'] = 'Invalid security token. Please refresh and try again.';
    header('Location: ' . $redirectUrl . $redirectDate);
    exit;
}

$dateObject = DateTime::createFromFormat('!Y-m-d', $blockDate);
if (!$dateObject || $dateObject->format('Y-m-d') !== $blockDate) {
    $_SESSION['flash_error'] = 'Please select a valid calendar day.';
    header('Location: ' . $redirectUrl);
    exit;
}

$action = trim((string) ($_POST['action'] ?? ''));
if (!in_array($action, ['block', 'unblock'], true)) {
    $_SESSION['flash_error'] = 'Invalid reservation day action.';
    header('Location: ' . $redirectUrl . $redirectDate);
    exit;
}

if ($action === 'block' && $blockDate < date('Y-m-d')) {
    $_SESSION['flash_error'] = 'Past days cannot be blocked because they are already unavailable for reservations.';
    header('Location: ' . $redirectUrl . $redirectDate);
    exit;
}

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    ensureReservationDayBlocksTable($pdo);

    if ($action === 'block') {
        $stmt = $pdo->prepare("
            INSERT INTO reservation_day_blocks (block_date)
            VALUES (:block_date)
            ON DUPLICATE KEY UPDATE block_date = VALUES(block_date)
        ");
        $stmt->execute([':block_date' => $blockDate]);
        $_SESSION['flash_success'] = "Reservations are now blocked for {$blockDate}. Existing bookings are unchanged.";
    } else {
        $stmt = $pdo->prepare("
            DELETE FROM reservation_day_blocks
            WHERE block_date = :block_date
        ");
        $stmt->execute([':block_date' => $blockDate]);
        $_SESSION['flash_success'] = "Reservations are now allowed for {$blockDate}.";
    }
} catch (PDOException $exception) {
    error_log('Failed to update reservation day block: ' . $exception->getMessage());
    $_SESSION['flash_error'] = 'Failed to update reservation availability. Please try again.';
}

header('Location: ' . $redirectUrl . $redirectDate);
exit;
