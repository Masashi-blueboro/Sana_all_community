<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 自動翻訳した UI 文言。コンテナのファイルは再デプロイで消えるため DB に残す
        Schema::create('ui_translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10);
            $table->char('source_hash', 40);
            $table->text('source');
            $table->text('translation');

            $table->unique(['locale', 'source_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ui_translations');
    }
};
