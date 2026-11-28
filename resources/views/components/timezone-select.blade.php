@props([
    'groups' => [],
    'id' => 'timezone',
    'name' => 'timezone',
    'selected' => null,
])

{{--
    The zone picker. The native <select> is the field: it holds the value, it is
    what the form submits, and it is what a visitor without JavaScript uses. The
    script hides it and raises the searchable list below in its place.
--}}
<div data-timezone-select class="relative mt-1.5">
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        data-timezone-input
        class="block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
    >
        @foreach ($groups as $country => $zones)
            <optgroup label="{{ $country }}">
                @foreach ($zones as $zone)
                    <option
                        value="{{ $zone['identifier'] }}"
                        data-city="{{ $zone['city'] }}"
                        data-country="{{ $country }}"
                        data-offset="{{ $zone['offset'] }}"
                        data-search="{{ $zone['search'] }}"
                        @selected($selected === $zone['identifier'])
                    >{{ $zone['city'] }} — {{ $country }} ({{ $zone['offset'] }})</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>

    <div data-timezone-shell hidden>
        <button
            type="button"
            id="{{ $id }}-trigger"
            data-timezone-trigger
            class="flex w-full items-center justify-between gap-3 rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-left text-sm shadow-sm backdrop-blur transition-colors hover:border-gray-400 focus:border-gray-900 focus:outline-none"
            aria-haspopup="listbox"
            aria-expanded="false"
        >
            <span class="truncate" data-timezone-label></span>
            <span class="flex shrink-0 items-center gap-2">
                <span class="text-xs tabular-nums text-gray-500" data-timezone-offset></span>
                <svg class="size-3.5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 9l6 6 6-6"></path>
                </svg>
            </span>
        </button>

        <div
            data-timezone-panel
            hidden
            class="absolute inset-x-0 top-full z-30 mt-2 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl animate-fade-up"
        >
            <div class="border-b border-gray-100 p-2">
                <input
                    type="search"
                    data-timezone-search
                    placeholder="Search country, city or zone"
                    autocomplete="off"
                    spellcheck="false"
                    aria-label="Search time zones"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-controls="{{ $id }}-listbox"
                    class="w-full rounded-md border border-gray-200 bg-white px-3 py-2 text-sm transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
                >
            </div>

            <ul
                id="{{ $id }}-listbox"
                data-timezone-list
                role="listbox"
                aria-label="Time zones"
                tabindex="-1"
                class="max-h-72 overflow-y-auto overscroll-contain py-1 text-sm"
            ></ul>

            <p data-timezone-empty hidden class="px-3 py-6 text-center text-xs text-gray-500">
                No time zone matches that.
            </p>
        </div>
    </div>
</div>
