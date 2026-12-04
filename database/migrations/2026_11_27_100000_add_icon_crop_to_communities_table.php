<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            // Icon position and zoom (same format as the cover image's image_crop). Empty means show the full photo as before.
            $table->json('icon_crop')->nullable()->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->dropColumn('icon_crop');
        });
    }
};
