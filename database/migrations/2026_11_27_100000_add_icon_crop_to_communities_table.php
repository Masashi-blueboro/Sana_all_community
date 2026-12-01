<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            // アイコンの表示位置とズーム（カバー画像の image_crop と同じ形）。空なら今までどおり写真全体を出す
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
