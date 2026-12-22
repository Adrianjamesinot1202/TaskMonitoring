<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';

header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('Asia/Manila');

$calendarToday = new DateTimeImmutable('today');
$calendarStatuses = [
    'pending' => 'Pending',
    'ongoing' => 'Ongoing',
    'complete' => 'Complete',
    'late' => 'Late',
];
$calendarTasks = [];
$conn = null;

try {
    $calendarDate = sanitize_input($_POST['SelectedDate'] ?? $calendarToday->format('Y-m-d'));
    if (!is_string($calendarDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $calendarDate)) {
        throw new AppValidationException('Choose a valid calendar date.');
    }

    $calendarSelected = DateTimeImmutable::createFromFormat('!Y-m-d', $calendarDate);
    if (!$calendarSelected || $calendarSelected->format('Y-m-d') !== $calendarDate || $calendarSelected->format('Y') === '0000') {
        throw new AppValidationException('Choose a valid calendar date.');
    }

    $calendarFirst = $calendarSelected->modify('first day of this month');
    $calendarLast = $calendarSelected->modify('last day of this month');
    $calendarStart = $calendarFirst->modify('-' . $calendarFirst->format('w') . ' days');
    $calendarEnd = $calendarLast->modify('+' . (6 - (int)$calendarLast->format('w')) . ' days');

    $conn = task_monitoring_database_connection();
    $stmt = $conn->prepare("
        SELECT id, title, description, status, due_date, category, priority
        FROM public.dbtasks
        WHERE user_id = ? AND project_id IS NULL
          AND due_date BETWEEN ? AND ?
        ORDER BY due_date, (status = 'COMPLETED'), sort_order, id
    ");
    $stmt->execute([
        $taskMonitoringUserID,
        $calendarFirst->format('Y-m-d'),
        $calendarLast->format('Y-m-d'),
    ]);

    while ($calendarTask = $stmt->fetch()) {
        $calendarDue = $calendarTask['due_date'];
        $calendarTask['display_status'] = $calendarTask['status'] === 'COMPLETED'
            ? 'complete'
            : ($calendarDue < $calendarToday->format('Y-m-d') ? 'late' : strtolower($calendarTask['status']));
        $calendarTasks[$calendarDue][] = $calendarTask;
    }
} catch (Throwable $e) {
    http_response_code($e instanceof AppValidationException ? 422 : 500);
    app_handle_exception($e, $conn);
}

?>
<div class="calendar-days" role="group" aria-label="Choose a due date">
    <?php for ($day = $calendarStart; $day <= $calendarEnd; $day = $day->modify('+1 day')) {
        if ($day < $calendarFirst || $day > $calendarLast) { ?>
            <span class="calendar-outside" aria-hidden="true"><?php echo $day->format('j'); ?></span>
            <?php continue;
        }

        $calendarKey = $day->format('Y-m-d');
        $calendarDayTasks = $calendarTasks[$calendarKey] ?? [];
        $calendarCount = count($calendarDayTasks);
        $calendarLabel = $day->format('l, F j, Y') . ', ' . $calendarCount . ($calendarCount === 1 ? ' task' : ' tasks');
    ?>
        <button
            type="button"
            class="calendar-day"
            data-calendar-date="<?php echo $calendarKey; ?>"
            data-weekday="<?php echo $day->format('l'); ?>"
            data-date-label="<?php echo $day->format('F j'); ?>"
            aria-label="<?php echo $calendarLabel; ?>"
            aria-pressed="<?php echo $day == $calendarSelected ? 'true' : 'false'; ?>"
            tabindex="<?php echo $day == $calendarSelected ? '0' : '-1'; ?>"
            <?php echo $day == $calendarToday ? 'aria-current="date"' : ''; ?>
        >
            <span class="calendar-number"><?php echo $day->format('j'); ?></span>
            <span class="calendar-events" aria-hidden="true">
                <?php foreach (array_slice($calendarDayTasks, 0, 2) as $calendarTask) { ?>
                    <span class="calendar-event" data-calendar-status="<?php echo $calendarTask['display_status']; ?>">
                        <?php echo normalize_html_entities($calendarTask['title']); ?>
                    </span>
                <?php } ?>
                <?php if ($calendarCount > 2) { ?>
                    <span class="calendar-more">+<?php echo $calendarCount - 2; ?><span> more</span></span>
                <?php } ?>
            </span>
        </button>
    <?php } ?>
</div>
<div class="calendar-task-list">
    <?php foreach ($calendarTasks as $calendarDue => $calendarDayTasks) {
        foreach ($calendarDayTasks as $calendarTask) {
            $calendarStatus = $calendarTask['display_status'];
            $calendarTitle = normalize_html_entities($calendarTask['title']);
            $calendarCategory = normalize_html_entities($calendarTask['category']);
        ?>
            <article
                class="calendar-task"
                data-task-card
                data-task-id="<?php echo (int)$calendarTask['id']; ?>"
                data-due-date="<?php echo $calendarDue; ?>"
                data-status="<?php echo $calendarStatus; ?>"
                data-stored-status="<?php echo normalize_html_entities($calendarTask['status']); ?>"
                data-title="<?php echo $calendarTitle; ?>"
                data-category="<?php echo $calendarCategory; ?>"
                data-priority="<?php echo normalize_html_entities($calendarTask['priority']); ?>"
                data-description="<?php
                    echo htmlspecialchars($calendarTask['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                ?>"
                hidden
            >
                <label class="task-monitoring-complete-control">
                    <input
                        type="checkbox"
                        data-task-complete
                        aria-label="<?php echo ($calendarStatus === 'complete' ? 'Completed: ' : 'Mark complete: ') . $calendarTitle; ?>"
                        <?php echo $calendarStatus === 'complete' ? 'checked disabled' : ''; ?>
                    >
                </label>
                <button type="button" class="calendar-task-info" data-task-view>
                    <strong><?php echo $calendarTitle; ?></strong>
                    <span class="calendar-task-meta">
                        <span data-calendar-status="<?php echo $calendarStatus; ?>">
                            <?php echo $calendarStatuses[$calendarStatus]; ?>
                        </span>
                        <span><?php echo $calendarCategory; ?></span>
                    </span>
                </button>
                <button
                    type="button"
                    class="calendar-edit"
                    aria-label="Edit <?php echo $calendarTitle; ?>"
                    title="Edit task"
                    data-task-edit
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 5 4 4M4 16 17 3a2.83 2.83 0 0 1 4 4L8 20l-5 1Z"></path>
                    </svg>
                </button>
            </article>
        <?php }
    } ?>
</div>
