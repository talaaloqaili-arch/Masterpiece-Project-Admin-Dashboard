<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('exchange_sessions', 'requested_by_id')) {
            Schema::table('exchange_sessions', function (Blueprint $table) {
                $table->foreignId('requested_by_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }
        Schema::table('exchange_sessions', function (Blueprint $table) {
            $table->string('status', 50)->default('pending')->change();
        });

        DB::table('exchange_sessions')
            ->whereNull('requested_by_id')
            ->whereNotNull('learner_id')
            ->update(['requested_by_id' => DB::raw('learner_id')]);

        DB::table('exchange_sessions')
            ->where('status', 'scheduled')
            ->update(['status' => 'accepted']);

        if (! Schema::hasTable('exchange_session_admin_actions')) {
            Schema::create('exchange_session_admin_actions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('exchange_session_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 50);
                $table->string('to_status', 50);
                $table->text('reason');
                $table->timestamps();

                $table->index(['exchange_session_id', 'created_at'], 'session_admin_action_session_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_session_admin_actions');

        DB::table('exchange_sessions')
            ->where('status', 'accepted')
            ->update(['status' => 'scheduled']);

        Schema::table('exchange_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_by_id');
            $table->string('status', 50)->default('scheduled')->change();
        });
    }
};
