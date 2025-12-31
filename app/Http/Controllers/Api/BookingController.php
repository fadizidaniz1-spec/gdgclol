<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Stadium;
use App\Models\TimeSlot;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => 'sometimes|in:pending,confirmed,cancelled,completed',
        ]);

        $user = $request->user();
        $query = Booking::with('stadium')->where('user_id', $user->id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $bookings = $query->orderByDesc('date')->get();

        return $this->success($bookings->map(function ($booking) {
            return [
                'id' => (string) $booking->id,
                'stadiumId' => (string) $booking->stadium_id,
                'stadiumName' => $booking->stadium->name,
                'stadiumImage' => $booking->stadium->image,
                'date' => $booking->date->format('Y-m-d'),
                'startTime' => $booking->start_time,
                'endTime' => $booking->end_time,
                'duration' => $booking->duration,
                'totalPrice' => $booking->total_price,
                'status' => $booking->status,
                'paymentStatus' => $booking->payment_status,
                'createdAt' => $booking->created_at->toIso8601String(),
            ];
        }));
    }

    public function store(Request $request)
    {
        $request->validate([
            'stadiumId' => 'required|exists:stadiums,id',
            'date' => 'required|date|after_or_equal:today',
            'startTime' => 'required|date_format:H:i',
            'duration' => 'required|integer|min:1|max:4',
            'notes' => 'sometimes|string|max:500',
        ]);

        $user = $request->user();
        $stadium = Stadium::find($request->stadiumId);

        // Check availability
        $slot = TimeSlot::where('stadium_id', $request->stadiumId)
            ->where('date', $request->date)
            ->where('time', $request->startTime)
            ->first();

        if ($slot && !$slot->is_available) {
            return $this->error('هذا الوقت غير متاح', 400);
        }

        // Calculate end time and total price
        $startHour = (int) substr($request->startTime, 0, 2);
        $endHour = $startHour + $request->duration;
        $endTime = sprintf('%02d:00', $endHour);
        $totalPrice = $stadium->price_per_hour * $request->duration;

        // Create booking
        $booking = Booking::create([
            'user_id' => $user->id,
            'stadium_id' => $request->stadiumId,
            'date' => $request->date,
            'start_time' => $request->startTime,
            'end_time' => $endTime,
            'duration' => $request->duration,
            'total_price' => $totalPrice,
            'status' => Booking::STATUS_PENDING,
            'payment_status' => Booking::PAYMENT_PENDING,
            'notes' => $request->notes,
        ]);

        // Mark time slots as unavailable
        for ($i = 0; $i < $request->duration; $i++) {
            $time = sprintf('%02d:00', $startHour + $i);
            TimeSlot::updateOrCreate(
                [
                    'stadium_id' => $request->stadiumId,
                    'date' => $request->date,
                    'time' => $time,
                ],
                ['is_available' => false, 'price' => $stadium->price_per_hour]
            );
        }

        // Create notification
        Notification::create([
            'user_id' => $user->id,
            'type' => Notification::TYPE_BOOKING,
            'title' => 'حجز جديد',
            'body' => "تم إنشاء حجز جديد في {$stadium->name}",
            'data' => ['booking_id' => $booking->id],
        ]);

        return $this->success([
            'id' => (string) $booking->id,
            'stadiumId' => (string) $booking->stadium_id,
            'stadiumName' => $stadium->name,
            'stadiumImage' => $stadium->image,
            'date' => $booking->date->format('Y-m-d'),
            'startTime' => $booking->start_time,
            'endTime' => $booking->end_time,
            'duration' => $booking->duration,
            'totalPrice' => $booking->total_price,
            'status' => $booking->status,
            'paymentStatus' => $booking->payment_status,
            'createdAt' => $booking->created_at->toIso8601String(),
        ], 'تم إنشاء الحجز بنجاح', 201);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $booking = Booking::with('stadium')->where('user_id', $user->id)->find($id);

        if (!$booking) {
            return $this->error('الحجز غير موجود', 404);
        }

        return $this->success([
            'id' => (string) $booking->id,
            'stadiumId' => (string) $booking->stadium_id,
            'stadiumName' => $booking->stadium->name,
            'stadiumImage' => $booking->stadium->image,
            'date' => $booking->date->format('Y-m-d'),
            'startTime' => $booking->start_time,
            'endTime' => $booking->end_time,
            'duration' => $booking->duration,
            'totalPrice' => $booking->total_price,
            'status' => $booking->status,
            'paymentStatus' => $booking->payment_status,
            'paymentMethod' => $booking->payment_method,
            'transactionId' => $booking->transaction_id,
            'cancellationReason' => $booking->cancellation_reason,
            'notes' => $booking->notes,
            'createdAt' => $booking->created_at->toIso8601String(),
            'stadium' => [
                'id' => (string) $booking->stadium->id,
                'name' => $booking->stadium->name,
                'address' => $booking->stadium->address,
                'latitude' => (float) $booking->stadium->latitude,
                'longitude' => (float) $booking->stadium->longitude,
                'fieldSize' => $booking->stadium->field_size,
                'pricePerHour' => $booking->stadium->price_per_hour,
                'rating' => (float) $booking->stadium->rating,
                'image' => $booking->stadium->image,
                'isOpen' => $booking->stadium->isOpen(),
            ],
        ]);
    }

    public function cancel(Request $request, $id)
    {
        $request->validate([
            'reason' => 'sometimes|string|max:500',
        ]);

        $user = $request->user();
        $booking = Booking::where('user_id', $user->id)->find($id);

        if (!$booking) {
            return $this->error('الحجز غير موجود', 404);
        }

        if (!$booking->canBeCancelled()) {
            return $this->error('لا يمكن إلغاء هذا الحجز', 400);
        }

        // Release time slots
        $startHour = (int) substr($booking->start_time, 0, 2);
        for ($i = 0; $i < $booking->duration; $i++) {
            $time = sprintf('%02d:00', $startHour + $i);
            TimeSlot::where('stadium_id', $booking->stadium_id)
                ->where('date', $booking->date)
                ->where('time', $time)
                ->update(['is_available' => true]);
        }

        $booking->update([
            'status' => Booking::STATUS_CANCELLED,
            'cancellation_reason' => $request->reason,
        ]);

        // Create notification
        Notification::create([
            'user_id' => $user->id,
            'type' => Notification::TYPE_BOOKING,
            'title' => 'تم إلغاء الحجز',
            'body' => 'تم إلغاء حجزك بنجاح',
            'data' => ['booking_id' => $booking->id],
        ]);

        return $this->success(null, 'تم إلغاء الحجز بنجاح');
    }

    public function payment(Request $request, $id)
    {
        $request->validate([
            'paymentMethod' => 'required|in:cash,card,ccp,baridi_mob',
            'cardToken' => 'required_if:paymentMethod,card|string',
        ]);

        $user = $request->user();
        $booking = Booking::where('user_id', $user->id)->find($id);

        if (!$booking) {
            return $this->error('الحجز غير موجود', 404);
        }

        if ($booking->payment_status === Booking::PAYMENT_PAID) {
            return $this->error('تم الدفع مسبقاً', 400);
        }

        // Process payment (mock implementation)
        $transactionId = 'txn_' . Str::random(16);

        $booking->update([
            'payment_method' => $request->paymentMethod,
            'payment_status' => Booking::PAYMENT_PAID,
            'transaction_id' => $transactionId,
            'status' => Booking::STATUS_CONFIRMED,
        ]);

        // Create notification
        Notification::create([
            'user_id' => $user->id,
            'type' => Notification::TYPE_PAYMENT,
            'title' => 'تم الدفع بنجاح',
            'body' => "تم تأكيد دفع {$booking->total_price} دج",
            'data' => ['booking_id' => $booking->id, 'transaction_id' => $transactionId],
        ]);

        return $this->success([
            'success' => true,
            'transactionId' => $transactionId,
            'status' => 'paid',
        ], 'تم الدفع بنجاح');
    }
}
