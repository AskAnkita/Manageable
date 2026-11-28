<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when a requested start time is not an offered slot, or was taken by
 * someone else between the page loading and the booking being submitted.
 */
class SlotUnavailableException extends RuntimeException
{
    public static function notOffered(): self
    {
        return new self('That time is no longer available. Please choose another.');
    }

    public static function justTaken(): self
    {
        return new self('That time was just booked by someone else. Please choose another.');
    }
}
