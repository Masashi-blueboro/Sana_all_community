<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// イベントの言語を複数選べるようにする（"en,ja" のようにカンマ区切りで入れるので、列を長くする）
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('language', 100)->default('en')->change();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('language', 5)->default('en')->change();
        });
    }
};
