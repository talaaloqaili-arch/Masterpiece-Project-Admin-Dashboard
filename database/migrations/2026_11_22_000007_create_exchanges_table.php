<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchanges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('user_skill_listings')->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users', 'id', 'exchanges_requester_id_foreign')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users', 'id', 'exchanges_recipient_id_foreign')->cascadeOnDelete();
            $table->foreignId('offered_skill_id')->constrained('skills', 'id', 'exchanges_offered_skill_id_foreign')->restrictOnDelete();
            $table->text('message')->nullable();
            // pending | active | rejected | completed | cancelled
            $table->string('status', 50)->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['requester_id', 'status']);
            $table->index(['recipient_id', 'status']);
            $table->index(['listing_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchanges');
    }
};
