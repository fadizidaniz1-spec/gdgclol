<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stadium extends Model
{
    use HasFactory;

    protected $table = 'stadiums';

    protected $fillable = [
        'name',
        'description',
        'address',
        'latitude',
        'longitude',
        'field_size',
        'price_per_hour',
        'rating',
        'image',
        'images',
        'amenities',
        'opening_hour',
        'closing_hour',
        'contact_phone',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'price_per_hour' => 'integer',
        'rating' => 'decimal:2',
        'images' => 'array',
        'amenities' => 'array',
        'is_active' => 'boolean',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function matches()
    {
        return $this->hasMany(Match::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function timeSlots()
    {
        return $this->hasMany(TimeSlot::class);
    }

    public function scopeNearby($query, $latitude, $longitude, $radius = 10)
    {
        return $query->selectRaw("*, 
            (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance", 
            [$latitude, $longitude, $latitude])
            ->having('distance', '<=', $radius)
            ->orderBy('distance');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isOpen()
    {
        $now = now()->format('H:i');
        return $now >= $this->opening_hour && $now <= $this->closing_hour;
    }
}
