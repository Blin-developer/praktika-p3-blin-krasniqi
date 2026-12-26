<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['phone', 'email', 'meeting', 'note'])->default('note');
            $table->timestamp('communicated_at');
            $table->text('summary');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();

            $table->index(['client_id', 'communicated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communications');
    }
};
