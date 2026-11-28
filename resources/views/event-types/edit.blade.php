@extends('app.layout')

@section('title', 'Edit event')

@section('content')
    <div class="animate-fade-up">
        <a href="{{ route('event-types.index') }}" class="text-xs font-medium text-gray-500 transition-colors hover:text-gray-900">
            &larr; Events
        </a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $eventType->name }}</h1>
        <p class="mt-1.5 font-mono text-xs text-gray-500">
            {{ route('booking.show', ['user' => auth()->user(), 'eventType' => $eventType->slug]) }}
        </p>
    </div>

    @include('event-types.partials.form', [
        'action' => route('event-types.update', $eventType),
        'method' => 'PUT',
        'submit' => 'Save changes',
        'eventType' => $eventType,
    ])
@endsection
