@extends('app.layout')

@section('title', 'Developers')

@section('content')
    @php
        $base = url('/api/v1');
        $sampleSlug = $firstEventType?->slug ?? 'intro-call';
        $sampleClientId = session('newClientId') ?? $credentials->firstWhere('revoked_at', null)?->client_id ?? 'mgb_id_…';
    @endphp

    <div class="animate-fade-up">
        <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Developers</h1>
        <p class="mt-1.5 text-sm text-gray-600">
            Give another website a client ID and secret, and it can read your free times and book them
            straight into your calendar.
        </p>
    </div>

    @if (session('newSecret'))
        <div class="mt-6 overflow-hidden rounded-2xl border border-emerald-300 bg-emerald-50/80 backdrop-blur animate-fade-up">
            <div class="p-5 sm:p-6">
                <p class="text-sm font-semibold text-emerald-900">Copy your secret now</p>
                <p class="mt-1 text-xs text-emerald-800">
                    It is stored hashed, so this is the only time it can be shown. If you lose it, revoke the
                    credential and issue a new one.
                </p>

                <dl class="mt-4 space-y-3">
                    <div>
                        <dt class="text-xs font-medium tracking-wide text-emerald-800 uppercase">Client ID</dt>
                        <dd class="mt-1 rounded-lg border border-emerald-200 bg-white px-3 py-2 font-mono text-xs break-all">
                            {{ session('newClientId') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium tracking-wide text-emerald-800 uppercase">Client secret</dt>
                        <dd class="mt-1 rounded-lg border border-emerald-200 bg-white px-3 py-2 font-mono text-xs break-all">
                            {{ session('newSecret') }}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    @endif

    <div class="mt-6 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:60ms] sm:p-6">
        <div class="flex items-baseline justify-between gap-4">
            <h2 class="text-sm font-semibold">Your credentials</h2>
            <span class="text-xs text-gray-500">
                {{ $credentials->whereNull('revoked_at')->count() }} of {{ $credentialLimit }} live
            </span>
        </div>

        @if ($credentials->isEmpty())
            <p class="mt-4 text-sm text-gray-600">No credentials yet. Create one below.</p>
        @else
            <ul role="list" class="mt-4 divide-y divide-gray-100">
                @foreach ($credentials as $credential)
                    <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:gap-5">
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 text-sm font-medium">
                                <span class="truncate">{{ $credential->name }}</span>
                                @if ($credential->isRevoked())
                                    <span class="shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Revoked</span>
                                @else
                                    <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Live</span>
                                @endif
                            </p>
                            <p class="mt-1 truncate font-mono text-xs text-gray-600">{{ $credential->client_id }}</p>
                            <p class="mt-1 font-mono text-xs text-gray-400">{{ $credential->maskedSecret() }}</p>
                            <p class="mt-1 text-xs text-gray-500">
                                Created {{ $credential->created_at->diffForHumans() }} &middot;
                                @if ($credential->last_used_at)
                                    last used {{ $credential->last_used_at->diffForHumans() }}
                                @else
                                    never used
                                @endif
                            </p>
                        </div>

                        @unless ($credential->isRevoked())
                            <form
                                method="POST"
                                action="{{ route('api-credentials.destroy', $credential) }}"
                                class="shrink-0"
                                onsubmit="return confirm('Revoke “{{ $credential->name }}”? Any site using it will stop working immediately.')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-red-600 transition-colors hover:border-red-400 hover:bg-red-50">
                                    Revoke
                                </button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('api-credentials.store') }}" class="mt-6 border-t border-gray-100 pt-5">
            @csrf

            <label for="name" class="block text-sm font-medium">Create a credential</label>
            <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                <input
                    id="name"
                    name="name"
                    type="text"
                    required
                    maxlength="120"
                    value="{{ old('name') }}"
                    placeholder="Our marketing site"
                    class="block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none sm:max-w-xs"
                >
                <button
                    type="submit"
                    @disabled(! $canCreate)
                    @class([
                        'inline-flex shrink-0 items-center justify-center rounded-md px-5 py-2.5 text-sm font-medium transition-colors',
                        'bg-gray-900 text-white hover:bg-black' => $canCreate,
                        'cursor-not-allowed bg-gray-200 text-gray-500' => ! $canCreate,
                    ])
                >
                    Issue credential
                </button>
            </div>
            <p class="mt-1.5 text-xs text-gray-500">Name it after the site that will use it, so you know what to revoke later.</p>
            @error('name')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror

            @unless ($canCreate)
                <p class="mt-2 text-xs text-amber-700">
                    Your plan allows {{ $credentialLimit }} live credential{{ $credentialLimit === 1 ? '' : 's' }}.
                    Revoke one, or <a href="{{ route('billing.index') }}" class="font-medium underline">upgrade</a>.
                </p>
            @endunless
        </form>
    </div>

    <div class="mt-5 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:100ms] sm:p-6">
        <h2 class="text-sm font-semibold">Using the API</h2>
        <p class="mt-1 text-xs text-gray-500">
            Send the pair on every request, either as headers or as HTTP Basic auth. All times are UTC ISO 8601.
        </p>

        <div class="mt-4 overflow-x-auto rounded-xl bg-gray-900 p-4">
            <pre class="font-mono text-xs leading-relaxed text-gray-100"><code>X-Client-Id: {{ $sampleClientId }}
X-Client-Secret: mgb_sk_…</code></pre>
        </div>

        <h3 class="mt-6 text-xs font-semibold tracking-wide text-gray-500 uppercase">Endpoints</h3>

        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[32rem] text-sm">
                <tbody class="divide-y divide-gray-100">
                    @foreach ([
                        ['GET', '/event-types', 'Your active event types'],
                        ['GET', '/event-types/{slug}', 'One event type'],
                        ['GET', '/event-types/{slug}/slots', 'Free slots, with ?days= and ?timezone='],
                        ['GET', '/bookings', 'Your bookings, with ?status=, ?from=, ?to='],
                        ['POST', '/bookings', 'Book a slot'],
                        ['GET', '/bookings/{id}', 'One booking'],
                        ['DELETE', '/bookings/{id}', 'Cancel a booking'],
                    ] as [$verb, $path, $what])
                        <tr>
                            <td class="w-16 py-2.5 align-top">
                                <span @class([
                                    'rounded px-1.5 py-0.5 font-mono text-[0.65rem] font-semibold',
                                    'bg-sky-100 text-sky-700' => $verb === 'GET',
                                    'bg-emerald-100 text-emerald-700' => $verb === 'POST',
                                    'bg-red-100 text-red-700' => $verb === 'DELETE',
                                ])>{{ $verb }}</span>
                            </td>
                            <td class="py-2.5 pr-4 align-top font-mono text-xs break-all">/api/v1{{ $path }}</td>
                            <td class="py-2.5 align-top text-xs text-gray-600">{{ $what }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h3 class="mt-6 text-xs font-semibold tracking-wide text-gray-500 uppercase">Read free times</h3>
        <div class="mt-2 overflow-x-auto rounded-xl bg-gray-900 p-4">
            <pre class="font-mono text-xs leading-relaxed text-gray-100"><code>curl "{{ $base }}/event-types/{{ $sampleSlug }}/slots?days=7" \
  -H "X-Client-Id: {{ $sampleClientId }}" \
  -H "X-Client-Secret: $MANAGABEL_SECRET"</code></pre>
        </div>

        <h3 class="mt-6 text-xs font-semibold tracking-wide text-gray-500 uppercase">Book one</h3>
        <div class="mt-2 overflow-x-auto rounded-xl bg-gray-900 p-4">
            <pre class="font-mono text-xs leading-relaxed text-gray-100"><code>curl -X POST "{{ $base }}/bookings" \
  -H "X-Client-Id: {{ $sampleClientId }}" \
  -H "X-Client-Secret: $MANAGABEL_SECRET" \
  -H "Content-Type: application/json" \
  -d '{
    "event_type": "{{ $sampleSlug }}",
    "name": "Priya Nair",
    "email": "priya@example.com",
    "start_at": "2026-11-20T09:00:00+00:00",
    "timezone": "Asia/Kolkata"
  }'</code></pre>
        </div>

        <p class="mt-4 text-xs text-gray-500">
            A start time that is no longer free answers <span class="font-mono">409</span>; a start time that was
            never offered answers <span class="font-mono">409</span> too, so always book from a fresh slots call.
            Bad input answers <span class="font-mono">422</span>, and a wrong or revoked key answers
            <span class="font-mono">401</span>. Requests are limited to 120 a minute.
        </p>

        <p class="mt-3 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-900">
            <svg class="mt-0.5 size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 9v4M12 17h.01M10.3 3.9 2.4 17.4A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3.1L13.7 3.9a2 2 0 0 0-3.4 0Z"></path>
            </svg>
            <span>
                The secret is as good as your password: keep it on your server, never in browser JavaScript.
                A page that needs to show times publicly should call your own backend, which then calls this API.
            </span>
        </p>
    </div>
@endsection
