<?php

use App\Models\BlockUser;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\backend\Auth;
use App\Http\Controllers\API\VipController;
use App\Http\Controllers\API\HomeController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\SparkController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\InterestController;
use App\Http\Controllers\API\RelationController;
use App\Http\Controllers\API\ReminderController;
use App\Http\Controllers\API\UserAuthController;
use App\Http\Controllers\API\BlockUserController;
use App\Http\Controllers\API\MessagingController;
use App\Http\Controllers\API\RemainderController;
use App\Http\Controllers\API\ReportUserController;
use App\Http\Controllers\API\SocialMediaController;
use App\Http\Controllers\API\VideoUploadController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\FirebaseTokenController;
use App\Http\Controllers\API\InterestCategoryController;
use App\Http\Controllers\API\EduShareAiController;
use App\Http\Controllers\API\EduShareAuthController;
use App\Http\Controllers\API\EduShareWorkspaceController;
use App\Http\Controllers\API\LandingCmsController;
use App\Http\Controllers\API\RelationCategoryController;

// Public Landing Page CMS Endpoint
Route::get('/landing-page', [LandingCmsController::class, 'index']);

// EduShare Student & Faculty Auth API
Route::prefix('auth')->controller(EduShareAuthController::class)->group(function () {
    Route::post('/login', 'login');
    Route::post('/register', 'register');
    Route::post('/verify-otp', 'verifyOtp');
    Route::post('/resend-otp', 'resendOtp');
    Route::post('/forgot-password', 'forgotPassword');
    Route::post('/reset-password', 'resetPassword');

    Route::middleware('jwt.verify')->group(function () {
        Route::get('/me', 'me');
        Route::post('/logout', 'logout');
    });
});

// EduShare Protected Student & Faculty Workspace API
Route::middleware('jwt.verify')->controller(EduShareWorkspaceController::class)->group(function () {
    Route::get('/workspace', 'workspace');

    Route::post('/resources', 'storeResource');
    Route::put('/resources/{id}', 'updateResource');
    Route::delete('/resources/{id}', 'destroyResource');
    Route::post('/resources/{id}/view', 'recordView');
    Route::post('/resources/{id}/download', 'recordDownload');
    Route::post('/resources/{id}/favorite', 'toggleFavorite');
    Route::post('/resources/{id}/reviews', 'storeReview');
    Route::post('/resources/{id}/report', 'storeReport');

    Route::post('/requests', 'storeRequest');
    Route::post('/requests/{id}/review', 'reviewRequest');
    Route::post('/requests/bulk-approve', 'bulkApproveRequests');
    Route::post('/permissions/revoke', 'revokePermission');

    Route::post('/notifications/{id}/read', 'markNotificationRead');
    Route::post('/notifications/read-all', 'markAllNotificationsRead');

    Route::post('/donations', 'storeDonation');
});

// EduShare Permission-Aware AI / RAG Assistant API
Route::middleware('jwt.verify')->prefix('ai')->controller(EduShareAiController::class)->group(function () {
    Route::post('/ask', 'ask');
    Route::post('/summarize', 'summarize');
    Route::post('/quiz', 'quiz');
});




Route::controller(UserAuthController::class)->group(function () {
    Route::post('login', 'login');
    Route::post('register', 'register');

    // Resend Otp
    Route::post('resend-otp', 'resendOtp');

    // Forgot Password
    Route::post('forgot-password', 'forgotPassword');
    Route::post('verify-otp-password', 'varifyOtpWithOutAuth');
    Route::post('set-password', 'setPassword');

    // Google Login
    Route::post('google/login', 'googleLogin');
});


// Firebase Token Module
Route::get("firebase/test", [FirebaseTokenController::class, "test"]);
Route::post("firebase/token/add", [FirebaseTokenController::class, "store"]);
Route::post("firebase/token/get", [FirebaseTokenController::class, "getToken"]);
Route::post("firebase/token/delete", [FirebaseTokenController::class, "deleteToken"]);


Route::group(['middleware' => ['jwt.verify']], function () {
    
    Route::post('logout', [UserAuthController::class, 'logout']);
    Route::get('me', [UserAuthController::class, 'me']);
    Route::get('home_data', [HomeController::class,'homeData']);
    Route::post('refresh', [UserAuthController::class, 'refresh']);

    Route::delete('/delete/user', [UserController::class, 'deleteUser']);

    Route::post('password/change', [UserController::class, 'changePassword']);
    Route::post('address', [UserController::class, 'addAddress']);
    Route::post('profile/update', [UserController::class, 'updateUserInfo']);

    // // Get Notifications
    // Route::get('/my-notifications', [UserController::class, 'getMyNotifications']);
    // Route::get('send-notification', function () {
    //     $user = User::where('id', Auth::id())->first();
    //     $user->notify(new UserNotifications('Jb', "Test Notification"));

    //     //Send fire base notification
    //     $device_tokens = FirebaseTokens::where(function ($query) {
    //         $query->where('user_id', Auth::id())
    //             ->orWhereNull('user_id');
    //     })
    //         ->where('is_active', '1')
    //         ->get();
    //     $data = [
    //         'message' => $user->name . ' has sent you a notification',
    //     ];
    //     foreach ($device_tokens as $device_token) {
    //         Helper::sendNotifyMobile($device_token->token, $data);
    //     }

    //     return $response = ['success' => true, 'message' => 'Notification sent successfully'];
    // });

});
