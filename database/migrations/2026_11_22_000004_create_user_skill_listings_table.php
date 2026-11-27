<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_skill_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->restrictOnDelete();
            $table->string('proficiency_level', 50)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('listing_type', 50);
            $table->string('status', 50)->default('active');
            $table->integer('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('timezone', 100)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'skill_id']);
            $table->index(['listing_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_skill_listings');
    }
};
