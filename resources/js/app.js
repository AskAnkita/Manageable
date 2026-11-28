import { initBookingOverlay } from './booking-overlay';
import { initBookingPanel } from './booking-panel';
import { initDirtyForm } from './dirty-form';
import { initEmailEditor } from './email-editor';
import { initThemeEditor } from './theme-editor';
import { initTimezoneSelect } from './timezone-select';

/**
 * Dismiss any open <details data-menu> dropdown when the visitor clicks outside
 * of it or presses Escape, which <details> does not do on its own.
 */
const closeMenus = (except = null) => {
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        if (menu !== except) {
            menu.open = false;
        }
    });
};

document.addEventListener('click', (event) => {
    closeMenus(event.target.closest('details[data-menu]'));
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeMenus();
    }
});

/**
 * Copy-to-clipboard buttons: the label says so for a moment, then goes back.
 */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');

    if (button === null) {
        return;
    }

    const label = button.querySelector('[data-copy-label]') ?? button;
    const original = label.textContent;

    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        label.textContent = button.dataset.copyDone ?? 'Copied';
        setTimeout(() => {
            label.textContent = original;
        }, 1600);
    } catch {
        window.prompt('Copy this link', button.dataset.copy);
    }
});

document.querySelectorAll('[data-booking-panel]').forEach((panel) => initBookingPanel(panel));

initBookingOverlay();

document.querySelectorAll('[data-dirty-form]').forEach((form) => initDirtyForm(form));

document.querySelectorAll('[data-theme-editor]').forEach((form) => initThemeEditor(form));

document.querySelectorAll('[data-email-editor]').forEach((form) => initEmailEditor(form));

document.querySelectorAll('[data-timezone-select]').forEach((field) => initTimezoneSelect(field));
