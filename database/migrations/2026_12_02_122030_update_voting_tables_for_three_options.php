<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('voting_sessions', 'candidate_user_id')) {
            Schema::table('voting_sessions', function (Blueprint $table) {
                $table->foreignId('candidate_user_id')->nullable()->after('description')->constrained('users')->cascadeOnDelete();
            });
        }

        Schema::table('vote_records', function (Blueprint $table) {
            if (Schema::hasColumn('vote_records', 'vote')) {
                $table->dropColumn('vote');
            }
            if (! Schema::hasColumn('vote_records', 'vote_choice')) {
                $table->enum('vote_choice', ['YES', 'NEUTRAL', 'NO'])->default('YES')->after('user_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vote_records', function (Blueprint $table) {
            if (Schema::hasColumn('vote_records', 'vote_choice')) {
                $table->dropColumn('vote_choice');
            }
        });

        if (Schema::hasColumn('voting_sessions', 'candidate_user_id')) {
            Schema::table('voting_sessions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('candidate_user_id');
            });
        }
    }
};
