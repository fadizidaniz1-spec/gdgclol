<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Otp;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    protected $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'phoneNumber' => 'required|string|regex:/^\+[0-9]{10,15}$/',
        ]);

        $phoneNumber = $request->phoneNumber;

        // Check rate limiting
        $recentOtp = Otp::where('phone_number', $phoneNumber)
            ->where('created_at', '>', now()->subMinutes(1))
            ->first();

        if ($recentOtp) {
            return $this->error('يرجى الانتظار قبل طلب رمز جديد', 429);
        }

        // Generate OTP
        $otpCode = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        // Store OTP
        Otp::where('phone_number', $phoneNumber)->delete();
        Otp::create([
            'phone_number' => $phoneNumber,
            'otp' => $otpCode,
            'expires_at' => now()->addMinutes(5),
        ]);

        // Send SMS (in production)
        // $this->smsService->send($phoneNumber, "رمز التحقق الخاص بك: $otpCode");

        return $this->success([
            'expiresIn' => 300,
        ], 'تم إرسال رمز التحقق بنجاح');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phoneNumber' => 'required|string',
            'otp' => 'required|string|size:4',
        ]);

        $otp = Otp::where('phone_number', $request->phoneNumber)
            ->where('verified', false)
            ->latest()
            ->first();

        if (!$otp || !$otp->isValid($request->otp)) {
            return $this->error('رمز التحقق غير صحيح أو منتهي الصلاحية', 401);
        }

        // Mark OTP as verified
        $otp->update(['verified' => true]);

        // Find or create user
        $user = User::firstOrCreate(
            ['phone_number' => $request->phoneNumber],
            ['name' => null, 'profile_complete' => false]
        );

        // Create tokens
        $accessToken = $user->createToken('access_token', ['*'], now()->addMinutes(60))->plainTextToken;
        $refreshToken = Str::random(64);

        return $this->success([
            'accessToken' => $accessToken,
            'refreshToken' => $refreshToken,
            'user' => [
                'id' => 'usr_' . $user->id,
                'phoneNumber' => $user->phone_number,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'position' => $user->position,
                'skillLevel' => $user->skill_level,
                'profileComplete' => $user->profile_complete,
                'createdAt' => $user->created_at->toIso8601String(),
            ],
        ], 'تم تسجيل الدخول بنجاح');
    }

    public function refreshToken(Request $request)
    {
        $request->validate([
            'refreshToken' => 'required|string',
        ]);

        $user = $request->user();
        
        if (!$user) {
            return $this->error('غير مصرح', 401);
        }

        // Revoke old tokens
        $user->tokens()->delete();

        // Create new tokens
        $accessToken = $user->createToken('access_token', ['*'], now()->addMinutes(60))->plainTextToken;
        $refreshToken = Str::random(64);

        return $this->success([
            'accessToken' => $accessToken,
            'refreshToken' => $refreshToken,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'تم تسجيل الخروج بنجاح');
    }
}
