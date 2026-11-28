{{--
    Shell for the booking panel when it is opened over a marketing page. The
    panel itself is fetched on first open, in the visitor's own timezone.
--}}
<dialog
    data-booking-modal
    class="m-auto w-[min(48rem,calc(100vw-2rem))] max-w-none bg-transparent p-0 text-ink backdrop:bg-ink/30 backdrop:backdrop-blur-[3px]"
>
    <div class="relative animate-fade-up">
        <button
            type="button"
            data-booking-modal-close
            aria-label="Close"
            class="absolute top-3 right-3 z-20 flex size-8 items-center justify-center rounded-control bg-surface text-ink-soft shadow-control transition-colors hover:bg-subtle hover:text-ink"
        >
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6l-12 12"></path>
            </svg>
        </button>

        <div data-booking-modal-body class="max-h-[88vh] overflow-y-auto rounded-card"></div>
    </div>

    <template data-booking-modal-loading>
        <div class="flex min-h-[22rem] flex-col items-center justify-center rounded-card border border-line bg-surface p-10 shadow-card-lg">
            <span class="flex size-10 items-center justify-center rounded-control bg-brand-50 text-brand-600">
                <svg class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 3a9 9 0 1 0 9 9" />
                </svg>
            </span>
            <p class="mt-4 text-sm font-medium">Finding open times…</p>
            <p class="mt-1 text-sm text-ink-soft">Checking the calendar in your timezone.</p>
        </div>
    </template>
</dialog>
