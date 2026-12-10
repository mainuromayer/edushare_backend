<?php

namespace App\Http\Controllers\API;

use App\Helper\Helper;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\apiresponse;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;


class UserAuthController extends Controller
{
    use apiresponse;
    /**
     * Register a new user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        // Validate incoming request
        $validator = Validator::make($request->all(), [
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'name' => ['required', 'string', 'max:250'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'date_of_birth' => ['nullable', 'date']
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors(), 422);
        }

        DB::beginTransaction();

        try {
            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->date_of_birth = $request->date_of_birth;
            $user->user_type = 'user';

            // Set default values
            $user->avatar = 'uploads/users/user.png';
            $user->status = 'active';
            $user->is_admin = $request->user_type === 'admin' ? 1 : 0;

            // Handle photo upload
            if ($request->hasFile('avatar')) {
                $photoUrl = Helper::fileUpload($request->file('avatar'), 'users', $user->name . "-" . time());
                if ($photoUrl) {
                    $user->avatar = $photoUrl;
                }
            }

            $user->save();

            // Generate OTP for email verification
            $this->generateOtp($user);

            DB::commit();
            return $this->success([
                'email' => $user->email,
                'otp' => $user->otp,
            ], 'Check your email to verify your account');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('User registration failed: ' . $e->getMessage());
            return $this->error([], 'Failed to register user: ' . $e->getMessage(), 500);
        }
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors(), 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return $this->error([], 'User not found', 404);
        }

        if ($user->email_verified_at && !$user->password) {
            // Generate a JWT token for password setting
            $setToken = $this->generateSetToken($user, 'set_password');
            return $this->success([
                'set_token' => $setToken,
                'email_verified_at' => $user->email_verified_at
            ], 'Email is verified. Use the token to set your password.', 200);
        }

        if (!$user->password) {
            $this->generateOtp($user);
            return $this->success([
                'email' => $user->email,
                'otp' => $user->otp,
                'email_verified_at' => $user->email_verified_at
            ], 'Check your email to verify and set your password', 200);
        }

        $credentials = $request->only('email', 'password');
        if (!$token = JWTAuth::attempt($credentials)) {
            return $this->error([], 'Invalid credentials', 401);
        }

        if ($user->email_verified_at == null) {
            $this->generateOtp($user);
            return $this->success([], 'Check your email to verify your account', 200);
        }

        return $this->success([
            'token' => $this->respondWithToken($token),
            'user' => $user->only('id', 'first_name', 'last_name', 'email', 'date_of_birth'),
            'email_verified_at' => $user->email_verified_at
        ], 'User logged in successfully.', 200);
    }


    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return $this->error([], 'User not found', 404);
        }

        $this->generateOtp($user);
        return $this->success([
            'email' => $user->email,
            'otp' => $user->otp,
        ], 'Check your email for password reset OTP', 200);
    }

    /**
     * Reset Password Controller
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function setPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'password' => 'required|string|min:8|confirmed',
            'set_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors(), 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return $this->error([], 'User not found', 404);
        }

        try {
            JWTAuth::setToken($request->set_token);
            $payload = JWTAuth::getPayload();
            if ($payload['sub'] != $user->id || ($payload['action'] != 'set_password' && $payload['action'] != 'forgot_password')) {
                return $this->error([], 'Invalid or expired set token.', 400);
            }
        } catch (JWTException $e) {
            return $this->error([], 'Invalid or expired set token.', 400);
        }

        $user->password = Hash::make($request->password);
        $user->save();


        $token = JWTAuth::fromUser($user);

        if ($user->email_verified_at == null) {
            $user->email_verified_at = now();
            $user->save();
        }

        return $this->success([
            'token' => $this->respondWithToken($token),
            'user' => $user->only('id', 'name', 'email', 'date_of_birth'),
            'email_verified_at' => $user->email_verified_at
        ], 'Password set and user authenticated successfully.', 200);
    }

    // Resend Otp
    public function resendOtp(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'action' => 'required|in:email_verification,forgot_password',
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return $this->error([], 'User not found', 404);
        }

        // Check for email verification
        if ($request->action === 'email_verification') {
            if ($user->email_verified_at) {
                return $this->error([], 'Email is already verified.', 400);
            }
            $this->generateOtp($user);
            return $this->success([
                'email' => $user->email,
                'otp' => $user->otp,
            ], 'OTP for email verification resent successfully. Check your email.', 200);
        }

        // Check for forgot password
        if ($request->action === 'forgot_password') {
            $this->generateOtp($user);
            return $this->success([
                'email' => $user->email,
                'otp' => $user->otp,
            ], 'OTP for password reset resent successfully. Check your email.', 200);
        }

        return $this->error([], 'Invalid action specified.', 400);
    }


    public function varifyOtpWithOutAuth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|numeric|digits:6',
            'action' => 'required|in:email_verification,forgot_password',
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors(), 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return $this->error([], 'User not found', 404);
        }

        if ($request->action == 'email_verification') {
            if ($user->email_verified_at) {
                return $this->error([], 'Email already verified.', 400);
            }
            if ((int) $request->otp !== (int) $user->otp) {
                return $this->error([], 'Invalid OTP!', 400);
            }
            if ($user->otp_created_at && now()->gt(Carbon::parse($user->otp_created_at)->addMinutes(15))) {
                return $this->error([], 'OTP has expired.', 400);
            }

            $user->otp = null;
            $user->otp_created_at = null;
            $user->otp_expires_at = null;
            $user->save();

            $setToken = $this->generateSetToken($user, 'set_password');
            return $this->success(['set_token' => $setToken], 'Email verified successfully. Use the token to set your password.', 200);
        }

        if ($request->action == 'forgot_password') {
            if ((int) $request->otp !== (int) $user->otp) {
                return $this->error([], 'Invalid OTP!', 400);
            }
            if ($user->otp_created_at && now()->gt(Carbon::parse($user->otp_created_at)->addMinutes(15))) {
                return $this->error([], 'OTP has expired.', 400);
            }
            $setToken = $this->generateSetToken($user, 'forgot_password');
            $user->otp = null;
            $user->otp_created_at = null;
            $user->otp_expires_at = null;
            $user->save();
            return $this->success(['set_token' => $setToken], 'OTP verified successfully. Use the token to set your password.', 200);
        }
    }

    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            auth()->logout();
            return $this->success([], 'Successfully logged out', 200);
        } catch (Exception $e) {
            return $this->error([], "Logout failed, please try again.", 400);
        }
    }

    public function me()
    {
        $user = Auth::user();

        return $this->success([
            'id' => $user->id,
            'user_type' => $user->user_type,
            'avatar' => $user->avatar,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'date_of_birth' => $user->date_of_birth?->format('Y-m-d'),
            'description' => $user->description,
            'street_address' => $user->street_address,
            'city' => $user->city,
            'country' => $user->country,
            'zip_code' => $user->zip_code,
        ], 'User retrieved successfully', 200);
    }

    public function refresh()
    {
        try {
            $newToken = JWTAuth::refresh(JWTAuth::getToken());
            return $this->success([
                'access_token' => $newToken,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60,
            ], 'Token refreshed successfully', 200);
        } catch (Exception $e) {
            return $this->error([], $e->getMessage(), 400);
        }
    }

    protected function respondWithToken($token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ]);
    }


}
