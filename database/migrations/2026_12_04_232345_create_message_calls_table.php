<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_calls', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('caller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('callee_id')->constrained('users')->cascadeOnDelete();
            $table->string('media_type', 10);
            $table->string('status', 20)->default('ringing');
            $table->longText('offer_sdp');
            $table->longText('answer_sdp')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('caller_last_seen_at')->nullable();
            $table->timestamp('callee_last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['caller_id', 'status', 'expires_at']);
            $table->index(['callee_id', 'status', 'expires_at']);
        });

        Schema::create('message_call_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('call_id')->constrained('message_calls')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->json('candidate');
            $table->timestamps();

            $table->index(['call_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_call_candidates');
        Schema::dropIfExists('message_calls');
    }
};
