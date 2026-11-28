/**
 * The branding editor: every control repaints the preview the moment it is
 * touched, and nothing is written until the form is saved. The preview is the
 * real booking page in a same-origin iframe, painted through the same custom
 * properties the server writes, so preview and saved page cannot drift apart.
 *
 * The server writes those properties in two places — the accent and typeface on
 * <body>, the card's own colours on the card — and the preview writes to the
 * same two, or their inline styles would win.
 */
import { initDirtyForm } from './dirty-form';

const CORNERS = {
    sharp: { '--radius-card': '0.25rem', '--radius-control': '0.25rem' },
    soft: { '--radius-card': '0.75rem', '--radius-control': '0.5rem' },
    round: { '--radius-card': '1.5rem', '--radius-control': '999px' },
};

const FONTS = {
    sans: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif",
    serif: "'Iowan Old Style', 'Palatino Linotype', Palatino, Georgia, ui-serif, serif",
    mono: "ui-monospace, SFMono-Regular, 'SF Mono', Menlo, Consolas, monospace",
};

/**
 * Whether type on this colour has to be light, by relative luminance.
 */
const isDarkColour = (hex) => {
    const channels = hex.replace('#', '').match(/.{2}/g);

    if (channels === null || channels.length !== 3) {
        return false;
    }

    const [r, g, b] = channels.map((channel) => {
        const value = parseInt(channel, 16) / 255;

        return value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b < 0.4;
};

const cardVariables = (colours) => {
    const dark = isDarkColour(colours.card);

    return {
        '--color-surface': colours.card,
        '--color-subtle': `color-mix(in oklab, ${colours.card}, ${dark ? 'white' : 'black'} 5%)`,
        '--color-line': colours.line,
        '--color-line-strong': `color-mix(in oklab, ${colours.line}, ${colours.ink} 25%)`,
        '--color-ink': colours.ink,
        '--color-ink-soft': colours.ink_soft,
        '--color-ink-faint': colours.disabled,
        '--color-dot': colours.dot,
        '--color-brand-50': colours.available,
        '--color-brand-100': `color-mix(in oklab, ${colours.available}, ${colours.accent} 14%)`,
        '--color-brand-500': colours.accent,
        '--color-brand-600': `color-mix(in oklab, ${colours.accent}, black 14%)`,
        '--color-brand-700': colours.available_ink,
        '--shadow-control': dark
            ? '0 0 0 1px rgb(255 255 255 / 0.14) inset, 0 1px 0 0 rgb(0 0 0 / 0.3)'
            : '0 -1px 0 0 #b5b5b5 inset, 0 0 0 1px rgb(26 26 26 / 0.1) inset, 0 1px 0 0 rgb(26 26 26 / 0.05)',
    };
};

const pageVariables = (accent, font) => ({
    '--color-brand-50': `color-mix(in oklab, ${accent}, white 92%)`,
    '--color-brand-100': `color-mix(in oklab, ${accent}, white 84%)`,
    '--color-brand-500': accent,
    '--color-brand-600': `color-mix(in oklab, ${accent}, black 14%)`,
    '--color-brand-700': `color-mix(in oklab, ${accent}, black 28%)`,
    '--font-sans': font,
});

export const initThemeEditor = (form) => {
    const frame = form.querySelector('[data-theme-preview]');
    const guard = form.querySelector('[data-editor-guard]');
    const continueField = form.querySelector('[data-editor-continue]');
    const colourInputs = Array.from(form.querySelectorAll('[data-colour]'));

    let objectUrl = null;

    const previewDocument = () => {
        try {
            return frame?.contentDocument ?? null;
        } catch {
            return null;
        }
    };

    const chosen = (name) => form.querySelector(`input[name="${name}"]:checked`)?.value;

    const colours = () => Object.fromEntries(
        colourInputs.map((input) => [input.dataset.colour, input.value]),
    );

    const { isDirty, refresh: markDirty, allowLeaving } = initDirtyForm(form);

    const paint = () => {
        const chosenColours = colours();
        const font = FONTS[chosen('font') ?? 'sans'];

        colourInputs.forEach((input) => {
            const label = form.querySelector(`[data-colour-label="${input.dataset.colour}"]`);

            if (label !== null) {
                label.textContent = input.value;
            }
        });

        const preview = previewDocument();

        if (! preview?.body) {
            return;
        }

        const apply = (element, variables) => {
            Object.entries(variables).forEach(([property, value]) => {
                element.style.setProperty(property, value);
            });
        };

        apply(preview.body, pageVariables(chosenColours.accent, font));

        preview.querySelectorAll('[data-booking-panel]').forEach((card) => apply(card, {
            ...cardVariables(chosenColours),
            '--font-sans': font,
            ...CORNERS[chosen('corners') ?? 'soft'],
        }));

        const headline = preview.querySelector('[data-booking-headline]');
        const headlineText = form.querySelector('[data-theme-headline]')?.value.trim() ?? '';

        if (headline !== null) {
            headline.textContent = headlineText;
            headline.hidden = headlineText === '';
        }

        const note = preview.querySelector('[data-booking-note]');
        const noteInput = form.querySelector('[data-theme-note]');

        if (note !== null && noteInput !== null) {
            note.hidden = ! noteInput.checked;
        }
    };

    const onChange = () => {
        markDirty();
        paint();
    };

    /**
     * Picking a scheme fills every colour in at once, which is what makes the
     * per-colour pickers feel like an edit of the scheme rather than a separate
     * set of settings.
     */
    const fillFromScheme = (input) => {
        const scheme = JSON.parse(input.dataset.scheme ?? '{}');

        colourInputs.forEach((colour) => {
            if (scheme[colour.dataset.colour] !== undefined) {
                colour.value = scheme[colour.dataset.colour];
            }
        });
    };

    form.querySelectorAll('input[name="scheme"]').forEach((input) => {
        input.addEventListener('change', () => {
            fillFromScheme(input);
            onChange();
        });
    });

    form.querySelector('[data-colour-reset]')?.addEventListener('click', () => {
        const scheme = form.querySelector('input[name="scheme"]:checked');

        if (scheme !== null) {
            fillFromScheme(scheme);
            onChange();
        }
    });

    /**
     * Tinting the open dates is rendered by the server, so that one control
     * reloads the preview rather than repainting it; everything else is colour.
     */
    const reloadPreview = () => {
        if (frame === null) {
            return;
        }

        const url = new URL(frame.src, window.location.origin);

        url.searchParams.set('tint_dates', form.querySelector('[name="tint_dates"]')?.checked ? '1' : '0');
        frame.src = url.toString();
    };

    colourInputs.forEach((input) => input.addEventListener('input', onChange));

    form.querySelectorAll('[data-theme-option]').forEach((option) => option.addEventListener('change', (event) => {
        if (event.currentTarget.dataset.reloadsPreview !== undefined) {
            reloadPreview();
        }

        onChange();
    }));
    form.querySelector('[data-theme-headline]')?.addEventListener('input', onChange);
    form.querySelector('[data-theme-note]')?.addEventListener('change', onChange);

    const showLogo = (source) => {
        const preview = form.querySelector('[data-logo-preview]');
        const empty = form.querySelector('[data-logo-empty]');
        const inFrame = previewDocument()?.querySelector('[data-brand-logo]');

        if (preview !== null) {
            preview.hidden = source === null;
            preview.src = source ?? '';
        }

        if (empty !== null) {
            empty.hidden = source !== null;
        }

        if (inFrame instanceof HTMLImageElement && source !== null) {
            inFrame.src = source;
        }
    };

    form.querySelector('[data-logo-input]')?.addEventListener('change', (event) => {
        const [file] = event.currentTarget.files;

        if (objectUrl !== null) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        markDirty();

        if (file === undefined) {
            return;
        }

        objectUrl = URL.createObjectURL(file);
        showLogo(objectUrl);
    });

    form.querySelector('[data-logo-remove]')?.addEventListener('change', (event) => {
        markDirty();
        showLogo(event.currentTarget.checked ? null : (form.dataset.savedLogo || null));
    });

    /**
     * Leaving with changes in hand. The browser's own prompt covers a refresh,
     * a close or the back button; a link out of the editor gets the dialog,
     * which can save on the way rather than making the visitor come back.
     */
    let destination = null;

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        if (link === null || guard === null || event.defaultPrevented) {
            return;
        }

        /** Anything but a plain left click is the visitor's own way out. */
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        if (link.target === '_blank' || link.hasAttribute('download') || ! isDirty()) {
            return;
        }

        const target = new URL(link.href, window.location.href);

        if (target.origin !== window.location.origin) {
            return;
        }

        /** An anchor on this very page never unloads it. */
        if (target.hash !== '' && target.pathname === window.location.pathname && target.search === window.location.search) {
            return;
        }

        event.preventDefault();
        destination = target;
        guard.showModal();
    });

    guard?.querySelector('[data-guard-stay]')?.addEventListener('click', () => guard.close());

    guard?.querySelector('[data-guard-leave]')?.addEventListener('click', () => {
        allowLeaving();
        guard.close();

        if (destination !== null) {
            window.location.href = destination.href;
        }
    });

    guard?.querySelector('[data-guard-save]')?.addEventListener('click', () => {
        if (continueField !== null && destination !== null) {
            continueField.value = `${destination.pathname}${destination.search}${destination.hash}`;
        }

        guard.close();
        form.requestSubmit();
    });

    /**
     * Desktop and mobile, the two widths a booking page is really read at. The
     * page is rendered at that width and scaled down to fit the column, so the
     * preview breaks the same way the guest's browser does.
     */
    const WIDTHS = { desktop: 1200, mobile: 390 };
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

    frame?.addEventListener('load', () => {
        fit();
        paint();
    });

    fit();
    paint();
};
