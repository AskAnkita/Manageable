<?php

namespace App\Http\Controllers;

use App\Models\EventType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventTypeController extends Controller
{
    /**
     * The kinds of meeting the owner offers. Scoped to their own account throughout:
     * v1 has no staff or admin roles, so an owner only ever sees their own rows.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('event-types.index', [
            'eventTypes' => $user->eventTypes()->withCount([
                'bookings as upcoming_bookings_count' => fn ($query) => $query
                    ->where('status', 'confirmed')
                    ->where('start_at', '>=', now()),
            ])->oldest('id')->get(),
            'canCreate' => $user->canCreateEventType(),
            'eventTypeLimit' => $user->currentPlan()->eventTypeLimit(),
            'hasAvailability' => $user->availabilityRules()->exists(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->user()->canCreateEventType()) {
            return $this->planLimitRedirect($request);
        }

        return view('event-types.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->canCreateEventType()) {
            return $this->planLimitRedirect($request);
        }

        $validated = $this->validated($request);

        $eventType = $request->user()->eventTypes()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($request, $validated['name']),
        ]);

        return redirect()->route('event-types.index')
            ->with('status', "“{$eventType->name}” is live. Share its link and bookings will come in.");
    }

    public function edit(Request $request, EventType $eventType): View
    {
        $this->authorizeOwnership($request, $eventType);

        return view('event-types.edit', ['eventType' => $eventType]);
    }

    public function update(Request $request, EventType $eventType): RedirectResponse
    {
        $this->authorizeOwnership($request, $eventType);

        $validated = $this->validated($request, $eventType);

        $eventType->update([
            ...$validated,
            'slug' => $this->uniqueSlug($request, $validated['name'], $eventType),
        ]);

        return redirect()->route('event-types.index')
            ->with('status', "“{$eventType->name}” has been updated.");
    }

    public function destroy(Request $request, EventType $eventType): RedirectResponse
    {
        $this->authorizeOwnership($request, $eventType);

        $name = $eventType->name;
        $eventType->delete();

        return redirect()->route('event-types.index')
            ->with('status', "“{$name}” and its bookings have been deleted.");
    }

    /**
     * @return array{name: string, duration_minutes: int, buffer_minutes: int, is_active: bool}
     */
    private function validated(Request $request, ?EventType $eventType = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('event_types', 'name')
                    ->where('user_id', $request->user()->id)
                    ->ignore($eventType),
            ],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => $validated['name'],
            'duration_minutes' => (int) $validated['duration_minutes'],
            'buffer_minutes' => (int) ($validated['buffer_minutes'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * Slugs are part of the public link, so keep them stable-looking and unique
     * within the account by appending a counter only when one is already taken.
     */
    private function uniqueSlug(Request $request, string $name, ?EventType $eventType = null): string
    {
        $base = Str::slug($name) ?: 'meeting';
        $slug = $base;
        $suffix = 2;

        while ($request->user()->eventTypes()
            ->where('slug', $slug)
            ->when($eventType, fn ($query) => $query->whereKeyNot($eventType->getKey()))
            ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * v1 has no shared accounts, so another owner's event type is simply not found.
     */
    private function authorizeOwnership(Request $request, EventType $eventType): void
    {
        abort_unless($eventType->user_id === $request->user()->id, 404);
    }

    private function planLimitRedirect(Request $request): RedirectResponse
    {
        $limit = $request->user()->currentPlan()->eventTypeLimit();

        throw ValidationException::withMessages([
            'name' => "Your plan allows {$limit} event type. Upgrade to add more.",
        ])->redirectTo(route('billing.index'));
    }
}
