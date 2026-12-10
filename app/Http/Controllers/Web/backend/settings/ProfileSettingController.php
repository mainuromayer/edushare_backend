<?php

namespace App\Http\Controllers\Web\backend\settings;

use Exception;
use App\Models\User;
use App\Helper\Helper;
use App\Services\Service;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileSettingController extends Controller
{

    public function index(Request $request)
    {

        return view('backend.layout.setting.profileSettings');
    }

    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . Auth::id(),
        ]);


        if ($validator->fails()) {
            return redirect()->back()->with([
                'error' => $validator->errors()->first(),
                'type' => 'profile'
            ]);
        }

        try {
            $data = $request->all();

            User::find(Auth::id())->update($data);

            flash()->success('Profile updated successfully.');

            return redirect()->back();
        } catch (Exception $e) {
            flash()->error($e->getMessage());
            return redirect()->back();
        }
    }

    public function updatePassword(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'old_password' => 'required|string',
            'password' => 'required|string|confirmed',
        ]);


        if ($validator->fails()) {
            return redirect()->back()->with([
                'error' => $validator->errors()->first(),
                'type' => 'password'
            ]);
        }

        // dd($validatedData);

        try {

            if (!Hash::check($request->old_password, Auth::user()->password)) {
                throw new Exception('Old password does not match.');
            }

            $user = User::find(Auth::id());
            $user->password = Hash::make($request->password);
            $user->save();

            flash()->success('Password updated successfully.');
            return redirect()->route('profile');
        } catch (Exception $e) {
            flash()->error($e->getMessage());
            return redirect()->back();
        }
    }

    public function updateProfilePicture(Request $request)
    {
        $request->validate([
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif,svg|max:20480',
            'profile_picture' => 'nullable|string',
        ]);

        try {
            $user = User::find(Auth::id());
            $dir = public_path('uploads/profile_pictures/admins');
            if (!File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            if ($request->hasFile('avatar')) {
                if ($user->avatar && $user->avatar != 'user.png' && File::exists(public_path($user->avatar))) {
                    File::delete(public_path($user->avatar));
                }

                $file = $request->file('avatar');
                $filename = 'profile_picture_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($dir, $filename);
                $path = 'uploads/profile_pictures/admins/' . $filename;

                $user->avatar = $path;
                $user->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Profile picture updated successfully.',
                    'image_url' => asset($path),
                ], 200);
            }

            // Decode base64 string fallback
            $base64Image = $request->input('profile_picture');
            if ($base64Image && preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
                $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
                $type = strtolower($type[1]);

                if (!in_array($type, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid image format. Allowed formats: jpeg, png, jpg, webp, gif, svg.',
                    ], 422);
                }

                $imageData = base64_decode($base64Image);
                if ($imageData === false) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid base64 data.',
                    ], 422);
                }

                if (strlen($imageData) > 20 * 1024 * 1024) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The profile picture may not be greater than 20 megabytes.',
                    ], 422);
                }

                if ($user->avatar && $user->avatar != 'user.png' && File::exists(public_path($user->avatar))) {
                    File::delete(public_path($user->avatar));
                }

                $filename = 'profile_picture_' . uniqid() . '.' . $type;
                $path = 'uploads/profile_pictures/admins/' . $filename;
                file_put_contents(public_path($path), $imageData);

                $user->avatar = $path;
                $user->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Profile picture updated successfully.',
                    'image_url' => asset($path),
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Please select a valid image file.',
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }


}
