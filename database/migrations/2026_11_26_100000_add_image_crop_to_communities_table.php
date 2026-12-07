<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            // Cover image position and zoom (same format as events; for example: {"zoom":1.3,"x":40,"y":60}). Empty means show the full photo as before.
            $table->json('image_crop')->nullable()->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->dropColumn('image_crop');
        });
    }
};
