<?php

namespace App\Http\Controllers;

use App\Enums\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * The billing overview: which plan the account is on, what it is using against
     * that plan's limits, and how its booking volume has moved.
     *
     * No payment processor is wired up yet, so nothing here charges a card. Plan
     * changes are shown as an upgrade path, not an action.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $plan = $user->currentPlan();
        $now = CarbonImmutable::now($user->timezone);

        $eventTypeCount = $user->eventTypes()->count();
        $credentialCount = $user->apiCredentials()->active()->count();

        return view('billing.index', [
            'plan' => $plan,
            'plans' => Plan::cases(),
            'startedAt' => $user->plan_started_at ?? $user->created_at,
            'usage' => [
                [
                    'label' => 'Event types',
                    'used' => $eventTypeCount,
                    'limit' => $plan->eventTypeLimit(),
                    'href' => route('event-types.index'),
                ],
                [
                    'label' => 'API credentials',
                    'used' => $credentialCount,
                    'limit' => $plan->apiCredentialLimit(),
                    'href' => route('api-credentials.index'),
                ],
                [
                    'label' => 'Bookings this month',
                    'used' => $user->bookings()->confirmed()->whereBetween('start_at', [
                        $now->startOfMonth()->utc(),
                        $now->endOfMonth()->utc(),
                    ])->count(),
                    'limit' => null,
                    'href' => route('bookings.index'),
                ],
            ],
            'monthlyVolume' => $this->monthlyVolume($request, $now),
            'invoices' => [],
        ]);
    }

    /**
     * Confirmed bookings in each of the last six months, newest last.
     *
     * @return list<array{label: string, count: int}>
     */
    private function monthlyVolume(Request $request, CarbonImmutable $now): array
    {
        $months = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $month = $now->subMonths($offset);

            $months[] = [
                'label' => $month->format('M'),
                'count' => $request->user()->bookings()->confirmed()->whereBetween('start_at', [
                    $month->startOfMonth()->utc(),
                    $month->endOfMonth()->utc(),
                ])->count(),
            ];
        }

        return $months;
    }
}
