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
        Schema::table('vote_records', function (Blueprint $table) {
            $table->foreignId('candidate_user_id')->nullable()->change();
            $table->enum('vote', ['YES', 'NO'])->nullable()->after('candidate_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vote_records', function (Blueprint $table) {
            $table->dropColumn('vote');
            $table->foreignId('candidate_user_id')->nullable(false)->change();
        });
    }
};
