@extends('auth.layout')

@section('title', 'Log in')
@section('heading', 'Welcome back')
@section('subheading', 'Log in to manage your availability and bookings.')

@section('form')
    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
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
                autocomplete="current-password"
                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm transition-colors focus:border-gray-900 focus:outline-none"
            >
        </div>

        <label for="remember" class="flex items-center gap-2 text-sm text-gray-600">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                value="1"
                class="size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
            >
            Keep me logged in
        </label>

        <button
            type="submit"
            class="w-full rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-all hover:-translate-y-0.5 hover:bg-black hover:shadow-lg"
        >
            Log in
        </button>
    </form>
@endsection

@section('footer')
    New to {{ config('app.name') }}?
    <a href="{{ route('register') }}" class="font-medium text-brand-700 transition-colors hover:text-brand-900">Create an account</a>
@endsection
