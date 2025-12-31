<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        return $this->success([
            'id' => 'usr_' . $user->id,
            'phoneNumber' => $user->phone_number,
            'name' => $user->name,
            'avatar' => $user->avatar,
            'position' => $user->position,
            'skillLevel' => $user->skill_level,
            'profileComplete' => $user->profile_complete,
            'createdAt' => $user->created_at->toIso8601String(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'position' => 'sometimes|in:goalkeeper,defender,midfielder,forward',
            'skillLevel' => 'sometimes|in:beginner,intermediate,advanced,professional',
        ]);

        $user = $request->user();

        if ($request->has('name')) {
            $user->name = $request->name;
        }
        if ($request->has('position')) {
            $user->position = $request->position;
        }
        if ($request->has('skillLevel')) {
            $user->skill_level = $request->skillLevel;
        }

        // Check if profile is complete
        if ($user->name && $user->position && $user->skill_level) {
            $user->profile_complete = true;
        }

        $user->save();

        return $this->success([
            'id' => 'usr_' . $user->id,
            'phoneNumber' => $user->phone_number,
            'name' => $user->name,
            'avatar' => $user->avatar,
            'position' => $user->position,
            'skillLevel' => $user->skill_level,
            'profileComplete' => $user->profile_complete,
            'createdAt' => $user->created_at->toIso8601String(),
        ], 'تم تحديث الملف الشخصي بنجاح');
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user = $request->user();

        // Delete old avatar
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Store new avatar
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->avatar = Storage::url($path);
        $user->save();

        return $this->success([
            'avatarUrl' => $user->avatar,
        ], 'تم رفع الصورة بنجاح');
    }

    public function getNotificationSettings(Request $request)
    {
        $user = $request->user();
        $settings = $user->notificationSettings ?? NotificationSetting::create([
            'user_id' => $user->id,
            'booking_updates' => true,
            'match_invites' => true,
            'promotions' => false,
            'reminders' => true,
            'chat_messages' => true,
        ]);

        return $this->success([
            'bookingUpdates' => $settings->booking_updates,
            'matchInvites' => $settings->match_invites,
            'promotions' => $settings->promotions,
            'reminders' => $settings->reminders,
            'chatMessages' => $settings->chat_messages,
        ]);
    }

    public function updateNotificationSettings(Request $request)
    {
        $request->validate([
            'bookingUpdates' => 'sometimes|boolean',
            'matchInvites' => 'sometimes|boolean',
            'promotions' => 'sometimes|boolean',
            'reminders' => 'sometimes|boolean',
            'chatMessages' => 'sometimes|boolean',
        ]);

        $user = $request->user();
        $settings = $user->notificationSettings ?? new NotificationSetting(['user_id' => $user->id]);

        $settings->fill([
            'booking_updates' => $request->bookingUpdates ?? $settings->booking_updates ?? true,
            'match_invites' => $request->matchInvites ?? $settings->match_invites ?? true,
            'promotions' => $request->promotions ?? $settings->promotions ?? false,
            'reminders' => $request->reminders ?? $settings->reminders ?? true,
            'chat_messages' => $request->chatMessages ?? $settings->chat_messages ?? true,
        ]);
        $settings->save();

        return $this->success([
            'bookingUpdates' => $settings->booking_updates,
            'matchInvites' => $settings->match_invites,
            'promotions' => $settings->promotions,
            'reminders' => $settings->reminders,
            'chatMessages' => $settings->chat_messages,
        ], 'تم تحديث إعدادات الإشعارات');
    }
}
