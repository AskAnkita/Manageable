import { initBookingPanel } from './booking-panel';

/**
 * Open the booking panel over the current page instead of navigating away, so a
 * visitor can pick a time and still land back where they started.
 */
export const initBookingOverlay = () => {
    const overlay = document.querySelector('[data-booking-modal]');
    const triggers = Array.from(document.querySelectorAll('[data-booking-modal-trigger]'));

    if (overlay === null || triggers.length === 0) {
        return;
    }

    const body = overlay.querySelector('[data-booking-modal-body]');
    let loadedUrl = null;

    const close = () => overlay.close();

    const open = async (href) => {
        overlay.showModal();
        document.body.classList.add('overflow-hidden');

        if (loadedUrl === href) {
            return;
        }

        body.innerHTML = overlay.querySelector('template[data-booking-modal-loading]').innerHTML;

        try {
            // Ask for the panel alone, in the visitor's own timezone.
            const url = new URL(href, window.location.origin);
            url.searchParams.set('tz', Intl.DateTimeFormat().resolvedOptions().timeZone);
            url.searchParams.set('fragment', '1');

            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (! response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            body.innerHTML = await response.text();
            loadedUrl = href;

            const panel = body.querySelector('[data-booking-panel]');

            if (panel !== null) {
                initBookingPanel(panel, {
                    // A booking changes what is free, so the next open refetches the panel.
                    onConfirmed: () => {
                        loadedUrl = null;
                    },
                    onDone: close,
                });
            }
        } catch (error) {
            // The overlay is a convenience; the booking page itself still works.
            loadedUrl = null;
            window.location.href = href;
        }
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            // Let the link behave like a link when the visitor means to open it elsewhere.
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
                return;
            }

            event.preventDefault();
            open(trigger.getAttribute('href'));
        });
    });

    overlay.querySelectorAll('[data-booking-modal-close]').forEach((button) => {
        button.addEventListener('click', close);
    });

    // Clicking the backdrop lands on the dialog element itself.
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            close();
        }
    });

    overlay.addEventListener('close', () => {
        document.body.classList.remove('overflow-hidden');
    });
};
