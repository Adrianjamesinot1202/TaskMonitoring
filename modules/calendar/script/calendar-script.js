var calendarRequest = null;

// BIND EVENTS

bindEvent('click.calendarDay', '[data-calendar-date]', function () {
    calendar_select_day(this);
});

bindEvent('keydown.calendarDay', '[data-calendar-date]', function (event) {
    var offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };

    if (!Object.prototype.hasOwnProperty.call(offsets, event.key)) {
        return;
    }

    event.preventDefault();
    var date = new Date(this.dataset.calendarDate + 'T00:00:00Z');
    date.setUTCDate(date.getUTCDate() + offsets[event.key]);

    if (date.getUTCFullYear() >= 1 && date.getUTCFullYear() <= 9999) {
        calendar_navigate(date.toISOString().slice(0, 10), true);
    }
});

bindEvent('click.calendarNavigate', '[data-calendar-go]', function () {
    calendar_navigate(this.dataset.calendarGo);
});

bindEvent('click.calendarStep', '[data-calendar-step]', function () {
    var selected = document.getElementById('calendarSummaryContainer').dataset.selectedDate;
    var first = new Date(selected.slice(0, 7) + '-01T00:00:00Z');

    first.setUTCMonth(first.getUTCMonth() + Number(this.dataset.calendarStep));
    calendar_navigate(first.toISOString().slice(0, 10));
});

bindEvent('change.calendarPicker', '#calendarMonth, #calendarYear', function () {
    calendar_pick_month();
});

bindEvent('click.calendarAdd', '#btnCalendarAdd', function () {
    tasks_open_add(document.getElementById('calendarSummaryContainer').dataset.selectedDate);
});

bindEvent('click.calendarRetry', '#btnCalendarRetry', function () {
    calendar_summary(document.getElementById('calendarSummaryContainer').dataset.selectedDate, true);
});

// CALENDAR

// Open the current month using the same date as the Tasks module.
function calendar_init() {
    return calendar_summary(document.getElementById('calendarSummaryContainer').dataset.selectedDate);
}

// Keep the day when possible, including when switching from a leap year.
function calendar_pick_month() {
    var selected = document.getElementById('calendarSummaryContainer').dataset.selectedDate;
    var year = document.getElementById('calendarYear').value;
    var month = document.getElementById('calendarMonth').value;
    var last = new Date(year + '-' + month + '-01T00:00:00Z');

    last.setUTCMonth(last.getUTCMonth() + 1, 0);
    var day = Math.min(Number(selected.slice(-2)), last.getUTCDate());
    calendar_navigate(year + '-' + month + '-' + String(day).padStart(2, '0'));
}

// Keep the toolbar usable while the next grid loads.
function calendar_update_toolbar(date) {
    var yearSelect = document.getElementById('calendarYear');
    var year = Number(date.slice(0, 4));
    var month = date.slice(5, 7);
    var first = new Date(date.slice(0, 7) + '-01T00:00:00Z');
    var last = new Date(first);

    last.setUTCMonth(last.getUTCMonth() + 1, 0);
    document.getElementById('calendarSummaryContainer').dataset.weeks =
        Math.ceil((first.getUTCDay() + last.getUTCDate()) / 7);

    if (!yearSelect.length || year <= Number(yearSelect.options[0].value)
        || year >= Number(yearSelect.options[yearSelect.length - 1].value)) {
        yearSelect.replaceChildren();

        for (var option = Math.max(1, year - 20); option <= Math.min(9999, year + 20); option++) {
            var label = String(option).padStart(4, '0');
            yearSelect.add(new Option(label, label));
        }
    }

    yearSelect.value = date.slice(0, 4);
    document.getElementById('calendarMonth').value = month;
    document.querySelector('[data-calendar-step="-1"]').disabled = year === 1 && month === '01';
    document.querySelector('[data-calendar-step="1"]').disabled = year === 9999 && month === '12';
}

// Switch days locally. Only keyboard navigation moves focus into the grid.
function calendar_navigate(date, focusDay = false) {
    var day = document.querySelector('[data-calendar-date="' + date + '"]');

    if (!day) {
        calendar_summary(date, focusDay);
        return;
    }

    calendar_select_day(day);
    if (focusDay) {
        day.focus();
    }
}

// Replace only the day buttons and agenda tasks, keeping the navigation controls mounted.
function calendar_summary(date, focusDay = false) {
    var container = document.getElementById('calendarSummaryContainer');
    var errorPanel = document.getElementById('calendarError');
    var grid = document.getElementById('calendarDays');
    var tasks = document.getElementById('calendarTasks');
    var announcement = document.getElementById('calendarLoading');

    if (calendarRequest && calendarRequest.readyState !== 4) {
        calendarRequest.abort();
    }

    errorPanel.hidden = true;
    container.dataset.selectedDate = date;
    calendar_update_toolbar(date);
    container.setAttribute('aria-busy', 'true');
    announcement.textContent = 'Loading calendar...';
    grid.replaceChildren();
    tasks.replaceChildren();

    var request = $.ajax({
        url: 'modules/calendar/components/CalendarMonth_Summary.php',
        type: 'POST',
        dataType: 'html',
        timeout: 15000,
        data: {
            SelectedDate: date,
            csrf_token: $('meta[name="csrf-token"]').attr('content')
        }
    });

    calendarRequest = request;
    appModuleComponentRequests = [request];

    request.done(function (html) {
        if (!container.isConnected || calendarRequest !== request) {
            return;
        }

        var fragment = document.createElement('template');
        fragment.innerHTML = html;
        var days = fragment.content.querySelector('.calendar-days');
        var list = fragment.content.querySelector('.calendar-task-list');
        var day = days && days.querySelector('[data-calendar-date][aria-pressed="true"]');

        if (!day || !list || day.dataset.calendarDate !== date) {
            errorPanel.hidden = false;
            return;
        }

        grid.replaceChildren(days);
        tasks.replaceChildren(list);
        calendar_select_day(day);
    }).fail(function (xhr, status, error) {
        if (status === 'abort' || !container.isConnected || calendarRequest !== request) {
            return;
        }

        errorPanel.hidden = false;
        handleAjaxError(xhr, status, error);
    }).always(function (response, status) {
        if (status === 'abort' || !container.isConnected || calendarRequest !== request) {
            return;
        }

        container.setAttribute('aria-busy', 'false');
        announcement.textContent = '';
        app_module_component_ready(container.id);

        if (focusDay && errorPanel.hidden) {
            grid.querySelector('[aria-pressed="true"]').focus({ preventScroll: true });
        }
    });

    return request;
}

// Select one date and show its tasks in the agenda without reloading the month.
function calendar_select_day(day) {
    var container = document.getElementById('calendarSummaryContainer');
    var previous = container.querySelector('[data-calendar-date][aria-pressed="true"]');
    var date = day.dataset.calendarDate;
    var count = 0;
    var completed = 0;

    previous.setAttribute('aria-pressed', 'false');
    previous.tabIndex = -1;
    day.setAttribute('aria-pressed', 'true');
    day.tabIndex = 0;
    container.dataset.selectedDate = date;

    container.querySelectorAll('[data-task-card]').forEach(function (task) {
        task.hidden = task.dataset.dueDate !== date;

        if (!task.hidden) {
            count++;
            if (task.dataset.status === 'complete') {
                completed++;
            }
        }
    });

    document.getElementById('calendarWeekday').textContent = day.dataset.weekday;
    document.getElementById('calendarAgendaTitle').textContent = day.dataset.dateLabel;
    document.getElementById('calendarAgendaCount').textContent = count
        ? count + (count === 1 ? ' task' : ' tasks') + ' · ' + completed + ' complete'
        : '';
    document.getElementById('calendarEmpty').hidden = count > 0;
    container.querySelector('.calendar-task-list').scrollTop = 0;
}
