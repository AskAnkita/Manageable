@extends('app.layout')

@section('title', 'New event')

@section('content')
    <div class="animate-fade-up">
        <a href="{{ route('event-types.index') }}" class="text-xs font-medium text-gray-500 transition-colors hover:text-gray-900">
            &larr; Events
        </a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">New event</h1>
        <p class="mt-1.5 text-sm text-gray-600">A meeting length and a name. The link is made for you.</p>
    </div>

    @include('event-types.partials.form', [
        'action' => route('event-types.store'),
        'method' => 'POST',
        'submit' => 'Create event',
    ])
@endsection
