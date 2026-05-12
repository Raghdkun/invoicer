<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('profile_legal_name')->nullable()->after('slug');
            $table->string('profile_email')->nullable()->after('profile_legal_name');
            $table->string('profile_phone')->nullable()->after('profile_email');
            $table->text('profile_address')->nullable()->after('profile_phone');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['profile_legal_name', 'profile_email', 'profile_phone', 'profile_address']);
        });
    }
};
