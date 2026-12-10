<?php

namespace App\Http\Controllers\API;

use Exception;
use App\Models\User;
use App\Helper\Helper;
use App\Traits\apiresponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class UserController extends Controller
{
    use apiresponse;

    public function addAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'street_address' => ['nullable', 'string'],
            'country' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'zip_code' => ['nullable', 'numeric'],
            'phone' => ['nullable', 'numeric'],
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors(), 422);
        }

        try {
            $user = JWTAuth::user();

            $user->street_address = $request->street_address ?? '';
            $user->country = $request->country ?? '';
            $user->city = $request->city ?? '';
            $user->zip_code = $request->zip_code ?? '';
            $user->phone = $request->phone ?? '';
            $user->save();

            return $this->success($user, 'User address updated successfully');
        } catch (Exception $e) {
            Log::error('User address update failed: ' . $e->getMessage());
            return $this->error([], 'Failed to update address: ' . $e->getMessage(), 500);
        }
    }


    public function updateUserInfo(Request $request)
    {
        $user = Auth::user();

        $validation = Validator::make($request->all(), [
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'name' => ['string', 'max:250'], // Removed 'nullable' to make it required
            'date_of_birth' => ['nullable', 'date'],
        ]);

        if ($validation->fails()) {
            return $this->error([], $validation->errors(), 500);
        }

        DB::beginTransaction();
        try {
            $updateData = $request->only([
                'name',
                'date_of_birth',
            ]);

            // Handle avatar upload
            if ($request->hasFile('avatar')) {
                $photoUrl = Helper::fileUpload($request->file('avatar'), 'users', $user->name . "-avatar-" . time());
                if ($photoUrl) {
                    $updateData['avatar'] = $photoUrl;

                    // Delete old avatar if it's not the default one
                    if ($user->avatar !== 'uploads/users/user.png') {
                        Helper::deleteFile($user->avatar);
                    }
                }
            }

            $user->update($updateData);
            DB::commit();

            return $this->success([
                'user' => $user->fresh(),
            ], 'Profile updated successfully');

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Profile update failed: ' . $e->getMessage());
            return $this->error([], 'Failed to update profile: ' . $e->getMessage(), 500);
        }
    }


    public function changePassword(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'current_password' => 'required|string|max:255',
            'password' => 'required|string|max:255|confirmed',
        ]);

        if ($validation->fails()) {
            return $this->error([], $validation->errors(), 500);
        }

        try {
            $user = User::where('id', Auth::id())->first();
            if (password_verify($request->current_password, $user->password)) {
                $user->password = Hash::make($request->password_confirmation);
                $user->save();
                return $this->success([], "Password changed successfully", 200);
            } else {
                return $this->error([], "Old password is incorrect", 500);
            }
        } catch (Exception $e) {
            return $this->error([], $e->getMessage(), 500);
        }
    }




    public function getMyNotifications()
    {
        $user = Auth::user();
        $notifications = $user->notifications()->latest()->get();
        return $this->success([
            'notifications' => $notifications,
        ], "Notifications fetched successfully", 200);
    }



    public function deleteUser()
    {
        $user = User::where('id', Auth::id())->first();
        if ($user) {
            $user->delete();
            return $this->success([], "User deleted successfully", 200);
        } else {
            return $this->error("User not found", 404);
        }

    }
}
