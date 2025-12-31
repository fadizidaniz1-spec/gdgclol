<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Stadium;
use App\Models\TimeSlot;
use App\Models\Review;
use Illuminate\Http\Request;

class StadiumController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'latitude' => 'sometimes|numeric',
            'longitude' => 'sometimes|numeric',
            'radius' => 'sometimes|integer|min:1|max:100',
            'fieldSize' => 'sometimes|in:5v5,7v7,11v11',
            'maxPrice' => 'sometimes|integer|min:0',
            'sortBy' => 'sometimes|in:distance,price,rating',
            'page' => 'sometimes|integer|min:1',
            'limit' => 'sometimes|integer|min:1|max:50',
        ]);

        $query = Stadium::active();

        // Filter by location
        if ($request->has('latitude') && $request->has('longitude')) {
            $radius = $request->radius ?? 10;
            $query->nearby($request->latitude, $request->longitude, $radius);
        }

        // Filter by field size
        if ($request->has('fieldSize')) {
            $query->where('field_size', $request->fieldSize);
        }

        // Filter by max price
        if ($request->has('maxPrice')) {
            $query->where('price_per_hour', '<=', $request->maxPrice);
        }

        // Sorting
        $sortBy = $request->sortBy ?? 'distance';
        switch ($sortBy) {
            case 'price':
                $query->orderBy('price_per_hour');
                break;
            case 'rating':
                $query->orderByDesc('rating');
                break;
            default:
                if (!$request->has('latitude')) {
                    $query->orderByDesc('rating');
                }
                break;
        }

        $limit = $request->limit ?? 20;
        $stadiums = $query->paginate($limit);

        $data = $stadiums->map(function ($stadium) {
            return [
                'id' => (string) $stadium->id,
                'name' => $stadium->name,
                'address' => $stadium->address,
                'latitude' => (float) $stadium->latitude,
                'longitude' => (float) $stadium->longitude,
                'distance' => $stadium->distance ?? null,
                'fieldSize' => $stadium->field_size,
                'pricePerHour' => $stadium->price_per_hour,
                'rating' => (float) $stadium->rating,
                'image' => $stadium->image,
                'isOpen' => $stadium->isOpen(),
            ];
        });

        return $this->paginated($data, [
            'page' => $stadiums->currentPage(),
            'limit' => $stadiums->perPage(),
            'total' => $stadiums->total(),
            'totalPages' => $stadiums->lastPage(),
        ]);
    }

    public function show($id)
    {
        $stadium = Stadium::find($id);

        if (!$stadium) {
            return $this->error('الملعب غير موجود', 404);
        }

        $totalReviews = $stadium->reviews()->count();

        return $this->success([
            'id' => (string) $stadium->id,
            'name' => $stadium->name,
            'description' => $stadium->description,
            'address' => $stadium->address,
            'latitude' => (float) $stadium->latitude,
            'longitude' => (float) $stadium->longitude,
            'fieldSize' => $stadium->field_size,
            'pricePerHour' => $stadium->price_per_hour,
            'rating' => (float) $stadium->rating,
            'image' => $stadium->image,
            'images' => $stadium->images ?? [],
            'amenities' => $stadium->amenities ?? [],
            'openingHours' => [
                'open' => $stadium->opening_hour,
                'close' => $stadium->closing_hour,
            ],
            'contactPhone' => $stadium->contact_phone,
            'totalReviews' => $totalReviews,
            'isOpen' => $stadium->isOpen(),
        ]);
    }

    public function availability(Request $request, $id)
    {
        $request->validate([
            'date' => 'required|date|after_or_equal:today',
        ]);

        $stadium = Stadium::find($id);

        if (!$stadium) {
            return $this->error('الملعب غير موجود', 404);
        }

        $date = $request->date;
        
        // Get or generate time slots
        $slots = TimeSlot::where('stadium_id', $id)
            ->where('date', $date)
            ->get();

        if ($slots->isEmpty()) {
            // Generate default slots
            $slots = $this->generateDefaultSlots($stadium, $date);
        }

        return $this->success([
            'date' => $date,
            'slots' => $slots->map(function ($slot) {
                return [
                    'time' => $slot->time,
                    'available' => $slot->is_available,
                    'price' => $slot->price,
                ];
            }),
        ]);
    }

    private function generateDefaultSlots($stadium, $date)
    {
        $slots = [];
        $openHour = (int) substr($stadium->opening_hour, 0, 2);
        $closeHour = (int) substr($stadium->closing_hour, 0, 2);

        for ($hour = $openHour; $hour < $closeHour; $hour++) {
            $time = sprintf('%02d:00', $hour);
            $slots[] = TimeSlot::create([
                'stadium_id' => $stadium->id,
                'date' => $date,
                'time' => $time,
                'is_available' => true,
                'price' => $stadium->price_per_hour,
            ]);
        }

        return collect($slots);
    }

    public function reviews($id)
    {
        $stadium = Stadium::find($id);

        if (!$stadium) {
            return $this->error('الملعب غير موجود', 404);
        }

        $reviews = $stadium->reviews()->with('user')->latest()->get();

        return $this->success($reviews->map(function ($review) {
            return [
                'id' => (string) $review->id,
                'userId' => 'usr_' . $review->user_id,
                'userName' => $review->user->name,
                'userAvatar' => $review->user->avatar,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'createdAt' => $review->created_at->toIso8601String(),
            ];
        }));
    }

    public function addReview(Request $request, $id)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'sometimes|string|max:500',
        ]);

        $stadium = Stadium::find($id);

        if (!$stadium) {
            return $this->error('الملعب غير موجود', 404);
        }

        $user = $request->user();

        // Check if user already reviewed
        $existingReview = Review::where('user_id', $user->id)
            ->where('stadium_id', $id)
            ->first();

        if ($existingReview) {
            return $this->error('لقد قمت بتقييم هذا الملعب مسبقاً', 400);
        }

        $review = Review::create([
            'user_id' => $user->id,
            'stadium_id' => $id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        // Update stadium rating
        $avgRating = Review::where('stadium_id', $id)->avg('rating');
        $stadium->update(['rating' => round($avgRating, 2)]);

        return $this->success([
            'id' => (string) $review->id,
            'userId' => 'usr_' . $user->id,
            'userName' => $user->name,
            'userAvatar' => $user->avatar,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'createdAt' => $review->created_at->toIso8601String(),
        ], 'تم إضافة التقييم بنجاح', 201);
    }
}
