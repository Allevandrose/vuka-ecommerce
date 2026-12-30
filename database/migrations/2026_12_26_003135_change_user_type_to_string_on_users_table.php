<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the DB-level enum on user_type with a plain string.
     *
     * Why: the app now casts user_type to the App\Enums\UserType backed
     * enum. DB enums require an ALTER TABLE every time a role is added
     * and behave differently across SQLite/MySQL. A string column +
     * application-level enum validation is more portable and matches
     * the code-side enum we introduce in Batch 2.
     *
     * Existing values ('customer','admin','delivery','pickup','vendor')
     * are all valid strings, so no data migration is needed.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_type', 32)->default('customer')->change();
        });
    }

    public function down(): void
    {
        // Restore the enum. If any unexpected value exists, this will
        // fail on MySQL — which is correct: it means a role was added
        // that the old enum didn't know about.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('user_type', ['customer', 'admin', 'delivery', 'pickup', 'vendor'])
                ->default('customer')
                ->change();
        });
    }
};
