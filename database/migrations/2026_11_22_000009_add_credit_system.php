<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchange_sessions', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('learner_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('credit_system', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exchange_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entry_kind', 20);
            $table->smallInteger('amount')->nullable();
            $table->string('type', 40)->nullable();
            $table->string('description')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->unique(['exchange_session_id', 'type']);
            $table->index(['user_id', 'created_at']);
        });

        $now = now();
        $initialCredits = DB::table('users')->where('role', 'student')->pluck('id')
            ->map(fn ($userId) => [
                'user_id' => $userId,
                'entry_kind' => 'transaction',
                'amount' => 1,
                'type' => 'signup_bonus',
                'description' => 'Welcome credit',
                'status' => 'completed',
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

        if ($initialCredits !== []) {
            DB::table('credit_system')->insert($initialCredits);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_system');

        Schema::table('exchange_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teacher_id');
            $table->dropConstrainedForeignId('learner_id');
        });
    }
};
