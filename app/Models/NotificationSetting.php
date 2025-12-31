<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'booking_updates',
        'match_invites',
        'promotions',
        'reminders',
        'chat_messages',
    ];

    protected $casts = [
        'booking_updates' => 'boolean',
        'match_invites' => 'boolean',
        'promotions' => 'boolean',
        'reminders' => 'boolean',
        'chat_messages' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
