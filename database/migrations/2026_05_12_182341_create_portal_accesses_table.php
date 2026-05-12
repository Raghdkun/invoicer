<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('subject_type'); // App\Models\Project | App\Models\Contract
            $table->unsignedBigInteger('subject_id');
            $table->string('action')->default('view'); // view | sign
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('accessed_at');
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['team_id', 'accessed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_accesses');
    }
};
