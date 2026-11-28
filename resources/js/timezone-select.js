/**
 * The time zone picker. The markup ships a plain <select> — the real field, and
 * the whole control without JavaScript — and this raises a searchable list in
 * its place: countries as headings, cities as rows, the current offset beside
 * each one. The <select> stays the source of truth, so the form submits and
 * validates exactly as it did before.
 */
const ROW_CLASSES =
    'flex cursor-pointer items-center justify-between gap-3 px-3 py-2 text-gray-700 transition-colors';
const ACTIVE_CLASSES = ['bg-gray-100', 'text-gray-900'];
const HEADING_CLASSES =
    'sticky top-0 z-10 bg-white/95 px-3 pt-3 pb-1 text-[11px] font-semibold tracking-wide text-gray-400 uppercase backdrop-blur';

const CHECK_ICON =
    '<svg class="size-4 shrink-0 text-gray-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"></path></svg>';

/** Fold a typed query to the same plain lowercase ASCII the options carry. */
const normalise = (value) =>
    value
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase()
        .trim();

export const initTimezoneSelect = (root) => {
    const select = root.querySelector('[data-timezone-input]');
    const shell = root.querySelector('[data-timezone-shell]');
    const trigger = root.querySelector('[data-timezone-trigger]');
    const panel = root.querySelector('[data-timezone-panel]');
    const search = root.querySelector('[data-timezone-search]');
    const list = root.querySelector('[data-timezone-list]');
    const empty = root.querySelector('[data-timezone-empty]');
    const labelText = root.querySelector('[data-timezone-label]');
    const offsetText = root.querySelector('[data-timezone-offset]');

    if (!select || !shell || !trigger || !panel || !search || !list) {
        return;
    }

    /** @type {Array<{row: HTMLLIElement, option: HTMLOptionElement, heading: HTMLLIElement}>} */
    const rows = [];
    let active = null;

    // The visible list, built once from the options the server rendered.
    Array.from(select.querySelectorAll('optgroup')).forEach((group) => {
        const heading = document.createElement('li');
        heading.className = HEADING_CLASSES;
        heading.setAttribute('role', 'presentation');
        heading.textContent = group.label;
        list.append(heading);

        Array.from(group.querySelectorAll('option')).forEach((option, index) => {
            const row = document.createElement('li');
            row.className = ROW_CLASSES;
            row.id = `${select.id}-option-${rows.length}-${index}`;
            row.setAttribute('role', 'option');
            row.dataset.value = option.value;
            row.innerHTML = `
                <span class="flex min-w-0 items-center gap-2">
                    <span class="truncate">${option.dataset.city ?? option.value}</span>
                    <span class="truncate text-xs text-gray-500">${option.dataset.country ?? ''}</span>
                </span>
                <span class="flex shrink-0 items-center gap-2">
                    <span class="text-xs tabular-nums text-gray-400">${option.dataset.offset ?? ''}</span>
                    <span data-timezone-check class="size-4"></span>
                </span>
            `;

            list.append(row);
            rows.push({ row, option, heading });
        });
    });

    const paintSelection = () => {
        const chosen = select.selectedOptions[0] ?? null;

        if (labelText !== null) {
            labelText.textContent = chosen
                ? [chosen.dataset.city, chosen.dataset.country].filter(Boolean).join(' — ')
                : 'Select a time zone';
        }

        if (offsetText !== null) {
            offsetText.textContent = chosen?.dataset.offset ?? '';
        }

        rows.forEach(({ row, option }) => {
            const isSelected = option.selected;

            row.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            row.classList.toggle('font-medium', isSelected);
            row.classList.toggle('text-gray-900', isSelected);

            const check = row.querySelector('[data-timezone-check]');

            if (check !== null) {
                check.innerHTML = isSelected ? CHECK_ICON : '';
            }
        });
    };

    const setActive = (entry, { scroll = true } = {}) => {
        if (active !== null) {
            active.row.classList.remove(...ACTIVE_CLASSES);
        }

        active = entry ?? null;

        if (active === null) {
            list.removeAttribute('aria-activedescendant');
            search.removeAttribute('aria-activedescendant');

            return;
        }

        active.row.classList.add(...ACTIVE_CLASSES);
        search.setAttribute('aria-activedescendant', active.row.id);

        if (scroll) {
            active.row.scrollIntoView({ block: 'nearest' });
        }
    };

    const visibleRows = () => rows.filter((entry) => !entry.row.hidden);

    const filter = () => {
        const terms = normalise(search.value).split(/\s+/).filter(Boolean);
        let matches = 0;

        rows.forEach((entry) => {
            const haystack = entry.option.dataset.search ?? '';
            const hit = terms.every((term) => haystack.includes(term));

            entry.row.hidden = !hit;
            matches += hit ? 1 : 0;
        });

        // A country heading only earns its place when a zone under it survived.
        rows.forEach((entry) => {
            entry.heading.hidden = true;
        });

        visibleRows().forEach((entry) => {
            entry.heading.hidden = false;
        });

        if (empty !== null) {
            empty.hidden = matches > 0;
        }

        list.hidden = matches === 0;

        const [first] = visibleRows();
        setActive(visibleRows().find((entry) => entry.option.selected) ?? first ?? null);
    };

    const close = ({ focus = false } = {}) => {
        if (panel.hidden) {
            return;
        }

        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        search.setAttribute('aria-expanded', 'false');

        if (focus) {
            trigger.focus();
        }
    };

    const open = () => {
        if (!panel.hidden) {
            return;
        }

        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        search.setAttribute('aria-expanded', 'true');
        search.value = '';
        filter();
        search.focus();

        if (active !== null) {
            active.row.scrollIntoView({ block: 'center' });
        }
    };

    const choose = (entry) => {
        if (entry === null) {
            return;
        }

        select.value = entry.option.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        paintSelection();
        close({ focus: true });
    };

    const move = (step) => {
        const options = visibleRows();

        if (options.length === 0) {
            return;
        }

        const current = active === null ? -1 : options.indexOf(active);
        const next = (current + step + options.length) % options.length;

        setActive(options[next]);
    };

    trigger.addEventListener('click', () => (panel.hidden ? open() : close({ focus: true })));

    search.addEventListener('input', filter);

    search.addEventListener('keydown', (event) => {
        const keys = {
            ArrowDown: () => move(1),
            ArrowUp: () => move(-1),
            Home: () => setActive(visibleRows()[0] ?? null),
            End: () => setActive(visibleRows().at(-1) ?? null),
            Enter: () => choose(active),
            Escape: () => close({ focus: true }),
            Tab: () => close(),
        };

        const handler = keys[event.key];

        if (handler === undefined) {
            return;
        }

        if (event.key !== 'Tab') {
            event.preventDefault();
        }

        handler();
    });

    list.addEventListener('click', (event) => {
        const row = event.target.closest('[role="option"]');

        choose(rows.find((entry) => entry.row === row) ?? null);
    });

    list.addEventListener('mousemove', (event) => {
        const row = event.target.closest('[role="option"]');
        const entry = rows.find((candidate) => candidate.row === row);

        if (entry !== undefined && entry !== active) {
            setActive(entry, { scroll: false });
        }
    });

    document.addEventListener('click', (event) => {
        if (!root.contains(event.target)) {
            close();
        }
    });

    // The field's own label points at the <select>, which is about to be hidden.
    const label = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);

    if (label !== null) {
        label.setAttribute('for', trigger.id);
        trigger.setAttribute('aria-labelledby', `${label.id || (label.id = `${select.id}-label`)} ${trigger.id}`);
    }

    select.hidden = true;
    select.tabIndex = -1;
    shell.hidden = false;

    select.addEventListener('change', paintSelection);

    paintSelection();
    filter();
};
