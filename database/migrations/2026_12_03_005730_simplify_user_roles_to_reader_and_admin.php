<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Convert legacy roles before altering enum/default
        DB::table('users')->where('role', 'contributor')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'user')->update(['role' => 'reader']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('reader')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->change();
        });
    }
};
