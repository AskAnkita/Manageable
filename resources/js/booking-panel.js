/**
 * Wire up one booking panel: paging between months, picking a day, and the
 * confirmation step. Everything is scoped to `root`, so the same markup works
 * as a full page and inside the overlay on the marketing pages.
 *
 * On the standalone booking page a confirmed booking lands on the confirmation
 * page, exactly as the plain form post does. Inside the overlay the visitor
 * stays where they were, so the panel confirms in place and `onDone` closes it.
 *
 * @param {HTMLElement} root
 * @param {{onConfirmed: ?function, onDone: ?function}} handlers
 */
export const initBookingPanel = (root, { onConfirmed = null, onDone = null } = {}) => {
    if (root.dataset.bookingPanelReady === 'true') {
        return;
    }

    root.dataset.bookingPanelReady = 'true';

    const months = Array.from(root.querySelectorAll('[data-month]'));
    const dayButtons = Array.from(root.querySelectorAll('[data-date]'));
    const dayPanels = Array.from(root.querySelectorAll('[data-day]'));
    const monthSteps = Array.from(root.querySelectorAll('[data-month-step]'));
    const pickStep = root.querySelector('[data-step="pick"]');
    const confirmStep = root.querySelector('[data-step="confirm"]');
    const summary = root.querySelector('[data-selected-summary]');
    const pickOnly = Array.from(root.querySelectorAll('[data-pick-only]'));

    if (pickStep === null || confirmStep === null) {
        return;
    }

    const startField = confirmStep.querySelector('[data-dialog-start]');
    const form = confirmStep.querySelector('[data-dialog-form]');
    const errorBox = confirmStep.querySelector('[data-dialog-error]');
    const successPanel = confirmStep.querySelector('[data-dialog-success]');
    const submitButton = form.querySelector('[type="submit"]');
    const summaryDate = summary?.querySelector('[data-summary-date]');
    const summaryTime = summary?.querySelector('[data-summary-time]');

    let monthIndex = 0;

    const showMonth = (index) => {
        if (months.length === 0) {
            return;
        }

        monthIndex = Math.min(Math.max(index, 0), months.length - 1);

        months.forEach((month, position) => {
            month.hidden = position !== monthIndex;
        });

        monthSteps.forEach((button) => {
            const step = Number(button.dataset.monthStep);

            button.disabled = monthIndex + step < 0 || monthIndex + step > months.length - 1;
        });
    };

    const selectDay = (date) => {
        dayButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.date === date));
        });

        dayPanels.forEach((panel) => {
            panel.hidden = panel.dataset.day !== date;
        });

        const index = months.findIndex((month) => month.dataset.month === date.slice(0, 7));

        showMonth(index === -1 ? monthIndex : index);
    };

    /**
     * Swap the calendar and time list for the form in place, leaving the host
     * column alone.
     *
     * @param {'pick'|'confirm'} step
     */
    const showStep = (step) => {
        pickStep.hidden = step !== 'pick';
        confirmStep.hidden = step !== 'confirm';

        if (summary !== null) {
            summary.hidden = step !== 'confirm';
        }

        pickOnly.forEach((element) => {
            element.hidden = step !== 'pick';
        });
    };

    const backToPicking = () => {
        form.hidden = false;
        successPanel.hidden = true;
        showStep('pick');
    };

    dayButtons.forEach((button) => {
        button.addEventListener('click', () => selectDay(button.dataset.date));
    });

    monthSteps.forEach((button) => {
        button.addEventListener('click', () => showMonth(monthIndex + Number(button.dataset.monthStep)));
    });

    root.querySelectorAll('[data-slot]').forEach((slot) => {
        slot.addEventListener('click', (event) => {
            event.preventDefault();

            startField.value = slot.dataset.start;

            if (summaryDate !== undefined && summaryDate !== null) {
                summaryDate.textContent = slot.dataset.dayLabel;
                summaryTime.textContent = slot.dataset.timeLabel;
            }

            errorBox.hidden = true;
            successPanel.hidden = true;
            form.hidden = false;

            showStep('confirm');
            form.querySelector('[name="name"]').focus({ preventScroll: true });
        });
    });

    root.querySelectorAll('[data-step-back]').forEach((button) => {
        button.addEventListener('click', backToPicking);
    });

    // Finishing a booking leaves the overlay rather than dropping the visitor
    // back on the calendar they have just booked from.
    root.querySelectorAll('[data-booking-done]').forEach((button) => {
        button.addEventListener('click', () => {
            if (onDone !== null) {
                onDone();

                return;
            }

            backToPicking();
        });
    });

    /**
     * Drop a slot that has just been taken, so the panel stays truthful without
     * a reload.
     *
     * @param {string} start
     */
    const removeSlot = (start) => {
        const slot = root.querySelector(`[data-slot][data-start="${start}"]`);
        const list = slot?.parentElement;
        const day = slot?.closest('[data-day]');

        slot?.remove();

        const remaining = day?.querySelectorAll('[data-slot]').length ?? 0;
        const count = day?.querySelector('[data-day-count]');

        if (count) {
            count.hidden = remaining === 0;
            count.textContent = `${remaining} ${remaining === 1 ? 'time' : 'times'} open`;
        }

        if (list && remaining === 0) {
            list.insertAdjacentHTML(
                'afterend',
                '<p class="mt-3 text-sm text-gray-500">No times left on this day.</p>',
            );
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        errorBox.hidden = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Confirming…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 422) {
                const payload = await response.json();

                errorBox.textContent = Object.values(payload.errors ?? {}).flat()[0]
                    ?? payload.message
                    ?? 'That booking could not be saved.';
                errorBox.hidden = false;

                return;
            }

            if (! response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            const booking = await response.json();

            if (onConfirmed === null) {
                // The booking page has nowhere to return to: show the confirmation itself.
                window.location.href = booking.url;

                return;
            }

            successPanel.querySelector('[data-success-when]').textContent = booking.when;
            successPanel.querySelector('[data-success-email]').textContent = booking.email;
            successPanel.querySelector('[data-success-url]').href = booking.url;

            removeSlot(startField.value);

            form.hidden = true;
            successPanel.hidden = false;

            onConfirmed();
        } catch (error) {
            // Something unexpected: hand the booking to a normal form post rather than lose it.
            form.submit();
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = 'Confirm';
        }
    });

    showMonth(0);

    if (root.dataset.selectedDate) {
        selectDay(root.dataset.selectedDate);
    }
};
