<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('resource_favorites')) {
            Schema::create('resource_favorites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('resource_id')->constrained('academic_resources')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'resource_id']);
            });
        }

        if (!Schema::hasTable('resource_reviews')) {
            Schema::create('resource_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('resource_id')->constrained('academic_resources')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('comment');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('donations')) {
            Schema::create('donations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('donor_name');
                $table->string('donor_email');
                $table->string('donor_role', 60)->default('Student');
                $table->decimal('amount', 10, 2);
                $table->string('currency', 10)->default('BDT');
                $table->string('payment_method', 30)->default('bKash');
                $table->string('transaction_reference', 80);
                $table->string('purpose', 120);
                $table->text('message')->nullable();
                $table->string('status', 30)->default('completed');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
        Schema::dropIfExists('resource_reviews');
        Schema::dropIfExists('resource_favorites');
    }
};
