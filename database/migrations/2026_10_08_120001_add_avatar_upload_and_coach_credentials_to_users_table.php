<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_disk_path')->nullable()->after('avatar_url');
            $table->string('coach_credentials_disk_path')->nullable()->after('twitter_url');
            $table->text('coach_credentials_note')->nullable()->after('coach_credentials_disk_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['avatar_disk_path', 'coach_credentials_disk_path', 'coach_credentials_note']);
        });
    }
};
