<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'stadium_id',
        'date',
        'start_time',
        'end_time',
        'duration',
        'total_price',
        'status',
        'payment_status',
        'payment_method',
        'transaction_id',
        'notes',
        'cancellation_reason',
    ];

    protected $casts = [
        'date' => 'date',
        'duration' => 'integer',
        'total_price' => 'integer',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_COMPLETED = 'completed';

    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_REFUNDED = 'refunded';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function stadium()
    {
        return $this->belongsTo(Stadium::class);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function canBeCancelled()
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return false;
        }
        
        $bookingDateTime = $this->date->setTimeFromTimeString($this->start_time);
        return now()->diffInHours($bookingDateTime, false) >= 2;
    }
}
