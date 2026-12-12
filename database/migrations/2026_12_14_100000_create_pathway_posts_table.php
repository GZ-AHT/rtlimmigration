<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pathway_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            // student-visa, schooling-visa, visitor-visa or skilled-migration.
            $table->string('category', 40)->index();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->string('level', 30)->nullable();
            $table->string('summary', 300)->nullable();
            $table->longText('content')->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pathway_posts');
    }
};
