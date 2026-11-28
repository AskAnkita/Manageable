<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'timezone' => $this->resolveTimezone($validated['timezone'] ?? null),
        ]);

        Auth::login($user, remember: true);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Resolve the timezone sent by the hidden, script-populated field on the form.
     *
     * An unrecognised value falls back to UTC instead of failing validation, because
     * the visitor can neither see nor correct that field. ALL_WITH_BC is used so that
     * aliases some browsers still report, such as Asia/Calcutta for Asia/Kolkata, are
     * accepted rather than rejected as invalid.
     */
    private function resolveTimezone(?string $timezone): string
    {
        return $timezone !== null && in_array($timezone, timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)
            ? $timezone
            : 'UTC';
    }
}
