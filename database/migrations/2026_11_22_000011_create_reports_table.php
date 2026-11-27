<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users', 'id', 'reports_reporter_id_foreign')->cascadeOnDelete();
            $table->morphs('reportable'); // reportable_type + reportable_id + index
            $table->string('reason');
            $table->text('description')->nullable();
            $table->string('status', 50)->default('pending'); // pending | reviewed | resolved | dismissed
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
