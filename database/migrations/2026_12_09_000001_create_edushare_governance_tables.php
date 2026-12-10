<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name');
            $table->string('semester', 50)->default('1st Semester');
            $table->decimal('credits', 3, 1)->default(3.0);
            $table->timestamps();
        });

        // Extend users table for EduShare faculty/student academic profiles
        DB::statement("ALTER TABLE users MODIFY COLUMN user_type ENUM('admin', 'faculty', 'student', 'user') NOT NULL DEFAULT 'student'");

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('user_type')->constrained('departments')->nullOnDelete();
            $table->string('designation')->nullable()->after('department_id');
            $table->string('student_id')->nullable()->after('designation');
            $table->string('semester', 50)->nullable()->after('student_id');
            $table->text('bio')->nullable()->after('description');
            $table->boolean('is_verified')->default(true)->after('is_admin');
        });

        Schema::create('academic_resources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('faculty_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('course_code', 30);
            $table->string('course_name');
            $table->string('semester', 50)->nullable();
            $table->string('topic');
            $table->enum('resource_type', ['pdf', 'slides', 'notes', 'video', 'code', 'lab'])->default('pdf');
            $table->enum('visibility', ['public', 'restricted'])->default('public');
            $table->string('file_url')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_size', 50)->nullable();
            $table->string('duration', 30)->nullable();
            $table->longText('preview_content')->nullable();
            $table->unsignedInteger('slide_count')->nullable();
            $table->json('tags')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
        });

        Schema::create('access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('academic_resources')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('faculty_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected', 'revoked'])->default('pending');
            $table->text('reason');
            $table->text('feedback')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('resource_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('academic_resources')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('granted_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('resource_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->nullable()->constrained('academic_resources')->nullOnDelete();
            $table->string('resource_title');
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_name');
            $table->string('reporter_role', 30)->default('student');
            $table->string('reason', 50);
            $table->text('description');
            $table->enum('status', ['pending', 'resolved', 'dismissed'])->default('pending');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name');
            $table->string('user_role', 30)->default('admin');
            $table->string('action', 80);
            $table->text('details');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('type', 50)->default('system');
            $table->boolean('is_read')->default(false);
            $table->string('link_action')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('resource_reports');
        Schema::dropIfExists('resource_permissions');
        Schema::dropIfExists('access_requests');
        Schema::dropIfExists('academic_resources');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['designation', 'student_id', 'semester', 'bio', 'is_verified']);
        });

        DB::statement("ALTER TABLE users MODIFY COLUMN user_type ENUM('admin', 'user') NOT NULL DEFAULT 'user'");

        Schema::dropIfExists('courses');
        Schema::dropIfExists('departments');
    }
};
