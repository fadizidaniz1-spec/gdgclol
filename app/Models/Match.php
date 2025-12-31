<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Match extends Model
{
    use HasFactory;

    protected $table = 'matches';

    protected $fillable = [
        'stadium_id',
        'organizer_id',
        'date',
        'time',
        'field_size',
        'skill_level',
        'slots_needed',
        'max_players',
        'current_players',
        'price_per_player',
        'notes',
        'rules',
        'status',
    ];

    protected $casts = [
        'date' => 'date',
        'slots_needed' => 'integer',
        'max_players' => 'integer',
        'current_players' => 'integer',
        'price_per_player' => 'integer',
        'rules' => 'array',
    ];

    const STATUS_OPEN = 'open';
    const STATUS_FULL = 'full';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    public function stadium()
    {
        return $this->belongsTo(Stadium::class);
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function players()
    {
        return $this->hasMany(MatchPlayer::class);
    }

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeBySkillLevel($query, $skillLevel)
    {
        return $query->where('skill_level', $skillLevel);
    }

    public function scopeByFieldSize($query, $fieldSize)
    {
        return $query->where('field_size', $fieldSize);
    }

    public function isFull()
    {
        return $this->current_players >= $this->max_players;
    }

    public function hasPlayer($userId)
    {
        return $this->players()->where('user_id', $userId)->exists();
    }
}
