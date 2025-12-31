<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = Notification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return $this->success($notifications->map(function ($notification) {
            return [
                'id' => (string) $notification->id,
                'type' => $notification->type,
                'title' => $notification->title,
                'body' => $notification->body,
                'data' => $notification->data,
                'read' => $notification->read,
                'createdAt' => $notification->created_at->toIso8601String(),
            ];
        }));
    }

    public function registerDevice(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'platform' => 'required|in:ios,android',
        ]);

        $user = $request->user();

        // Remove old device with same token
        Device::where('token', $request->token)->delete();

        // Create new device
        Device::create([
            'user_id' => $user->id,
            'token' => $request->token,
            'platform' => $request->platform,
        ]);

        return $this->success(null, 'تم تسجيل الجهاز بنجاح');
    }

    public function markAsRead(Request $request, $id)
    {
        $user = $request->user();
        $notification = Notification::where('user_id', $user->id)->find($id);

        if (!$notification) {
            return $this->error('الإشعار غير موجود', 404);
        }

        $notification->update(['read' => true]);

        return $this->success(null, 'تم تحديث الإشعار');
    }

    public function markAllAsRead(Request $request)
    {
        $user = $request->user();
        Notification::where('user_id', $user->id)
            ->where('read', false)
            ->update(['read' => true]);

        return $this->success(null, 'تم تحديث جميع الإشعارات');
    }
}
