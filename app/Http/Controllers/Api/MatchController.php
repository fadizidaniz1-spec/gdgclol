<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Match;
use App\Models\MatchPlayer;
use App\Models\Stadium;
use App\Models\Notification;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'latitude' => 'sometimes|numeric',
            'longitude' => 'sometimes|numeric',
            'skillLevel' => 'sometimes|in:beginner,intermediate,advanced,professional',
            'fieldSize' => 'sometimes|in:5v5,7v7,11v11',
            'date' => 'sometimes|date',
        ]);

        $query = Match::with(['stadium', 'organizer'])->open();

        if ($request->has('skillLevel')) {
            $query->bySkillLevel($request->skillLevel);
        }

        if ($request->has('fieldSize')) {
            $query->byFieldSize($request->fieldSize);
        }

        if ($request->has('date')) {
            $query->whereDate('date', $request->date);
        }

        // Filter by location if provided
        if ($request->has('latitude') && $request->has('longitude')) {
            $query->whereHas('stadium', function ($q) use ($request) {
                $q->nearby($request->latitude, $request->longitude, 20);
            });
        }

        $matches = $query->orderBy('date')->orderBy('time')->get();

        return $this->success($matches->map(function ($match) {
            return $this->formatMatch($match);
        }));
    }

    public function store(Request $request)
    {
        $request->validate([
            'stadiumId' => 'required|exists:stadiums,id',
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i',
            'fieldSize' => 'required|in:5v5,7v7,11v11',
            'skillLevel' => 'required|in:beginner,intermediate,advanced,professional',
            'slotsNeeded' => 'required|integer|min:1',
            'pricePerPlayer' => 'required|integer|min:0',
            'notes' => 'sometimes|string|max:500',
        ]);

        $user = $request->user();
        $stadium = Stadium::find($request->stadiumId);

        // Calculate max players based on field size
        $maxPlayers = match ($request->fieldSize) {
            '5v5' => 10,
            '7v7' => 14,
            '11v11' => 22,
            default => 10,
        };

        $match = Match::create([
            'stadium_id' => $request->stadiumId,
            'organizer_id' => $user->id,
            'date' => $request->date,
            'time' => $request->time,
            'field_size' => $request->fieldSize,
            'skill_level' => $request->skillLevel,
            'slots_needed' => $request->slotsNeeded,
            'max_players' => $maxPlayers,
            'current_players' => 1,
            'price_per_player' => $request->pricePerPlayer,
            'notes' => $request->notes,
            'status' => Match::STATUS_OPEN,
        ]);

        // Add organizer as first player
        MatchPlayer::create([
            'match_id' => $match->id,
            'user_id' => $user->id,
            'is_organizer' => true,
        ]);

        $match->load(['stadium', 'organizer']);

        return $this->success($this->formatMatch($match), 'تم إنشاء المباراة بنجاح', 201);
    }

    public function show($id)
    {
        $match = Match::with(['stadium', 'organizer', 'players.user'])->find($id);

        if (!$match) {
            return $this->error('المباراة غير موجودة', 404);
        }

        $data = $this->formatMatch($match);
        $data['stadium'] = [
            'id' => (string) $match->stadium->id,
            'name' => $match->stadium->name,
            'address' => $match->stadium->address,
            'latitude' => (float) $match->stadium->latitude,
            'longitude' => (float) $match->stadium->longitude,
            'fieldSize' => $match->stadium->field_size,
            'pricePerHour' => $match->stadium->price_per_hour,
            'rating' => (float) $match->stadium->rating,
            'image' => $match->stadium->image,
            'isOpen' => $match->stadium->isOpen(),
        ];
        $data['players'] = $match->players->map(function ($player) {
            return [
                'id' => (string) $player->id,
                'userId' => 'usr_' . $player->user_id,
                'name' => $player->user->name,
                'avatar' => $player->user->avatar,
                'position' => $player->user->position,
                'skillLevel' => $player->user->skill_level,
                'isOrganizer' => $player->is_organizer,
                'joinedAt' => $player->created_at->toIso8601String(),
            ];
        });
        $data['notes'] = $match->notes;
        $data['rules'] = $match->rules ?? [];

        return $this->success($data);
    }

    public function join(Request $request, $id)
    {
        $user = $request->user();
        $match = Match::find($id);

        if (!$match) {
            return $this->error('المباراة غير موجودة', 404);
        }

        if ($match->isFull()) {
            return $this->error('المباراة ممتلئة', 400);
        }

        if ($match->hasPlayer($user->id)) {
            return $this->error('أنت مشترك بالفعل في هذه المباراة', 400);
        }

        MatchPlayer::create([
            'match_id' => $match->id,
            'user_id' => $user->id,
            'is_organizer' => false,
        ]);

        $match->increment('current_players');

        // Check if match is now full
        if ($match->fresh()->isFull()) {
            $match->update(['status' => Match::STATUS_FULL]);
        }

        // Notify organizer
        Notification::create([
            'user_id' => $match->organizer_id,
            'type' => Notification::TYPE_MATCH,
            'title' => 'لاعب جديد',
            'body' => "{$user->name} انضم إلى مباراتك",
            'data' => ['match_id' => $match->id],
        ]);

        return $this->success(null, 'تم الانضمام للمباراة بنجاح');
    }

    public function leave(Request $request, $id)
    {
        $user = $request->user();
        $match = Match::find($id);

        if (!$match) {
            return $this->error('المباراة غير موجودة', 404);
        }

        $player = MatchPlayer::where('match_id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$player) {
            return $this->error('أنت غير مشترك في هذه المباراة', 400);
        }

        if ($player->is_organizer) {
            return $this->error('لا يمكن للمنظم مغادرة المباراة', 400);
        }

        $player->delete();
        $match->decrement('current_players');

        // Update status if was full
        if ($match->status === Match::STATUS_FULL) {
            $match->update(['status' => Match::STATUS_OPEN]);
        }

        // Notify organizer
        Notification::create([
            'user_id' => $match->organizer_id,
            'type' => Notification::TYPE_MATCH,
            'title' => 'لاعب غادر',
            'body' => "{$user->name} غادر مباراتك",
            'data' => ['match_id' => $match->id],
        ]);

        return $this->success(null, 'تم مغادرة المباراة بنجاح');
    }

    public function players($id)
    {
        $match = Match::with('players.user')->find($id);

        if (!$match) {
            return $this->error('المباراة غير موجودة', 404);
        }

        return $this->success($match->players->map(function ($player) {
            return [
                'id' => (string) $player->id,
                'userId' => 'usr_' . $player->user_id,
                'name' => $player->user->name,
                'avatar' => $player->user->avatar,
                'position' => $player->user->position,
                'skillLevel' => $player->user->skill_level,
                'isOrganizer' => $player->is_organizer,
                'joinedAt' => $player->created_at->toIso8601String(),
            ];
        }));
    }

    private function formatMatch($match)
    {
        return [
            'id' => (string) $match->id,
            'stadiumId' => (string) $match->stadium_id,
            'stadiumName' => $match->stadium->name,
            'stadiumImage' => $match->stadium->image,
            'stadiumAddress' => $match->stadium->address,
            'date' => $match->date->format('Y-m-d'),
            'time' => $match->time,
            'fieldSize' => $match->field_size,
            'skillLevel' => $match->skill_level,
            'slotsNeeded' => $match->slots_needed,
            'maxPlayers' => $match->max_players,
            'currentPlayers' => $match->current_players,
            'pricePerPlayer' => $match->price_per_player,
            'organizer' => [
                'id' => 'usr_' . $match->organizer->id,
                'name' => $match->organizer->name,
                'avatar' => $match->organizer->avatar,
            ],
            'status' => $match->status,
            'createdAt' => $match->created_at->toIso8601String(),
        ];
    }
}
