<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ../../index.php#calendar');
    exit;
}

require_once dirname(__DIR__, 2) . '/check_session.php';

header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('Asia/Manila');
$calendarToday = new DateTimeImmutable('today');
?>
<header class="task-monitoring-topbar">
    <div class="task-monitoring-heading">
        <h1>Calendar</h1>
        <p><?php echo $calendarToday->format('l, F j, Y'); ?></p>
    </div>
    <div class="task-monitoring-topbar-actions">
        <button
            class="task-monitoring-icon-button"
            type="button"
            aria-label="Notifications"
            data-prototype-action="Notifications"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path>
            </svg>
            <span class="task-monitoring-notification-dot" aria-hidden="true"></span>
        </button>
        <span class="task-monitoring-user-avatar" role="img" aria-label="User profile: <?php echo $appDisplayName; ?>" title="<?php echo $appDisplayName; ?>"><?php echo $appInitials; ?></span>
    </div>
</header>

<div
    class="calendar-layout"
    id="calendarSummaryContainer"
    data-module-component
    data-selected-date="<?php echo $calendarToday->format('Y-m-d'); ?>"
    aria-busy="true"
>
    <section class="calendar-month" aria-label="Monthly calendar">
        <header class="calendar-toolbar">
            <div class="calendar-pickers">
                <select id="calendarMonth" aria-label="Month">
                    <?php for ($month = 1; $month <= 12; $month++) {
                        $monthDate = $calendarToday->setDate((int)$calendarToday->format('Y'), $month, 1);
                    ?>
                        <option
                            value="<?php echo $monthDate->format('m'); ?>"
                            <?php echo $monthDate->format('m') === $calendarToday->format('m') ? 'selected' : ''; ?>
                        ><?php echo $monthDate->format('F'); ?></option>
                    <?php } ?>
                </select>
                <select id="calendarYear" aria-label="Year"></select>
            </div>
            <div class="calendar-navigation">
                <button
                    type="button"
                    class="calendar-today"
                    data-calendar-go="<?php echo $calendarToday->format('Y-m-d'); ?>"
                >Today</button>
                <button
                    type="button"
                    aria-label="Previous month"
                    data-calendar-step="-1"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 6-6 6 6 6"></path>
                    </svg>
                </button>
                <button
                    type="button"
                    aria-label="Next month"
                    data-calendar-step="1"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 6 6 6-6 6"></path>
                    </svg>
                </button>
            </div>
        </header>

        <div class="calendar-weekdays" aria-hidden="true">
            <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $calendarWeekday) { ?>
                <span><?php echo $calendarWeekday; ?></span>
            <?php } ?>
        </div>
        <div id="calendarDays"></div>
        <div class="calendar-days calendar-skeleton-grid" aria-hidden="true">
            <?php for ($cell = 0; $cell < 42; $cell++) { ?>
                <span></span>
            <?php } ?>
        </div>
        <div class="app-module-error" id="calendarError" role="alert" hidden>
            <p>Couldn’t load your calendar.</p>
            <button class="task-monitoring-secondary-button" id="btnCalendarRetry" type="button">Try again</button>
        </div>
        <footer class="calendar-legend">
            <?php foreach (['Pending', 'Ongoing', 'Complete', 'Late'] as $calendarLabel) { ?>
                <span data-calendar-status="<?php echo strtolower($calendarLabel); ?>"><?php echo $calendarLabel; ?></span>
            <?php } ?>
        </footer>
    </section>

    <aside class="calendar-agenda" aria-labelledby="calendarAgendaTitle">
        <header class="calendar-agenda-heading" aria-live="polite" aria-atomic="true">
            <p id="calendarWeekday"></p>
            <h2 id="calendarAgendaTitle"></h2>
            <p id="calendarAgendaCount"></p>
        </header>
        <button type="button" class="task-monitoring-primary-button" id="btnCalendarAdd">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"></path>
            </svg>
            Add Task
        </button>

        <div class="calendar-empty" id="calendarEmpty" hidden>
            <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="6" y="10" width="36" height="32" rx="6"></rect>
                <path d="M15 6v8M33 6v8M6 20h36m-24 10 4 4 8-8"></path>
            </svg>
            <p>No tasks due this day</p>
        </div>
        <div id="calendarTasks"></div>
        <div class="calendar-skeleton-agenda" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
            <span></span>
        </div>
    </aside>
</div>
<p class="task-monitoring-visually-hidden" id="calendarLoading" role="status"></p>
