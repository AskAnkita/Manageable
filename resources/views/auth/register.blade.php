@extends('auth.layout')

@section('title', 'Sign up')
@section('heading', 'Create your account')
@section('subheading', 'Set up your booking link in a couple of minutes.')

@section('form')
    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        {{-- Filled in by the script below so new accounts start in the right timezone. --}}
        <input id="timezone" name="timezone" type="hidden" value="{{ old('timezone') }}">

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">Your name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                maxlength="255"
                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm transition-colors focus:border-gray-900 focus:outline-none"
            >
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autocomplete="email"
                maxlength="255"
                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm transition-colors focus:border-gray-900 focus:outline-none"
            >
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm transition-colors focus:border-gray-900 focus:outline-none"
            >
            <p class="mt-1 text-xs text-gray-500">At least 8 characters.</p>
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirm password</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm transition-colors focus:border-gray-900 focus:outline-none"
            >
        </div>

        <button
            type="submit"
            class="w-full rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-all hover:-translate-y-0.5 hover:bg-black hover:shadow-lg"
        >
            Create account
        </button>
    </form>

    <script>
        // Start the account in the visitor's own timezone rather than UTC.
        document.getElementById('timezone').value = Intl.DateTimeFormat().resolvedOptions().timeZone;
    </script>
@endsection

@section('footer')
    Already have an account?
    <a href="{{ route('login') }}" class="font-medium text-brand-700 transition-colors hover:text-brand-900">Log in</a>
@endsection
