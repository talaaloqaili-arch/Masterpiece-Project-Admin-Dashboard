<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_roadmaps', function (Blueprint $table) {
            $table->string('current_level', 30)->nullable();
            $table->string('target_level', 30)->nullable();
            $table->unsignedTinyInteger('hours_per_week')->nullable();
            $table->unsignedSmallInteger('duration_weeks')->nullable();
            $table->string('goal', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_roadmaps', function (Blueprint $table) {
            $table->dropColumn([
                'current_level',
                'target_level',
                'hours_per_week',
                'duration_weeks',
                'goal',
            ]);
        });
    }
};
