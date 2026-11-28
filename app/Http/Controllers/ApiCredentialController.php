<?php

namespace App\Http\Controllers;

use App\Models\ApiCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApiCredentialController extends Controller
{
    /**
     * The client ID and secret pairs other websites use to reach the booking API.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('developers.index', [
            'credentials' => $user->apiCredentials()->latest('id')->get(),
            'canCreate' => $user->canCreateApiCredential(),
            'credentialLimit' => $user->currentPlan()->apiCredentialLimit(),
            'firstEventType' => $user->eventTypes()->oldest('id')->first(),
        ]);
    }

    /**
     * Issue a credential and flash the plain secret once. It is hashed in the
     * database, so this redirect is the only chance to copy it.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        if (! $request->user()->canCreateApiCredential()) {
            $limit = $request->user()->currentPlan()->apiCredentialLimit();

            throw ValidationException::withMessages([
                'name' => "Your plan allows {$limit} live credential(s). Revoke one, or upgrade.",
            ]);
        }

        ['credential' => $credential, 'secret' => $secret] = ApiCredential::issueFor(
            $request->user(),
            $validated['name'],
        );

        return redirect()->route('api-credentials.index')->with([
            'newClientId' => $credential->client_id,
            'newSecret' => $secret,
            'status' => "“{$credential->name}” is ready. Copy the secret now — it is not shown again.",
        ]);
    }

    /**
     * Revoking keeps the row, so the owner can still see that the key existed and
     * when it was last used, but the middleware will no longer accept it.
     */
    public function destroy(Request $request, ApiCredential $apiCredential): RedirectResponse
    {
        abort_unless($apiCredential->user_id === $request->user()->id, 404);

        $apiCredential->update(['revoked_at' => now()]);

        return redirect()->route('api-credentials.index')
            ->with('status', "“{$apiCredential->name}” has been revoked. Requests using it will now be rejected.");
    }
}
