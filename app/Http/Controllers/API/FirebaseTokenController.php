<?php

namespace App\Http\Controllers\API;

use App\Helper\Helper;
use App\Http\Controllers\Controller;
use App\Http\Resources\FirebaseResource;
use App\Models\FirebaseTokens;
use App\Models\User;
use App\Traits\apiresponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class FirebaseTokenController extends Controller
{
    use apiresponse;


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'device_id' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }
        //first delete existing token
        $firebase = FirebaseTokens::where('user_id', auth('api')->user()->id)->where('device_id', $request->device_id);
        if ($firebase) {
            $firebase->delete();
        }
        try {
            $data = new FirebaseTokens();
            $data->user_id = auth('api')->user()->id;
            $data->token = $request->token;
            $data->device_id = $request->device_id;
            $data->status = "active";
            $data->save();
            return response()->json([
                'status' => true,
                'message' => 'Token saved successfully',
                'data' => $data,
                'code' => 200,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'No records found',
                'code' => 418,
                'data' => [],
            ], 418);
        }
    }




    // public function store(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'user_id' => 'nullable|exists:users,id',
    //         'token' => 'required|string',
    //         'device_id' => 'required|string',
    //         'is_active' => 'nullable|boolean',
    //     ]);
    //     if ($validator->fails()) {
    //         return $this->error([], $validator->errors()->first(), 400);
    //     }
    //     try {
    //         FirebaseTokens::where('user_id', $request->user_id)->where('device_id', $request->device_id)->delete();
    //         $data = FirebaseTokens::create([
    //             'user_id' => $request->user_id,
    //             'token' => $request->token,
    //             'device_id' => $request->device_id,
    //             'is_active' => $request->is_active ?? true,
    //         ]);
    //         return $this->success(new FirebaseResource($data), 'Token saved successfully');
    //     } catch (\Exception $e) {
    //         return $this->error([], 'An error occurred: ' . $e->getMessage(), 500);
    //     }
    // }




    public function getToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }
        $user_id = auth('api')->user()->id;
        $device_id = $request->device_id;
        $data = FirebaseTokens::where('user_id', $user_id)->where('device_id', $device_id)->first();
        if (!$data) {
            return response()->json([
                'status' => false,
                'message' => 'No records found',
                'code' => 404,
                'data' => [],
            ], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'Token fetched successfully',
            'data' => $data,
            'code' => 200,
        ], 200);
    }


    // public function getToken(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'user_id' => 'required|integer',
    //         'device_id' => 'required|string',
    //     ]);
    //     if ($validator->fails()) {
    //         return $this->error([], $validator->errors()->first(), 400);
    //     }
    //     $data = FirebaseTokens::where('user_id', $request->user_id)->where('device_id', $request->device_id)->first();
    //     if (!$data) {
    //         return $this->error([], 'No records found', 404);
    //     }
    //     return $this->success(new FirebaseResource($data), 'Token fetched successfully');
    // }




    public function deleteToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }
        $firebase = FirebaseTokens::where('user_id', auth('api')->user()->id)->where('device_id', $request->device_id);
        if ($firebase) {
            $firebase->delete();
            return response()->json([
                'status' => true,
                'message' => 'Token deleted successfully',
                'code' => 200,
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'No records found',
                'code' => 404,
            ], 404);
        }
    }



    // public function deleteToken(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'user_id' => 'required|integer',
    //         'device_id' => 'required|string',
    //     ]);
    //     if ($validator->fails()) {
    //         return $this->error([], $validator->errors()->first(), 400);
    //     }
    //     $deleted = FirebaseTokens::where('user_id', $request->user_id)->where('device_id', $request->device_id)->delete();
    //     if ($deleted) {
    //         return $this->success([], 'Token deleted successfully');
    //     } else {
    //         return $this->error([], 'No records found', 404);
    //     }
    // }



    public function test()
    {
        $user = User::find(auth('api')->user()->id);
        if ($user->firebaseTokens) {
            $notifyData = [
                'title' => "test title",
                'body' => "test body",
                // 'icon' => env('APP_ICON')
            ];
            foreach ($user->firebaseTokens as $firebaseToken) {
                Helper::sendNotifyMobile($firebaseToken->token, $notifyData);
            }
        }
        return response()->json([
            'status' => true,
            'message' => 'Token saved successfully',
            'data' => $user->firebaseTokens,
            'code' => 200,
        ], 200);
    }

}