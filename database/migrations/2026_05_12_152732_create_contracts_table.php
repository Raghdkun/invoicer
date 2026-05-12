<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('contract_template_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('version');
            $table->string('title');
            $table->longText('body'); // rendered HTML snapshot — immutable
            $table->string('status')->default('draft'); // draft | sent | partially_signed | fully_signed | void

            // Dev team snapshot
            $table->string('dev_team_name');
            $table->string('dev_team_email')->nullable();
            $table->string('dev_team_phone')->nullable();
            $table->text('dev_team_address')->nullable();

            // Client snapshot
            $table->string('client_name');
            $table->string('client_phone')->nullable();
            $table->text('client_address')->nullable();

            $table->timestamps();

            $table->index(['team_id', 'project_id', 'version']);
            $table->unique(['project_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
