/**
 * The confirmation email editor: every control re-renders the preview the moment
 * it is touched, and nothing is written until the form is saved.
 *
 * Unlike the booking page's branding editor, the preview is not repainted in the
 * browser. An email is painted with literal inline values — no mail client can
 * be relied on for custom properties — so the only way to keep the preview and
 * the sent mail identical is to render both from the same server-side view. The
 * form is posted to a preview route that saves nothing and answers with the
 * email's HTML.
 */
const DEBOUNCE_MS = 180;

export const initEmailEditor = (form) => {
    const frame = form.querySelector('[data-email-preview]');
    const dirtyFlag = form.querySelector('[data-editor-dirty]');
    const colourInputs = Array.from(form.querySelectorAll('[data-colour]'));
    const previewUrl = form.dataset.previewUrl;

    let pending = null;
    let inFlight = null;

    const markDirty = () => {
        if (dirtyFlag !== null) {
            dirtyFlag.hidden = false;
        }
    };

    const showColourLabels = () => {
        colourInputs.forEach((input) => {
            const label = form.querySelector(`[data-colour-label="${input.dataset.colour}"]`);

            if (label !== null) {
                label.textContent = input.value;
            }
        });
    };

    /**
     * Render the form as it stands. A newer request supersedes an older one, so
     * dragging a colour picker cannot leave a stale email on screen.
     */
    const render = async () => {
        if (frame === null || previewUrl === undefined) {
            return;
        }

        const controller = new AbortController();

        inFlight?.abort();
        inFlight = controller;

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });

            if (! response.ok) {
                return;
            }

            frame.srcdoc = await response.text();
        } catch {
            // An aborted or failed render simply leaves the last good preview up.
        }
    };

    const onChange = () => {
        markDirty();
        showColourLabels();

        window.clearTimeout(pending);
        pending = window.setTimeout(render, DEBOUNCE_MS);
    };

    /**
     * Picking a scheme fills every colour in at once, which is what makes the
     * per-colour pickers feel like an edit of the scheme rather than a separate
     * set of settings.
     */
    const fillColours = (colours) => {
        colourInputs.forEach((input) => {
            if (colours[input.dataset.colour] !== undefined) {
                input.value = colours[input.dataset.colour];
            }
        });
    };

    const check = (name, value) => {
        const input = form.querySelector(`input[name="${name}"][value="${value}"]`);

        if (input !== null) {
            input.checked = true;
        }
    };

    const schemeColours = (input) => JSON.parse(input?.dataset.scheme ?? '{}');

    form.querySelectorAll('input[name="scheme"]').forEach((input) => {
        input.addEventListener('change', () => {
            fillColours(schemeColours(input));
            onChange();
        });
    });

    form.querySelector('[data-colour-reset]')?.addEventListener('click', () => {
        fillColours(schemeColours(form.querySelector('input[name="scheme"]:checked')));
        onChange();
    });

    /**
     * One click to make the email look like the booking page the guest just
     * came from, which is what most owners want and nobody wants to hand-match.
     */
    form.querySelector('[data-match-booking]')?.addEventListener('click', () => {
        fillColours(JSON.parse(form.dataset.bookingColours ?? '{}'));
        check('corners', form.dataset.bookingCorners);
        check('font', form.dataset.bookingFont);
        onChange();
    });

    colourInputs.forEach((input) => input.addEventListener('input', onChange));
    form.querySelectorAll('[data-theme-option]').forEach((option) => option.addEventListener('change', onChange));
    form.querySelectorAll('[data-theme-words]').forEach((field) => field.addEventListener('input', onChange));

    /**
     * Desktop and phone, the two widths mail is really read at. The email is
     * rendered at that width and scaled down to fit the column, so the preview
     * breaks the same way the reader's client does.
     */
    const WIDTHS = { desktop: 680, mobile: 390 };
    const stage = form.querySelector('[data-preview-stage]');
    let previewWidth = WIDTHS.desktop;

    const fit = () => {
        if (stage === null || frame === null) {
            return;
        }

        const scale = Math.min(1, stage.clientWidth / previewWidth);

        frame.style.width = `${previewWidth}px`;
        frame.style.height = `${stage.clientHeight / scale}px`;
        frame.style.transform = `scale(${scale})`;
    };

    form.querySelectorAll('[data-preview-size]').forEach((button) => {
        button.addEventListener('click', () => {
            form.querySelectorAll('[data-preview-size]').forEach((other) => {
                other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
            });

            previewWidth = WIDTHS[button.dataset.previewSize] ?? WIDTHS.desktop;
            fit();
        });
    });

    window.addEventListener('resize', fit);
    frame?.addEventListener('load', fit);

    showColourLabels();
    fit();
};
