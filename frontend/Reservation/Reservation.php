
<?php
require_once __DIR__ . '/../../backend/Reservation/Reservation.php';

$currentRole = strtolower(trim((string) ($currentUser['role'] ?? '')));
$canManageDayBlocks = in_array($currentRole, ['admin', 'manager'], true);

$reservationJsPath = __DIR__ . '/../js/Reservation.js';
$reservationJsVersion = file_exists($reservationJsPath)
    ? (string) filemtime($reservationJsPath)
    : (string) time();

$firstDaySunday = (int) $monthDate->format('w');
$monthYear = e($monthDate->format('F Y'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservations Calendar | NOOMA</title>
    <link rel="icon" type="image/png" href="<?= e(url('/frontend/public/assets/image.png')) ?>">

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="../css/Reservation.css">
</head>

<body class="min-h-screen text-slate-900">

<div class="flex min-h-screen">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="page-layout flex min-w-0 flex-1 flex-col lg:ml-64">

        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <main class="flex-1 p-4 md:p-6">

            <!-- PAGE HEADER -->
            <div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-center">

                <div>
                    <h1 class="text-2xl font-bold text-slate-900">
                        Reservations Calendar
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Manage bookings with live MySQL database sync.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">

                    <!-- MONTH AND YEAR -->
                    <div class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800">
                        <i class="fa-regular fa-calendar text-slate-500"></i>
                        <?= e($monthDate->format('F Y')) ?>
                    </div>

                    <!-- MONTH NAVIGATION -->
                    <div class="flex overflow-hidden rounded-lg border border-slate-300 bg-white">

                        <a href="?month=<?= e($previousMonth) ?>"
                        class="flex h-10 w-10 items-center justify-center text-slate-700 transition hover:bg-slate-100"
                        aria-label="Previous month">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </a>

                        <div class="w-px bg-slate-200"></div>

                        <a href="?month=<?= e($nextMonthLink) ?>"
                        class="flex h-10 w-10 items-center justify-center text-slate-700 transition hover:bg-slate-100"
                        aria-label="Next month">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </a>

                    </div>

                </div>

            </div>

            <!-- CALENDAR AND BOOKINGS -->
            <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)]">

                <!-- CALENDAR GRID -->
                <section class="min-w-0 rounded-xl border border-slate-300 bg-white p-3 md:p-4">

                    <div class="mb-4">
                        <h2 class="text-base font-semibold text-slate-900">
                            Calendar Grid
                        </h2>
                    </div>

                    <div class="grid grid-cols-7 gap-1 sm:gap-1.5">

                        <!-- WEEKDAYS: SUNDAY FIRST -->
                        <?php foreach (
                            ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
                            as $weekday
                        ): ?>
                            <div class="py-2 text-center text-xs font-medium text-slate-400 sm:text-sm">
                                <?= e($weekday) ?>
                            </div>
                        <?php endforeach; ?>

                        <!-- EMPTY DAYS BEFORE MONTH START -->
                        <?php for ($i = 0; $i < $firstDaySunday; $i++): ?>
                            <div class="calendar-empty"></div>
                        <?php endfor; ?>

                        <!-- MONTH DAYS -->
                        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>

                            <?php
                            $dateKey = $monthDate->format('Y-m-')
                                . str_pad((string) $day, 2, '0', STR_PAD_LEFT);

                            $events = $calendarEvents[$dateKey] ?? [];

                            $isToday = $dateKey === $today;
                            $isPastDate = $dateKey < $today;
                            $isBlockedDate = isset($blockedDateLookup[$dateKey]);
                            $isInitial = $dateKey === $initialDate;
                            ?>

                            <button
                                type="button"
                                data-calendar-date="<?= e($dateKey) ?>"
                                class="calendar-day <?= $isToday ? 'today' : '' ?> <?= $isBlockedDate ? 'day-blocked' : '' ?> <?= $isInitial ? 'selected' : '' ?>">

                                <!-- DAY NUMBER -->
                                <div class="flex items-center justify-between">
                                    <span class="day-number">
                                        <?= $day ?>
                                    </span>

                                    <?php if (count($events) > 0): ?>
                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    <?php endif; ?>
                                </div>

                                <!-- BOOKING COUNT -->
                                <?php if (count($events) > 0): ?>
                                    <span class="booking-count">
                                        <?= count($events) ?>
                                        <?= count($events) === 1 ? 'booking' : 'bookings' ?>
                                    </span>
                                <?php endif; ?>

                                <!-- AVAILABILITY -->
                                <span class="availability-label mt-auto">
                                    <?= $isPastDate ? 'Past date' : ($isBlockedDate ? 'Blocked' : 'Available') ?>
                                </span>

                            </button>

                        <?php endfor; ?>

                    </div>

                </section>

                <!-- DAILY BOOKINGS PANEL -->
                <aside class="flex min-h-[400px] flex-col rounded-xl border border-slate-300 bg-white sm:min-h-[500px]">

                    <!-- PANEL HEADER -->
                    <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between lg:flex-col lg:items-stretch 2xl:flex-row 2xl:items-center">

                       <div class="flex min-w-0 items-center gap-3">
                            <i class="fa-regular fa-calendar-check text-slate-700"></i>

                            <button
                                type="button"
                                id="selectedDateLabel"
                                data-date="<?= e($initialDate) ?>"
                                title="Show bookings for this date"
                                class="truncate text-left text-sm font-semibold text-slate-900 underline-offset-4 hover:text-slate-600 hover:underline">
                                Bookings for <?= e($initialDate) ?>
                            </button>
                        </div>
                       <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                type="button"
                                id="asideAddReservationBtn"
                                data-date="<?= e($initialDate) ?>"
                                <?= $initialDate < $today || isset($blockedDateLookup[$initialDate]) ? 'disabled title="Reservations cannot be added for this date"' : '' ?>
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold text-white <?= $initialDate < $today || isset($blockedDateLookup[$initialDate]) ? 'cursor-not-allowed bg-slate-400' : 'bg-slate-900 hover:bg-slate-800' ?>">
                                <i class="fa-solid fa-plus"></i>
                                Add Reservation
                            </button>

                            <?php if ($canManageDayBlocks): ?>
                                <?php $initialDateIsBlocked = isset($blockedDateLookup[$initialDate]); ?>
                                <form
                                    id="dayBlockForm"
                                    method="POST"
                                    action="../../backend/Reservation/ReservationDayBlock.php">
                                    <input type="hidden" name="_csrf" value="<?= e((string) ($_SESSION['csrf'] ?? '')) ?>">
                                    <input type="hidden" id="dayBlockDate" name="block_date" value="<?= e($initialDate) ?>">
                                    <input type="hidden" id="dayBlockAction" name="action" value="<?= $initialDateIsBlocked ? 'unblock' : 'block' ?>">
                                    <button
                                        type="submit"
                                        id="toggleDayBlockBtn"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 <?= $initialDateIsBlocked ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' ?>"
                                        <?= $initialDate < $today && !$initialDateIsBlocked ? 'disabled title="Past dates are already unavailable"' : '' ?>>
                                        <?= $initialDateIsBlocked ? 'Unblock day' : 'Block day' ?>
                                    </button>
                                </form>
                            <?php endif; ?>

                        </div>

                    </div>

                    <!-- BOOKINGS -->
                    <div id="dailyReservationList"
                         class="flex flex-1 flex-col gap-3 overflow-y-auto p-4">

                        <div class="flex flex-1 flex-col items-center justify-center py-16 text-center">

                            <i class="fa-regular fa-user mb-3 text-3xl text-slate-300"></i>

                            <p class="text-sm text-slate-400">
                                No bookings on this date
                            </p>

                        </div>

                    </div>

                </aside>

            </div>

        </main>
        <?php require_once __DIR__ . '/ReservationModal.php'; ?>
        <?php require_once __DIR__ . '/EditReservationModal.php'; ?>
        <?php require_once __DIR__ . '/DeleteReservationModal.php'; ?>
        <?php require_once __DIR__ . '/../includes/footer.php'; ?>

    </div>

</div>

<!-- PHP DATA FOR JAVASCRIPT -->
<script>
    window.reservationCalendarData = {
        events: <?= $calendarJson ?>,
        blockedDates: <?= $blockedDatesJson ?>,
        initialDate: <?= json_encode($initialDate) ?>,
        today: <?= json_encode($today) ?>,
        activeTableCount: <?= json_encode(count($availableTables)) ?>
    };
</script>

<script src="<?= e(url('/frontend/js/Reservation.js')) ?>?v=<?= e($reservationJsVersion) ?>" defer></script>

<div
    id="reservationDetailsModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="reservationDetailsTitle">
    <section class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white shadow-xl">
        <header class="flex items-center justify-between border-b border-slate-100 p-5">
            <h2 id="reservationDetailsTitle" class="text-lg font-bold text-slate-900">
                Reservation details
            </h2>
            <button
                type="button"
                id="closeReservationModal"
                class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                aria-label="Close reservation details">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </header>
        <div id="reservationDetailsContent" class="flex flex-col gap-5 p-5"></div>
    </section>
</div>

<div
    id="blockDayConfirmModal"
    class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/60 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="blockDayConfirmTitle"
    aria-describedby="blockDayConfirmMessage">
    <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700">
                <i class="fa-solid fa-calendar-xmark"></i>
            </div>
            <div class="min-w-0 flex-1">
                <h2 id="blockDayConfirmTitle" class="text-lg font-bold text-slate-900">
                    Block reservations for this day?
                </h2>
                <p id="blockDayConfirmMessage" class="mt-2 text-sm leading-6 text-slate-600">
                    New reservations will be stopped for
                    <span id="blockDayConfirmDate" class="font-semibold text-slate-800"></span>.
                    Existing bookings will remain unchanged.
                </p>
            </div>
            <button
                type="button"
                id="closeBlockDayConfirmModal"
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                aria-label="Close confirmation">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <button
                type="button"
                id="cancelBlockDayConfirm"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Cancel
            </button>
            <button
                type="button"
                id="confirmBlockDay"
                class="rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-800">
                Block day
            </button>
        </div>
    </section>
</div>

</body>
</html>
