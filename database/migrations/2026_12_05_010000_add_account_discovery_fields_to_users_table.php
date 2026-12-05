<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number', 32)->nullable();
            $table->string('phone_number_normalized', 15)->nullable()->index();
            $table->boolean('allow_email_lookup')->default(false);
            $table->boolean('allow_phone_lookup')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone_number_normalized']);
            $table->dropColumn([
                'phone_number',
                'phone_number_normalized',
                'allow_email_lookup',
                'allow_phone_lookup',
            ]);
        });
    }
};
