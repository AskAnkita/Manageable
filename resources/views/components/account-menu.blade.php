@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
@endphp

{{-- The name links to the dashboard; the chevron opens who you are and the way out. --}}
<div {{ $attributes->class('relative flex items-center rounded-full border border-gray-300 bg-white/70 p-1 backdrop-blur transition-colors hover:border-gray-900') }}>
    <a
        href="{{ route('dashboard') }}"
        class="flex items-center gap-2 rounded-full pr-1"
        title="Go to dashboard"
    >
        <span class="flex size-8 items-center justify-center rounded-full bg-gray-900 text-xs font-semibold text-white">
            {{ $user->initials }}
        </span>
        <span class="max-w-28 truncate text-sm font-medium text-gray-700">{{ $user->name }}</span>
    </a>

    <details data-menu class="group flex">
        <summary
            class="flex cursor-pointer list-none items-center rounded-full p-1 text-gray-400 transition-colors hover:text-gray-900 [&::-webkit-details-marker]:hidden"
            aria-haspopup="menu"
            aria-label="Account"
        >
            <svg class="size-3.5 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 9l6 6 6-6"></path>
            </svg>
        </summary>

        <div
            role="menu"
            class="absolute top-full right-0 z-20 mt-2 w-64 origin-top-right overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl animate-fade-up"
        >
            <div class="px-4 py-3">
                <p class="truncate text-sm font-semibold">{{ $user->display_name }}</p>
                <p class="truncate text-xs text-gray-500">{{ $user->email }}</p>
                <p class="mt-1.5 flex items-center gap-2 text-xs text-gray-400">
                    <span>{{ $user->timezone }}</span>
                    <span class="rounded-full bg-gray-100 px-1.5 py-0.5 font-medium text-gray-600">
                        {{ $user->currentPlan()->label() }}
                    </span>
                </p>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100">
                @csrf
                <button
                    type="submit"
                    class="block w-full px-4 py-2.5 text-left text-sm text-gray-700 transition-colors hover:bg-gray-50 hover:text-gray-900"
                    role="menuitem"
                >
                    Log out
                </button>
            </form>
        </div>
    </details>
</div>
