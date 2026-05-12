<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('locale', 5)->default('en'); // en | ar | mixed
            $table->longText('body');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['team_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_templates');
    }
};
