/**
 * Forms that only offer to save once something has actually changed.
 *
 * The form is fingerprinted as it loads and again on every edit: Save is live
 * only while the two differ, so a control that is touched and then put back
 * leaves the form as untouched as it found it. The same reading warns the
 * visitor before a refresh or a close would throw the changes away.
 */
export const initDirtyForm = (form) => {
    const saveButton = form.querySelector('[data-editor-save]');
    const dirtyFlag = form.querySelector('[data-editor-dirty]');

    /**
     * A form that came back with validation errors is already out of step with
     * what is saved, so it counts as changed however little the visitor edits.
     */
    const rejected = form.dataset.editorRejected !== undefined;

    let leaving = false;

    /**
     * Everything the form would send, as one comparable string. Hidden fields
     * are left out: the token, the method and the editor's own bookkeeping
     * change nothing the visitor would recognise as an edit.
     */
    const fingerprint = () => JSON.stringify(
        Array.from(form.elements)
            .filter((element) => element.name !== '' && element.type !== 'hidden')
            .map((element) => {
                if (element.type === 'checkbox' || element.type === 'radio') {
                    return `${element.name}=${element.value}:${element.checked}`;
                }

                if (element.type === 'file') {
                    return `${element.name}=${Array.from(element.files).map((file) => `${file.name}:${file.size}`).join()}`;
                }

                return `${element.name}=${element.value}`;
            }),
    );

    const saved = fingerprint();

    const isDirty = () => rejected || fingerprint() !== saved;

    const refresh = () => {
        const dirty = isDirty();

        if (dirtyFlag !== null) {
            dirtyFlag.hidden = ! dirty;
        }

        if (saveButton !== null) {
            saveButton.disabled = ! dirty;
        }
    };

    /** Leaving on purpose: a save, or a visitor who has been asked and said so. */
    const allowLeaving = () => {
        leaving = true;
    };

    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    form.addEventListener('submit', allowLeaving);

    window.addEventListener('beforeunload', (event) => {
        if (leaving || ! isDirty()) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    refresh();

    return { isDirty, refresh, allowLeaving };
};
