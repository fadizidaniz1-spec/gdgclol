<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'phone_number',
        'name',
        'avatar',
        'position',
        'skill_level',
        'profile_complete',
    ];

    protected $hidden = [
        'remember_token',
    ];

    protected $casts = [
        'profile_complete' => 'boolean',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function organizedMatches()
    {
        return $this->hasMany(Match::class, 'organizer_id');
    }

    public function matchParticipations()
    {
        return $this->hasMany(MatchPlayer::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function notificationSettings()
    {
        return $this->hasOne(NotificationSetting::class);
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }
}
