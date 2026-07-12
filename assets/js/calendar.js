/* =====================================================================
   Reusable FullCalendar setup for professor + student schedules.
   Reads the role-scoped feed from ajax/calendar.php and shows event
   details in #eventModal (if present on the page).
   ===================================================================== */
(function () {
    'use strict';

    function initCalendar(elId, opts) {
        opts = opts || {};
        const el = document.getElementById(elId);
        if (!el || typeof FullCalendar === 'undefined') return;

        const calendar = new FullCalendar.Calendar(el, {
            initialView: opts.view || 'timeGridWeek',
            // Open on the selected term rather than today, so a finished or
            // not-yet-started semester never renders as an empty week.
            initialDate: opts.initialDate || undefined,
            firstDay: 1,                       // Monday
            allDaySlot: false,
            slotMinTime: '08:00:00',
            slotMaxTime: '19:00:00',
            nowIndicator: true,
            height: 'auto',
            expandRows: true,
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
            },
            buttonText: { today: 'Today', month: 'Month', week: 'Week', day: 'Day', list: 'List' },
            events: function (info, success, failure) {
                LU.get(opts.feed || 'ajax/calendar.php', opts.params || {})
                    .then(success)
                    .catch(failure);
            },
            eventClick: function (arg) {
                const p = arg.event.extendedProps;
                const modalEl = document.getElementById('eventModal');
                if (!modalEl) {
                    LU.toast(`${p.course} · ${p.room}`, 'info');
                    return;
                }
                const set = (id, val) => { const n = document.getElementById(id); if (n) n.textContent = val || '—'; };
                set('evCourse', p.course);
                set('evRoom', p.room);
                set('evProfessor', p.professor);
                set('evDay', `${p.day}, ${arg.event.start ? arg.event.start.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : ''}`);
                set('evType', p.type);
                set('evStatus', p.status);
                set('evTerm', p.term);
                set('evRuns', p.runs);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            },
        });
        calendar.render();
        return calendar;
    }

    window.LU = window.LU || {};
    window.LU.initCalendar = initCalendar;
})();
