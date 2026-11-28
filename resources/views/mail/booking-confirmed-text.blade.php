{{ $email['heading'] }}

{{ $email['intro'] }}
@if ($email['show']['details'])

@foreach ($email['rows'] as $row)
{{ strtoupper($row['label']) }}: {{ $row['value'] }}@if (filled($row['hint'])) ({{ $row['hint'] }})@endif

@endforeach
@endif
@if ($email['show']['calendar_button'])

Add to calendar: {{ $email['calendar_url'] }}
@endif
@if ($email['show']['cancel_link'])

View your booking: {{ $email['manage_url'] }}
@endif
@if (filled($email['footer']))

{{ $email['footer'] }}
@endif
@if ($email['show']['badge'])

Powered by {{ $email['app_name'] }} — {{ $email['app_url'] }}
@endif
