import { showErrorToast, showSuccessToast } from './toast';

const initializeCalendar = () => {
    const calendar = document.getElementById('user-calendar');
    if (!calendar) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    let draggedTask = null;

    const selectDay = (day) => {
        calendar.querySelectorAll('[data-calendar-day]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.calendarDay === day));
        });
        calendar.querySelectorAll('[data-calendar-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.calendarPanel !== day;
        });
        const addTaskLink = calendar.querySelector('[data-calendar-add-task]');
        if (addTaskLink) {
            const url = new URL(addTaskLink.href);
            url.searchParams.set('date', day);
            addTaskLink.href = url.toString();
        }
    };

    calendar.addEventListener('click', (event) => {
        const button = event.target.closest('[data-calendar-day]');
        if (button && calendar.contains(button)) {
            selectDay(button.dataset.calendarDay);
        }
    });

    calendar.querySelectorAll('[data-calendar-task-id]').forEach((taskLink) => {
        taskLink.addEventListener('dragstart', (event) => {
            if (!(event instanceof DragEvent) || !event.dataTransfer) {
                return;
            }
            draggedTask = taskLink;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', taskLink.dataset.calendarTaskId);
            taskLink.classList.add('opacity-50');
        });

        taskLink.addEventListener('dragend', () => {
            draggedTask = null;
            taskLink.classList.remove('opacity-50');
            calendar.querySelectorAll('[data-calendar-drop]').forEach((day) => {
                day.classList.remove('ring-2', 'ring-primary-500', 'ring-inset');
            });
        });
    });

    calendar.querySelectorAll('[data-calendar-drop]').forEach((day) => {
        day.addEventListener('dragover', (event) => {
            if (!draggedTask) {
                return;
            }
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            day.classList.add('ring-2', 'ring-primary-500', 'ring-inset');
        });

        day.addEventListener('dragleave', (event) => {
            if (!day.contains(event.relatedTarget)) {
                day.classList.remove('ring-2', 'ring-primary-500', 'ring-inset');
            }
        });

        day.addEventListener('drop', async (event) => {
            event.preventDefault();
            day.classList.remove('ring-2', 'ring-primary-500', 'ring-inset');
            if (!draggedTask || !csrfToken) {
                showErrorToast('Jadwal tidak bisa dipindahkan. Muat ulang halaman lalu coba lagi.');
                return;
            }

            const sourceTask = draggedTask;
            const taskId = sourceTask.dataset.calendarTaskId;
            const previousDate = calendar.querySelector(`[data-calendar-task-id="${taskId}"]`)
                ?.closest('[data-calendar-drop]')
                ?.dataset.calendarDrop;
            const targetDate = day.dataset.calendarDrop;

            if (!taskId || !targetDate || previousDate === targetDate) {
                return;
            }

            sourceTask.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(sourceTask.dataset.calendarMoveUrl, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        date: targetDate,
                        base_updated_at: null,
                    }),
                });
                const result = await response.json().catch(() => null);
                if (!response.ok) {
                    throw new Error(result?.message || 'Jadwal gagal dipindahkan.');
                }

                const desktopContainer = day.querySelector(':scope > .mt-1');
                if (desktopContainer) {
                    desktopContainer.append(sourceTask);
                }
                calendar.querySelectorAll(`[data-calendar-mobile-task-id="${taskId}"]`).forEach((mobileTask) => {
                    const targetPanel = calendar.querySelector(`[data-calendar-panel="${targetDate}"]`);
                    if (targetPanel) {
                        targetPanel.append(mobileTask);
                    }
                });
                sourceTask.removeAttribute('aria-busy');

                const undoAction = result.undo ? {
                    ...result.undo,
                    fields: [
                        ...(result.undo.fields ?? []),
                        { name: 'base_updated_at', value: '' },
                    ],
                } : null;
                showSuccessToast(result.message || 'Jadwal dipindahkan.', undoAction);
                if (Array.isArray(result.conflicts) && result.conflicts.length) {
                    showErrorToast(`Bentrok dengan ${result.conflicts.map((item) => item.title).join(', ')}.`);
                }
            } catch (error) {
                sourceTask.removeAttribute('aria-busy');
                showErrorToast(error instanceof Error ? error.message : 'Jadwal gagal dipindahkan.');
            }
        });
    });

    selectDay(calendar.dataset.selectedDay);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeCalendar, { once: true });
} else {
    initializeCalendar();
}
