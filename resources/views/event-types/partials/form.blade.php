@php
    /** @var ?\App\Models\EventType $eventType */
    $eventType ??= null;
    $durations = [15, 20, 30, 45, 60, 90];
@endphp

<form method="POST" action="{{ $action }}" class="mt-6 max-w-xl space-y-6 animate-fade-up [animation-delay:60ms]">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="name" class="block text-sm font-medium">Event name</label>
        <input
            id="name"
            name="name"
            type="text"
            required
            maxlength="120"
            value="{{ old('name', $eventType?->name) }}"
            placeholder="Intro call"
            class="mt-1.5 block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
        >
        <p class="mt-1.5 text-xs text-gray-500">This is what guests see, and it sets the link.</p>
        @error('name')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="duration_minutes" class="block text-sm font-medium">Length</label>
            <div class="mt-1.5 flex items-center gap-2">
                <input
                    id="duration_minutes"
                    name="duration_minutes"
                    type="number"
                    required
                    min="5"
                    max="480"
                    step="5"
                    value="{{ old('duration_minutes', $eventType?->duration_minutes ?? 30) }}"
                    class="block w-28 rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                >
                <span class="text-sm text-gray-500">minutes</span>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($durations as $duration)
                    <button
                        type="button"
                        data-duration="{{ $duration }}"
                        class="rounded-full border border-gray-300 px-2.5 py-1 text-xs text-gray-600 transition-colors hover:border-gray-900 hover:text-gray-900"
                    >
                        {{ $duration }}
                    </button>
                @endforeach
            </div>
            @error('duration_minutes')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="buffer_minutes" class="block text-sm font-medium">Buffer</label>
            <div class="mt-1.5 flex items-center gap-2">
                <input
                    id="buffer_minutes"
                    name="buffer_minutes"
                    type="number"
                    min="0"
                    max="120"
                    step="5"
                    value="{{ old('buffer_minutes', $eventType?->buffer_minutes ?? 0) }}"
                    class="block w-28 rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                >
                <span class="text-sm text-gray-500">minutes</span>
            </div>
            <p class="mt-2 text-xs text-gray-500">Quiet time kept free either side of a booking.</p>
            @error('buffer_minutes')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-white/70 p-4 backdrop-blur">
        <input
            type="checkbox"
            name="is_active"
            value="1"
            @checked(old('is_active', $eventType?->is_active ?? true))
            class="mt-0.5 size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
        >
        <span class="text-sm">
            <span class="font-medium">Accepting bookings</span>
            <span class="mt-0.5 block text-xs text-gray-500">Turn this off to keep the link alive but stop offering times.</span>
        </span>
    </label>

    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center justify-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black">
            {{ $submit }}
        </button>
        <a href="{{ route('event-types.index') }}" class="text-sm text-gray-600 transition-colors hover:text-gray-900">Cancel</a>
    </div>
</form>

<script>
    document.querySelectorAll('[data-duration]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('duration_minutes').value = button.dataset.duration;
        });
    });
</script>
