<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            // カバー画像の表示位置とズーム（イベントと同じ形。例：{"zoom":1.3,"x":40,"y":60}）。空なら今までどおり写真全体を出す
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
