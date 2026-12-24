<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Login tokens of the mobile app (docs/decisions.md D32). One row per
| logged-in phone. The columns are the ones Laravel Sanctum expects.
|
| - token: the SHA-256 hash of the token, never the token itself. Someone who
|   reads this table (a leaked backup, for example) cannot log in with it. A
|   fast hash is enough here, unlike for passwords: the token is 40 random
|   characters, so there is nothing to guess.
| - tokenable_type / tokenable_id: the owner. Polymorphic because Sanctum
|   allows several kinds of owner, so there is no foreign key. Ours is always
|   'user' (morph map), and users are never deleted (invariant 21).
| - name: the device name sent by the app.
| - expires_at: part of Sanctum's schema but unused here. Expiry is counted
|   from created_at, see `expiration` in config/sanctum.php.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name', 100);
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestampTz('last_used_at')->nullable();
            $table->timestampTz('expires_at')->nullable()->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
