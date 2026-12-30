<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * OAuth-only accounts (Google sign-in) have no local password.
     * Make the column nullable so we can store NULL instead of a
     * throwaway bcrypt(rand()) value.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Before rolling back, backfill any NULL passwords so the
        // NOT NULL constraint can be restored without failing.
        DB::table('users')
            ->whereNull('password')
            ->update(['password' => bcrypt(\Illuminate\Support\Str::random(64))]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
        });
    }
};