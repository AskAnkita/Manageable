{{--
    The booking confirmation email, painted entirely from `$email`, which
    `App\Services\EmailTemplate` resolves from the owner's saved template. Every
    colour, radius and word is a literal inline value: no mail client can be
    relied on for stylesheets, custom properties or `color-mix()`, so nothing
    here may read from the app's CSS.

    The editor's preview renders this same view, so it is the one place the
    email's markup lives.
--}}
@php
    $colours = $email['colours'];
    $radius = $email['radius'];
    $font = $email['font'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light dark">
    <title>{{ $email['subject'] }}</title>
</head>
<body style="margin: 0; padding: 0; width: 100%; background-color: {{ $colours['canvas'] }}; font-family: {{ $font }}; -webkit-font-smoothing: antialiased;">
    {{-- The line inboxes show beside the subject. --}}
    <div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">{{ $email['intro'] }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: {{ $colours['canvas'] }};">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px;">
                    <tr>
                        <td style="padding-bottom: 16px; font-family: {{ $font }}; font-size: 15px; font-weight: 600; color: {{ $colours['ink'] }};">
                            @if ($email['show']['logo'])
                                <img src="{{ $email['logo_url'] }}" alt="{{ $email['business'] }}" height="32" style="display: block; height: 32px; max-height: 32px; width: auto; border: 0;">
                            @else
                                {{ $email['business'] }}
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color: {{ $colours['card'] }}; border: 1px solid {{ $colours['line'] }}; border-radius: {{ $radius['card'] }}px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="height: 4px; line-height: 4px; font-size: 0; background-color: {{ $colours['accent'] }}; border-radius: {{ $radius['card'] }}px {{ $radius['card'] }}px 0 0;">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td style="padding: 32px 28px;">
                                        <h1 style="margin: 0; font-family: {{ $font }}; font-size: 22px; line-height: 30px; font-weight: 600; color: {{ $colours['ink'] }};">
                                            {{ $email['heading'] }}
                                        </h1>

                                        @if (filled($email['intro']))
                                            <p style="margin: 10px 0 0; font-family: {{ $font }}; font-size: 15px; line-height: 24px; color: {{ $colours['ink_soft'] }};">
                                                {{ $email['intro'] }}
                                            </p>
                                        @endif

                                        @if ($email['show']['details'])
                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top: 24px; background-color: {{ $colours['subtle'] }}; border: 1px solid {{ $colours['line'] }}; border-radius: {{ $radius['card'] }}px;">
                                                @foreach ($email['rows'] as $index => $row)
                                                    <tr>
                                                        <td style="padding: 14px 18px; {{ $index === 0 ? '' : 'border-top: 1px solid '.$colours['line'].';' }}">
                                                            <p style="margin: 0; font-family: {{ $font }}; font-size: 11px; line-height: 16px; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; color: {{ $colours['ink_soft'] }};">
                                                                {{ $row['label'] }}
                                                            </p>
                                                            <p style="margin: 3px 0 0; font-family: {{ $font }}; font-size: 15px; line-height: 22px; font-weight: 600; color: {{ $colours['ink'] }};">
                                                                {{ $row['value'] }}
                                                            </p>
                                                            @if (filled($row['hint']))
                                                                <p style="margin: 2px 0 0; font-family: {{ $font }}; font-size: 13px; line-height: 20px; color: {{ $colours['ink_soft'] }};">
                                                                    {{ $row['hint'] }}
                                                                </p>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </table>
                                        @endif

                                        @if ($email['show']['calendar_button'])
                                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top: 24px;">
                                                <tr>
                                                    <td style="background-color: {{ $colours['accent'] }}; border-radius: {{ $radius['control'] }}px;">
                                                        <a
                                                            href="{{ $email['calendar_url'] }}"
                                                            style="display: inline-block; padding: 12px 22px; font-family: {{ $font }}; font-size: 14px; font-weight: 600; line-height: 20px; color: {{ $email['accent_ink'] }}; text-decoration: none; border-radius: {{ $radius['control'] }}px;"
                                                        >Add to calendar</a>
                                                    </td>
                                                </tr>
                                            </table>
                                        @endif

                                        @if ($email['show']['cancel_link'])
                                            <p style="margin: 20px 0 0; font-family: {{ $font }}; font-size: 14px; line-height: 22px; color: {{ $colours['ink_soft'] }};">
                                                Need to check the details?
                                                <a href="{{ $email['manage_url'] }}" style="color: {{ $colours['accent'] }}; font-weight: 600; text-decoration: underline;">View your booking</a>.
                                            </p>
                                        @endif

                                        @if (filled($email['footer']))
                                            <p style="margin: 24px 0 0; padding-top: 20px; border-top: 1px solid {{ $colours['line'] }}; font-family: {{ $font }}; font-size: 13px; line-height: 20px; color: {{ $colours['ink_soft'] }};">
                                                {{ $email['footer'] }}
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    @if ($email['show']['badge'])
                        <tr>
                            <td align="center" style="padding-top: 16px; font-family: {{ $font }}; font-size: 12px; line-height: 18px; color: {{ $colours['ink_soft'] }};">
                                Powered by
                                <a href="{{ $email['app_url'] }}" style="color: {{ $colours['ink_soft'] }}; text-decoration: underline;">{{ $email['app_name'] }}</a>
                            </td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
