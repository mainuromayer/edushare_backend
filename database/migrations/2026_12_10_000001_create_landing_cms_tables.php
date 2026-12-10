<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_page_contents', function (Blueprint $table) {
            $table->id();
            $table->string('section', 80)->unique();
            $table->json('data');
            $table->timestamps();
        });

        Schema::create('landing_carousel_slides', function (Blueprint $table) {
            $table->id();
            $table->string('badge', 100);
            $table->string('title', 200);
            $table->string('subtitle', 300)->nullable();
            $table->string('image', 255);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('landing_features', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description');
            $table->string('icon', 50)->default('book-open');
            $table->string('color', 30)->default('blue');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_features');
        Schema::dropIfExists('landing_carousel_slides');
        Schema::dropIfExists('landing_page_contents');
    }
};
