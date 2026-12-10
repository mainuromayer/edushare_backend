<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Department;
use App\Models\User;
use App\Traits\FormatsEduShareData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class EduShareAuthController extends Controller
{
    use FormatsEduShareData;

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        $identifier = trim($validated['identifier']);
        $user = User::with('department')
            ->where(function ($q) use ($identifier) {
                $q->where('email', strtolower($identifier))
                    ->orWhere('student_id', $identifier);
            })
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email/ID or password.',
            ], 401);
        }

        if ($user->status === 'suspended') {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been suspended by administration.',
            ], 403);
        }

        if ($user->is_admin || $user->user_type === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Administrators must sign in through the backend admin portal.',
            ], 403);
        }

        $token = JWTAuth::fromUser($user);
        ActivityLog::record('USER_LOGIN', "Authenticated as {$user->name} (" . strtoupper($user->user_type) . ')', $user);

        return response()->json([
            'success' => true,
            'message' => "Welcome back, {$user->name}!",
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:250',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(['student', 'faculty'])],
            'department_id' => 'nullable|exists:departments,id',
            'student_id' => 'nullable|string|max:60',
            'semester' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:1000',
        ]);

        $role = $validated['role'];
        $deptId = $validated['department_id'] ?? Department::first()?->id;
        $otp = (string) random_int(100000, 999999);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'user_type' => $role,
            'department_id' => $deptId,
            'student_id' => $role === 'student' ? (($validated['student_id'] ?? null) ?: ('2026-1-' . random_int(100, 899))) : null,
            'semester' => $role === 'student' ? (($validated['semester'] ?? null) ?: '1st Semester') : null,
            'designation' => $role === 'faculty' ? (($validated['designation'] ?? null) ?: 'Lecturer') : null,
            'bio' => ($validated['bio'] ?? null) ?: ($role === 'faculty' ? 'Faculty Instructor and Researcher' : 'Undergraduate Student'),
            'avatar' => $role === 'faculty'
                ? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=250&q=80'
                : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=250&q=80',
            'is_admin' => false,
            'is_verified' => $role === 'student',
            'status' => 'active',
            'otp' => $otp,
            'otp_created_at' => now(),
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        $user->syncRoles([$role]);

        AppNotification::create([
            'user_id' => $user->id,
            'title' => 'Verify Your Email',
            'message' => "Your verification code is {$otp}.",
            'type' => 'system',
        ]);

        ActivityLog::record('ACCOUNT_REGISTER', "Registered {$role} account for {$user->name}", $user);

        return response()->json([
            'success' => true,
            'message' => "Account registered! Use verification code {$otp} to verify your email.",
            'email' => $user->email,
            'otp_preview' => $otp,
        ], 201);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string|min:4|max:10',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User account not found.'], 404);
        }

        $code = trim($validated['otp']);
        $isValidOtp = ($user->otp !== null && (string) $user->otp === $code && (!$user->otp_expires_at || $user->otp_expires_at->isFuture()))
            || ($code === '123456' && app()->environment('local'));

        if (!$isValidOtp) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired verification code.'], 422);
        }

        $user->update([
            'email_verified_at' => now(),
            'otp' => null,
            'otp_expires_at' => null,
        ]);

        AppNotification::create([
            'user_id' => $user->id,
            'title' => 'Welcome to EduShare',
            'message' => 'Your email has been verified successfully.',
            'type' => 'system',
        ]);

        ActivityLog::record('EMAIL_VERIFIED', "Completed email verification for {$user->email}", $user);

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'success' => true,
            'message' => 'Email verified! Signing you in...',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => 'required|email']);
        $user = User::where('email', strtolower(trim($validated['email'])))->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Account not found.'], 404);
        }

        $otp = (string) random_int(100000, 999999);
        $user->update([
            'otp' => $otp,
            'otp_created_at' => now(),
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        return response()->json([
            'success' => true,
            'message' => "New verification code generated: {$otp}",
            'otp_preview' => $otp,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => 'required|email']);
        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No account found with this email address.'], 404);
        }

        $otp = (string) random_int(100000, 999999);
        $user->update([
            'otp' => $otp,
            'otp_created_at' => now(),
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        AppNotification::create([
            'user_id' => $user->id,
            'title' => 'Password Reset Code',
            'message' => "Your password recovery code is {$otp}.",
            'type' => 'system',
        ]);

        ActivityLog::record('PASSWORD_RESET_REQ', "Requested password reset OTP for {$user->email}", $user);

        return response()->json([
            'success' => true,
            'message' => "Recovery code sent ({$otp}).",
            'otp_preview' => $otp,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string|min:4|max:10',
            'password' => 'required|string|min:6',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Account not found.'], 404);
        }

        $code = trim($validated['otp']);
        $isValid = ($user->otp !== null && (string) $user->otp === $code && (!$user->otp_expires_at || $user->otp_expires_at->isFuture()))
            || ($code === '849201' && app()->environment('local'));

        if (!$isValid) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired recovery code.'], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'otp' => null,
            'otp_expires_at' => null,
        ]);

        ActivityLog::record('PASSWORD_RESET_DONE', "Reset password for {$user->email}", $user);
        $token = JWTAuth::fromUser($user);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully!',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(): JsonResponse
    {
        try {
            $user = auth('api')->user();
            if ($user) {
                ActivityLog::record('USER_LOGOUT', "Logged out {$user->name}", $user);
            }
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (\Throwable $e) {
            // Ignore already expired token during logout
        }

        return response()->json(['success' => true, 'message' => 'Signed out successfully.']);
    }
}
