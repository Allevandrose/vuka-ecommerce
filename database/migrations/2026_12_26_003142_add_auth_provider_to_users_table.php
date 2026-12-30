<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records how the account authenticates:
     *   'local'  — email + password only
     *   'google' — Google OAuth only (password is NULL)
     *   'both'   — password set AND google_id linked
     *
     * Backfill: existing rows with google_id get 'both' if they also
     * have a password, else 'google'. Everyone else is 'local'.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('auth_provider', 16)->default('local')->after('google_id');
        });

        // Backfill existing Google users. At this point every existing
        // row still has a non-null password (the previous migration
        // only makes the column nullable; it doesn't null anything out),
        // so google_id != null => they can do both.
        \Illuminate\Support\Facades\DB::table('users')
            ->whereNotNull('google_id')
            ->update(['auth_provider' => 'both']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('auth_provider');
        });
    }
};
