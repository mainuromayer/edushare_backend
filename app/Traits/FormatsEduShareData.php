<?php

namespace App\Traits;

use App\Models\AcademicResource;
use App\Models\AccessRequest;
use App\Models\AppNotification;
use App\Models\Course;
use App\Models\Department;
use App\Models\Donation;
use App\Models\ResourcePermission;
use App\Models\ResourceReview;
use App\Models\User;

trait FormatsEduShareData
{
    protected function formatUser(User $user): array
    {
        $user->loadMissing('department');
        $role = $user->user_type === 'faculty' ? 'faculty' : 'student';

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
            'departmentId' => (string) ($user->department_id ?? ''),
            'departmentName' => $user->department?->name ?? 'General',
            'designation' => $user->designation,
            'studentId' => $user->student_id,
            'semester' => $user->semester,
            'avatar' => $user->avatar ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=250&q=80',
            'bio' => $user->bio ?? '',
            'isVerified' => (bool) $user->is_verified,
            'isEmailVerified' => (bool) $user->email_verified_at,
            'status' => $user->status === 'suspended' ? 'suspended' : 'active',
            'joinedAt' => $user->created_at?->toDateString() ?? date('Y-m-d'),
        ];
    }

    protected function formatDepartment(Department $d): array
    {
        return [
            'id' => (string) $d->id,
            'name' => $d->name,
            'code' => $d->code,
            'facultyCount' => (int) ($d->faculty_count ?? User::where('department_id', $d->id)->where('user_type', 'faculty')->count()),
            'coursesCount' => (int) ($d->courses_count ?? $d->courses()->count()),
        ];
    }

    protected function formatCourse(Course $c): array
    {
        return [
            'id' => (string) $c->id,
            'departmentId' => (string) $c->department_id,
            'code' => $c->code,
            'name' => $c->name,
            'semester' => $c->semester,
            'credits' => (float) $c->credits,
        ];
    }

    protected function formatResource(AcademicResource $r): array
    {
        $r->loadMissing(['faculty', 'department']);

        return [
            'id' => (string) $r->id,
            'title' => $r->title,
            'description' => $r->description ?? '',
            'facultyId' => (string) $r->faculty_id,
            'facultyName' => $r->faculty?->name ?? 'Faculty',
            'facultyDesignation' => $r->faculty?->designation ?? 'Instructor',
            'facultyAvatar' => $r->faculty?->avatar ?: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=250&q=80',
            'departmentId' => (string) $r->department_id,
            'departmentName' => $r->department?->name ?? '',
            'courseId' => (string) ($r->course_id ?? ''),
            'courseCode' => $r->course_code,
            'courseName' => $r->course_name,
            'semester' => $r->semester ?? '',
            'topic' => $r->topic,
            'resourceType' => $r->resource_type,
            'visibility' => $r->visibility,
            'fileUrl' => $r->file_url ?? '',
            'fileName' => $r->file_name ?? '',
            'fileSize' => $r->file_size ?? '',
            'duration' => $r->duration,
            'previewContent' => $r->preview_content,
            'slideCount' => $r->slide_count,
            'tags' => $r->tags ?? [],
            'viewsCount' => (int) $r->views_count,
            'downloadsCount' => (int) $r->downloads_count,
            'createdAt' => $r->created_at?->toDateString() ?? '',
            'updatedAt' => $r->updated_at?->toDateString() ?? '',
            'isArchived' => (bool) $r->is_archived,
        ];
    }

    protected function formatRequest(AccessRequest $req): array
    {
        $req->loadMissing(['resource', 'student']);

        return [
            'id' => (string) $req->id,
            'resourceId' => (string) $req->resource_id,
            'resourceTitle' => $req->resource?->title ?? 'Resource',
            'courseCode' => $req->resource?->course_code ?? '',
            'resourceType' => $req->resource?->resource_type ?? 'pdf',
            'studentId' => (string) $req->student_id,
            'studentName' => $req->student?->name ?? 'Student',
            'studentEmail' => $req->student?->email ?? '',
            'studentRegNo' => $req->student?->student_id ?? 'N/A',
            'studentSemester' => $req->student?->semester ?? 'Enrolled',
            'facultyId' => (string) $req->faculty_id,
            'status' => $req->status,
            'reason' => $req->reason,
            'feedback' => $req->feedback,
            'requestedAt' => $req->requested_at?->format('Y-m-d H:i') ?? $req->created_at?->format('Y-m-d H:i') ?? '',
            'reviewedAt' => $req->reviewed_at?->format('Y-m-d H:i'),
            'expiresAt' => $req->expires_at?->toDateString(),
        ];
    }

    protected function formatPermission(ResourcePermission $perm): array
    {
        return [
            'id' => (string) $perm->id,
            'resourceId' => (string) $perm->resource_id,
            'studentId' => (string) $perm->student_id,
            'approvedBy' => (string) $perm->approved_by,
            'grantedAt' => $perm->granted_at?->format('Y-m-d H:i') ?? $perm->created_at?->format('Y-m-d H:i') ?? '',
            'expiresAt' => $perm->expires_at?->toDateString(),
        ];
    }

    protected function formatNotification(AppNotification $n): array
    {
        return [
            'id' => (string) $n->id,
            'userId' => (string) $n->user_id,
            'title' => $n->title,
            'message' => $n->message,
            'type' => $n->type,
            'isRead' => (bool) $n->is_read,
            'createdAt' => $n->created_at?->format('Y-m-d H:i') ?? '',
            'linkAction' => $n->link_action,
        ];
    }

    protected function formatReview(ResourceReview $rev): array
    {
        $rev->loadMissing('student');

        return [
            'id' => (string) $rev->id,
            'resourceId' => (string) $rev->resource_id,
            'studentId' => (string) $rev->student_id,
            'studentName' => $rev->student?->name ?? 'Student',
            'rating' => (int) $rev->rating,
            'comment' => $rev->comment,
            'createdAt' => $rev->created_at?->format('Y-m-d H:i') ?? '',
        ];
    }

    protected function formatDonation(Donation $don): array
    {
        return [
            'id' => (string) $don->id,
            'donorId' => $don->user_id ? (string) $don->user_id : null,
            'donorName' => $don->donor_name,
            'donorEmail' => $don->donor_email,
            'donorRole' => $don->donor_role,
            'amount' => (float) $don->amount,
            'currency' => $don->currency,
            'paymentMethod' => $don->payment_method,
            'transactionReference' => $don->transaction_reference,
            'purpose' => $don->purpose,
            'status' => $don->status,
            'createdAt' => $don->created_at?->format('Y-m-d H:i') ?? '',
            'message' => $don->message,
        ];
    }
}
