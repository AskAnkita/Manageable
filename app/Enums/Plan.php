<?php

namespace App\Enums;

/**
 * The two plans v1 sells. Prices are whole dollars, matching the pricing page.
 */
enum Plan: string
{
    case Free = 'free';
    case Starter = 'starter';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free',
            self::Starter => 'Starter',
        };
    }

    public function summary(): string
    {
        return match ($this) {
            self::Free => 'One booking page, running properly.',
            self::Starter => 'For anyone whose week holds more than one kind of meeting.',
        };
    }

    public function monthlyPrice(): int
    {
        return match ($this) {
            self::Free => 0,
            self::Starter => 6,
        };
    }

    public function yearlyPrice(): ?int
    {
        return match ($this) {
            self::Free => null,
            self::Starter => 60,
        };
    }

    /**
     * How many event types the plan allows, or null for no limit.
     */
    public function eventTypeLimit(): ?int
    {
        return match ($this) {
            self::Free => 1,
            self::Starter => null,
        };
    }

    /**
     * How many live API credentials the plan allows.
     */
    public function apiCredentialLimit(): int
    {
        return match ($this) {
            self::Free => 1,
            self::Starter => 5,
        };
    }

    /**
     * Whether the plan may replace the booking page mark with an uploaded logo.
     * Every plan can set its own accent colour; only a paid plan ships its logo.
     */
    public function canUploadLogo(): bool
    {
        return $this !== self::Free;
    }

    /**
     * Whether the "powered by" badge is shown on the public booking page.
     */
    public function showsBadge(): bool
    {
        return $this === self::Free;
    }
}
