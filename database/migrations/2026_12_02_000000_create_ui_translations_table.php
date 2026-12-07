<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Automatically translated UI text; store it in the database because container files are removed on redeploy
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
