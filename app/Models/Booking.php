<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type_id', 'user_id', 'customer_name', 'customer_email',
        'customer_timezone', 'start_at', 'end_at', 'status', 'google_event_id',
        'meet_link', 'reminder_at', 'reminder_sent_at', 'cancel_token',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'reminder_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function eventType()
    {
        return $this->belongsTo(EventType::class);
    }

    /**
     * Bookings that still hold their slot.
     */
    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->where('status', 'confirmed');
    }

    #[Scope]
    protected function cancelled(Builder $query): void
    {
        $query->where('status', 'cancelled');
    }

    /**
     * Confirmed bookings that have not started yet. Ordering is left to the caller
     * so the same constraint can be counted as well as listed.
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->confirmed()->where('start_at', '>=', now());
    }

    /**
     * Confirmed bookings that have already started.
     */
    #[Scope]
    protected function past(Builder $query): void
    {
        $query->confirmed()->where('start_at', '<', now());
    }
}
