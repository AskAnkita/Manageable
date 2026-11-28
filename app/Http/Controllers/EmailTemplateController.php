<?php

namespace App\Http\Controllers;

use App\Enums\EmailScheme;
use App\Enums\ThemeCorners;
use App\Enums\ThemeFont;
use App\Mail\BookingConfirmed;
use App\Models\User;
use App\Services\EmailTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The confirmation email editor, built in the same shape as the booking page's
 * branding editor: the controls down one side, the real email beside them, one
 * Save for the lot.
 *
 * Where the branding editor repaints its preview in the browser, this one
 * re-renders it on the server. An email is painted with literal inline values
 * rather than custom properties, so the only way to guarantee the preview and
 * the sent mail agree is for both to come out of the same view.
 */
class EmailTemplateController extends Controller
{
    public function __construct(private EmailTemplate $template) {}

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.email-template', [
            'user' => $user,
            'theme' => $user->email_theme,
            'bookingTheme' => $user->booking_theme,
            'schemes' => EmailScheme::cases(),
            'swatchLabels' => EmailScheme::swatchLabels(),
            'corners' => ThemeCorners::cases(),
            'fonts' => ThemeFont::cases(),
            // Keyed by the placeholder as the owner types it, because Blade
            // cannot be made to print a literal `{{ ... }}` from the template.
            'tokens' => collect(EmailTemplate::tokens())
                ->mapWithKeys(fn (string $description, string $token): array => [
                    '{{ '.$token.' }}' => $description,
                ])
                ->all(),
            'defaults' => User::defaultEmailWords(),
            'hidesNav' => true,
        ]);
    }

    /**
     * Save the template. Only colours that differ from the chosen scheme are
     * stored, so switching scheme later brings all of its own colours with it.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate($this->rules(), $this->messages());

        $user->update(['email_theme' => $this->themeFrom($request, $validated, $user)]);

        return redirect()->to($validated['continue_to'] ?? route('settings.email-template.edit'))
            ->with('status', 'Your confirmation email template has been saved.');
    }

    /**
     * The saved template, rendered as the email itself. This is what the
     * editor's preview frame loads, so the editor still previews correctly with
     * no JavaScript at all.
     */
    public function preview(Request $request): Response
    {
        $user = $request->user();

        return response($this->render($user));
    }

    /**
     * The template as the form currently stands, rendered without saving
     * anything. The editor posts the whole form here as controls are touched.
     */
    public function previewDraft(Request $request): Response
    {
        $user = $request->user();
        $validated = $request->validate($this->rules());

        $draft = clone $user;
        $draft->email_theme = $this->themeFrom($request, $validated, $user);

        return response($this->render($draft));
    }

    /**
     * Send the template as it currently stands to the owner's own notification
     * inbox, so they can judge it where it will actually be read. Nothing is
     * saved: a test is of what is on screen, not of what was last saved.
     */
    public function test(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate($this->rules());

        $draft = clone $user;
        $draft->email_theme = $this->themeFrom($request, $validated, $user);

        $booking = $this->template->sampleBooking($draft);

        Mail::to($user->booking_notification_email, $user->name)
            ->send(new BookingConfirmed($booking));

        return redirect()->route('settings.email-template.edit')->with(
            'status',
            'A sample confirmation has been sent to '.$user->booking_notification_email.'.',
        );
    }

    /**
     * Render the confirmation email for a sample booking of this owner's.
     */
    private function render(User $user): string
    {
        return view('mail.booking-confirmed', [
            'email' => $this->template->data($this->template->sampleBooking($user)),
        ])->render();
    }

    /**
     * The stored JSON document, built from a validated form. Written from the
     * request rather than merged into what is there, because the editor always
     * posts the whole template.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function themeFrom(Request $request, array $validated, User $user): array
    {
        $scheme = EmailScheme::tryFrom($validated['scheme'] ?? '') ?? User::DEFAULT_EMAIL_SCHEME;

        $colours = collect($validated['colours'] ?? [])
            ->only(array_keys($scheme->colours()))
            ->map(fn (?string $colour): string => strtolower((string) $colour))
            ->filter(fn (string $colour, string $key): bool => $colour !== '' && $colour !== $scheme->colours()[$key])
            ->all();

        return [
            'scheme' => $scheme->value,
            'colours' => $colours,
            'corners' => $validated['corners'] ?? ThemeCorners::Soft->value,
            'font' => $validated['font'] ?? ThemeFont::Sans->value,
            'subject' => $validated['subject'] ?? null,
            'heading' => $validated['heading'] ?? null,
            'intro' => $validated['intro'] ?? null,
            'footer' => $validated['footer'] ?? null,
            'logo' => $request->boolean('logo'),
            'details' => $request->boolean('details'),
            'calendar_button' => $request->boolean('calendar_button'),
            'cancel_link' => $request->boolean('cancel_link'),
            // On a plan that shows the badge the choice is not the owner's, and
            // the accessor forces it back on regardless of what is stored.
            'badge' => $user->currentPlan()->showsBadge() || $request->boolean('badge'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'scheme' => ['nullable', Rule::enum(EmailScheme::class)],
            'colours' => ['nullable', 'array'],
            'colours.*' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'corners' => ['nullable', Rule::enum(ThemeCorners::class)],
            'font' => ['nullable', Rule::enum(ThemeFont::class)],
            'subject' => ['nullable', 'string', 'max:150'],
            'heading' => ['nullable', 'string', 'max:120'],
            'intro' => ['nullable', 'string', 'max:500'],
            'footer' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', 'boolean'],
            'details' => ['nullable', 'boolean'],
            'calendar_button' => ['nullable', 'boolean'],
            'cancel_link' => ['nullable', 'boolean'],
            'badge' => ['nullable', 'boolean'],
            'continue_to' => ['nullable', 'string', 'max:255', 'regex:/^\/(?!\/)\S*$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'colours.*.regex' => 'Pick a colour, or type one as a six-digit hex value such as #4f46e5.',
        ];
    }
}
