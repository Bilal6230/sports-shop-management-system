<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The forms already saved, so sending one again after a lost connection doesn't save it twice. */
    public function up(): void
    {
        Schema::create('form_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('content', 64); // A hash of what was sent.
            $table->unsignedBigInteger('saved_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_tokens');
    }
};
