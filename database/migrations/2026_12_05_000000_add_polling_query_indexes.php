<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['user_id', 'read_at', 'created_at'], 'notifications_user_read_created_index');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->index(['receiver_id', 'read_at', 'created_at'], 'messages_receiver_read_created_index');
        });

        Schema::table('community_messages', function (Blueprint $table): void {
            $table->index(['community_id', 'updated_at'], 'community_messages_community_updated_index');
            $table->index(['community_id', 'deleted_at'], 'community_messages_community_deleted_index');
        });
    }

    public function down(): void
    {
        Schema::table('community_messages', function (Blueprint $table): void {
            $table->dropIndex('community_messages_community_updated_index');
            $table->dropIndex('community_messages_community_deleted_index');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->dropIndex('messages_receiver_read_created_index');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_user_read_created_index');
        });
    }
};
