<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AcademicResource;
use App\Models\AccessRequest;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Course;
use App\Models\Department;
use App\Models\Donation;
use App\Models\ResourceFavorite;
use App\Models\ResourcePermission;
use App\Models\ResourceReport;
use App\Models\ResourceReview;
use App\Models\User;
use App\Traits\FormatsEduShareData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EduShareWorkspaceController extends Controller
{
    use FormatsEduShareData;

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }

    public function workspace(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $isFaculty = $user->user_type === 'faculty';

        $departments = Department::withCount('courses')
            ->orderBy('code')
            ->get()
            ->map(fn ($d) => $this->formatDepartment($d));

        $courses = Course::orderBy('code')
            ->get()
            ->map(fn ($c) => $this->formatCourse($c));

        $users = User::with('department')
            ->where('is_admin', false)
            ->whereIn('user_type', ['faculty', 'student'])
            ->get()
            ->map(fn ($u) => $this->formatUser($u));

        $resources = AcademicResource::with(['faculty', 'department'])
            ->where('is_archived', false)
            ->latest()
            ->get()
            ->map(fn ($r) => $this->formatResource($r));

        $requestsQuery = AccessRequest::with(['resource', 'student'])->latest('requested_at')->latest();
        $requests = ($isFaculty
            ? $requestsQuery->where('faculty_id', $user->id)
            : $requestsQuery->where('student_id', $user->id)
        )->get()->map(fn ($req) => $this->formatRequest($req));

        $permissionsQuery = ResourcePermission::latest('granted_at')->latest();
        $permissions = ($isFaculty
            ? $permissionsQuery->where('approved_by', $user->id)
            : $permissionsQuery->where('student_id', $user->id)
        )->get()->map(fn ($perm) => $this->formatPermission($perm));

        $favorites = ResourceFavorite::where('user_id', $user->id)
            ->pluck('resource_id')
            ->map(fn ($id) => (string) $id)
            ->values();

        $notifications = AppNotification::where('user_id', $user->id)
            ->latest()
            ->take(50)
            ->get()
            ->map(fn ($n) => $this->formatNotification($n));

        $reviews = ResourceReview::with('student')
            ->latest()
            ->get()
            ->map(fn ($rev) => $this->formatReview($rev));

        $donations = Donation::latest()
            ->take(30)
            ->get()
            ->map(fn ($d) => $this->formatDonation($d));

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $this->formatUser($user),
                'departments' => $departments,
                'courses' => $courses,
                'users' => $users,
                'resources' => $resources,
                'requests' => $requests,
                'permissions' => $permissions,
                'favorites' => $favorites,
                'notifications' => $notifications,
                'reviews' => $reviews,
                'donations' => $donations,
            ],
        ]);
    }

    public function storeResource(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        if ($user->user_type !== 'faculty') {
            return response()->json(['success' => false, 'message' => 'Only faculty members can upload materials.'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:4000',
            'course_id' => 'required|exists:courses,id',
            'semester' => 'nullable|string|max:50',
            'topic' => 'nullable|string|max:255',
            'resource_type' => ['required', Rule::in(['pdf', 'slides', 'notes', 'video', 'code', 'lab'])],
            'visibility' => ['required', Rule::in(['public', 'restricted'])],
            'preview_content' => 'nullable|string',
            'tags' => 'nullable',
            'file_name' => 'nullable|string|max:255',
            'file_size' => 'nullable|string|max:50',
            'file' => 'nullable|file|max:51200',
        ]);

        $course = Course::with('department')->findOrFail($validated['course_id']);

        $fileUrl = null;
        $fileName = $validated['file_name'] ?? 'Lecture_Material.' . ($validated['resource_type'] === 'video' ? 'mp4' : 'pdf');
        $fileSize = $validated['file_size'] ?? '2.5 MB';

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $dir = public_path('uploads/resources');
            if (!File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $fileName = $uploaded->getClientOriginalName();
            $fileSize = $this->formatBytes((int) $uploaded->getSize());
            $storedName = time() . '_' . Str::random(8) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $fileName);
            $uploaded->move($dir, $storedName);
            $fileUrl = '/uploads/resources/' . $storedName;
        }

        $rawTags = $validated['tags'] ?? ['Academic'];
        if (is_string($rawTags)) {
            $decoded = json_decode($rawTags, true);
            $tags = is_array($decoded)
                ? $decoded
                : array_values(array_filter(array_map('trim', explode(',', $rawTags))));
        } else {
            $tags = is_array($rawTags) ? array_values($rawTags) : ['Academic'];
        }

        $resource = AcademicResource::create([
            'title' => trim($validated['title']),
            'description' => ($validated['description'] ?? null) ?: 'Course material uploaded by instructor.',
            'faculty_id' => $user->id,
            'department_id' => $course->department_id,
            'course_id' => $course->id,
            'course_code' => $course->code,
            'course_name' => $course->name,
            'semester' => ($validated['semester'] ?? null) ?: $course->semester,
            'topic' => ($validated['topic'] ?? null) ?: 'Core Topic',
            'resource_type' => $validated['resource_type'],
            'visibility' => $validated['visibility'],
            'file_url' => $fileUrl ?? ('/uploads/resources/' . $fileName),
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'duration' => $validated['resource_type'] === 'video' ? '45:00' : null,
            'slide_count' => $validated['resource_type'] === 'slides' ? 24 : null,
            'preview_content' => ($validated['preview_content'] ?? null) ?: ($validated['description'] ?? ''),
            'tags' => $tags,
            'views_count' => 1,
            'downloads_count' => 0,
        ]);

        ActivityLog::record('RESOURCE_UPLOAD', "Uploaded {$resource->resource_type} \"{$resource->title}\" ({$resource->course_code})", $user);

        return response()->json([
            'success' => true,
            'message' => 'Resource uploaded successfully.',
            'data' => $this->formatResource($resource),
        ], 201);
    }

    public function updateResource(Request $request, $id): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $resource = AcademicResource::findOrFail($id);

        if ((int) $resource->faculty_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'You can only modify your own materials.'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:4000',
            'visibility' => ['sometimes', Rule::in(['public', 'restricted'])],
            'topic' => 'sometimes|string|max:255',
            'semester' => 'sometimes|string|max:50',
        ]);

        $resource->update($validated);
        ActivityLog::record('RESOURCE_UPDATE', "Updated material \"{$resource->title}\"", $user);

        return response()->json([
            'success' => true,
            'message' => 'Resource updated.',
            'data' => $this->formatResource($resource->fresh()),
        ]);
    }

    public function destroyResource($id): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $resource = AcademicResource::findOrFail($id);

        if ((int) $resource->faculty_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'You can only delete your own materials.'], 403);
        }

        if ($resource->file_url && str_starts_with($resource->file_url, '/uploads/resources/')) {
            $fullPath = public_path(ltrim($resource->file_url, '/'));
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }

        $title = $resource->title;
        $resource->delete();
        ActivityLog::record('RESOURCE_DELETE', "Deleted material \"{$title}\"", $user);

        return response()->json(['success' => true, 'message' => 'Resource deleted.']);
    }

    public function recordView($id): JsonResponse
    {
        $resource = AcademicResource::findOrFail($id);
        $resource->increment('views_count');
        return response()->json(['success' => true, 'viewsCount' => $resource->views_count]);
    }

    public function recordDownload($id): JsonResponse
    {
        $resource = AcademicResource::findOrFail($id);
        $resource->increment('downloads_count');
        return response()->json(['success' => true, 'downloadsCount' => $resource->downloads_count]);
    }

    public function storeRequest(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validate([
            'resource_id' => 'required|exists:academic_resources,id',
            'reason' => 'required|string|max:1500',
        ]);

        $resource = AcademicResource::findOrFail($validated['resource_id']);

        $existing = AccessRequest::where('resource_id', $resource->id)
            ->where('student_id', $user->id)
            ->first();

        if ($existing && $existing->status === 'pending') {
            return response()->json(['success' => false, 'message' => 'You already have a pending request for this material.'], 422);
        }
        if ($existing && $existing->status === 'approved') {
            return response()->json(['success' => false, 'message' => 'You already have access to this material.'], 422);
        }

        $accessReq = AccessRequest::updateOrCreate(
            ['resource_id' => $resource->id, 'student_id' => $user->id],
            [
                'faculty_id' => $resource->faculty_id,
                'status' => 'pending',
                'reason' => trim($validated['reason']),
                'feedback' => null,
                'requested_at' => now(),
                'reviewed_at' => null,
                'expires_at' => null,
            ]
        );

        AppNotification::create([
            'user_id' => $resource->faculty_id,
            'title' => 'New Access Request',
            'message' => "{$user->name} requested access to \"{$resource->title}\".",
            'type' => 'request_received',
        ]);

        ActivityLog::record('REQUEST_SUBMITTED', "Requested access to \"{$resource->title}\" ({$resource->course_code})", $user);

        return response()->json([
            'success' => true,
            'message' => 'Your access request has been sent to the instructor.',
            'data' => $this->formatRequest($accessReq),
        ], 201);
    }

    public function reviewRequest(Request $request, $id): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $accessReq = AccessRequest::with(['resource', 'student'])->findOrFail($id);

        if ((int) $accessReq->faculty_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to review this request.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'feedback' => 'nullable|string|max:1000',
            'expires_at' => 'nullable|date',
        ]);

        $status = $validated['status'];
        $feedback = $validated['feedback'] ?: ($status === 'approved'
            ? 'Access approved for semester coursework.'
            : 'Request declined by instructor.');

        $accessReq->update([
            'status' => $status,
            'feedback' => $feedback,
            'reviewed_at' => now(),
            'expires_at' => $status === 'approved' ? ($validated['expires_at'] ?? null) : null,
        ]);

        $permissionPayload = null;
        if ($status === 'approved') {
            $perm = ResourcePermission::updateOrCreate(
                ['resource_id' => $accessReq->resource_id, 'student_id' => $accessReq->student_id],
                [
                    'approved_by' => $user->id,
                    'granted_at' => now(),
                    'expires_at' => $validated['expires_at'] ?? null,
                ]
            );
            $permissionPayload = $this->formatPermission($perm);
        } else {
            ResourcePermission::where('resource_id', $accessReq->resource_id)
                ->where('student_id', $accessReq->student_id)
                ->delete();
        }

        AppNotification::create([
            'user_id' => $accessReq->student_id,
            'title' => $status === 'approved' ? 'Access Request Approved' : 'Access Request Update',
            'message' => $status === 'approved'
                ? "{$user->name} approved your access to \"{$accessReq->resource?->title}\"."
                : "{$user->name} declined access to \"{$accessReq->resource?->title}\".",
            'type' => $status === 'approved' ? 'request_approved' : 'request_rejected',
        ]);

        ActivityLog::record(
            $status === 'approved' ? 'ACCESS_APPROVED' : 'ACCESS_REJECTED',
            ucfirst($status) . " request by {$accessReq->student?->name} for \"{$accessReq->resource?->title}\"",
            $user
        );

        return response()->json([
            'success' => true,
            'message' => "Request {$status}.",
            'request' => $this->formatRequest($accessReq->fresh()),
            'permission' => $permissionPayload,
        ]);
    }

    public function bulkApproveRequests(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $ids = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ])['ids'];

        $reqs = AccessRequest::with(['resource', 'student'])
            ->whereIn('id', $ids)
            ->where('faculty_id', $user->id)
            ->get();

        $updatedRequests = [];
        $updatedPermissions = [];

        foreach ($reqs as $accessReq) {
            $accessReq->update([
                'status' => 'approved',
                'feedback' => 'Bulk approved by instructor.',
                'reviewed_at' => now(),
            ]);

            $perm = ResourcePermission::updateOrCreate(
                ['resource_id' => $accessReq->resource_id, 'student_id' => $accessReq->student_id],
                ['approved_by' => $user->id, 'granted_at' => now()]
            );

            AppNotification::create([
                'user_id' => $accessReq->student_id,
                'title' => 'Access Request Approved',
                'message' => "{$user->name} approved your access to \"{$accessReq->resource?->title}\".",
                'type' => 'request_approved',
            ]);

            $updatedRequests[] = $this->formatRequest($accessReq->fresh());
            $updatedPermissions[] = $this->formatPermission($perm);
        }

        ActivityLog::record('ACCESS_BULK_APPROVED', 'Bulk approved ' . count($updatedRequests) . ' student request(s)', $user);

        return response()->json([
            'success' => true,
            'message' => count($updatedRequests) . ' request(s) approved.',
            'requests' => $updatedRequests,
            'permissions' => $updatedPermissions,
        ]);
    }

    public function revokePermission(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validate([
            'resource_id' => 'required|exists:academic_resources,id',
            'student_id' => 'required|exists:users,id',
        ]);

        $resource = AcademicResource::findOrFail($validated['resource_id']);
        if ((int) $resource->faculty_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to revoke this permission.'], 403);
        }

        ResourcePermission::where('resource_id', $resource->id)
            ->where('student_id', $validated['student_id'])
            ->delete();

        AccessRequest::where('resource_id', $resource->id)
            ->where('student_id', $validated['student_id'])
            ->update(['status' => 'revoked']);

        AppNotification::create([
            'user_id' => $validated['student_id'],
            'title' => 'Access Revoked',
            'message' => "Your access to \"{$resource->title}\" has been revoked by faculty.",
            'type' => 'request_rejected',
        ]);

        ActivityLog::record('ACCESS_REVOKED', "Revoked student #{$validated['student_id']} access for \"{$resource->title}\"", $user);

        return response()->json(['success' => true, 'message' => 'Access revoked.']);
    }

    public function toggleFavorite($id): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        AcademicResource::findOrFail($id);

        $existing = ResourceFavorite::where('user_id', $user->id)
            ->where('resource_id', $id)
            ->first();

        if ($existing) {
            $existing->delete();
            $favorited = false;
        } else {
            ResourceFavorite::create(['user_id' => $user->id, 'resource_id' => $id]);
            $favorited = true;
        }

        $favorites = ResourceFavorite::where('user_id', $user->id)
            ->pluck('resource_id')
            ->map(fn ($rid) => (string) $rid)
            ->values();

        return response()->json([
            'success' => true,
            'favorited' => $favorited,
            'favorites' => $favorites,
        ]);
    }

    public function storeReview(Request $request, $id): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $resource = AcademicResource::findOrFail($id);

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1500',
        ]);

        $review = ResourceReview::create([
            'resource_id' => $resource->id,
            'student_id' => $user->id,
            'rating' => $validated['rating'],
            'comment' => trim($validated['comment']),
        ]);

        ActivityLog::record('REVIEW_ADDED', "Reviewed \"{$resource->title}\" ({$review->rating}/5)", $user);

        return response()->json([
            'success' => true,
            'message' => 'Review submitted.',
            'data' => $this->formatReview($review),
        ], 201);
    }

    public function storeReport(Request $request, $id): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $resource = AcademicResource::findOrFail($id);

        $validated = $request->validate([
            'reason' => ['required', Rule::in(['inappropriate', 'copyright', 'broken_file', 'incorrect_subject', 'other'])],
            'description' => 'required|string|max:1500',
        ]);

        $report = ResourceReport::create([
            'resource_id' => $resource->id,
            'resource_title' => $resource->title,
            'reporter_id' => $user->id,
            'reporter_name' => $user->name,
            'reporter_role' => $user->user_type,
            'reason' => $validated['reason'],
            'description' => trim($validated['description']),
            'status' => 'pending',
        ]);

        ActivityLog::record('RESOURCE_REPORTED', "Reported \"{$resource->title}\" for {$validated['reason']}", $user);

        return response()->json([
            'success' => true,
            'message' => 'Report submitted for administrative review.',
            'reportId' => (string) $report->id,
        ], 201);
    }

    public function markNotificationRead($id): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        AppNotification::where('id', $id)->where('user_id', $user->id)->update(['is_read' => true]);
        return response()->json(['success' => true]);
    }

    public function markAllNotificationsRead(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        AppNotification::where('user_id', $user->id)->update(['is_read' => true]);
        return response()->json(['success' => true]);
    }

    public function storeDonation(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'currency' => 'nullable|string|max:10',
            'payment_method' => 'required|string|max:30',
            'transaction_reference' => 'nullable|string|max:80',
            'purpose' => 'required|string|max:120',
            'message' => 'nullable|string|max:500',
        ]);

        $donation = Donation::create([
            'user_id' => $user->id,
            'donor_name' => $user->name,
            'donor_email' => $user->email,
            'donor_role' => $user->user_type === 'faculty' ? 'Faculty Member' : 'Student',
            'amount' => $validated['amount'],
            'currency' => $validated['currency'] ?? 'BDT',
            'payment_method' => $validated['payment_method'],
            'transaction_reference' => $validated['transaction_reference'] ?: strtoupper($validated['payment_method']) . '-' . time(),
            'purpose' => $validated['purpose'],
            'message' => $validated['message'] ?? 'Voluntary academic contribution',
            'status' => 'completed',
        ]);

        AppNotification::create([
            'user_id' => $user->id,
            'title' => 'Donation Received',
            'message' => "Received {$donation->currency} {$donation->amount} towards {$donation->purpose}.",
            'type' => 'donation_received',
        ]);

        ActivityLog::record('DONATION_SUBMITTED', "Contributed {$donation->currency} {$donation->amount}", $user);

        return response()->json([
            'success' => true,
            'data' => $this->formatDonation($donation),
        ], 201);
    }
}
