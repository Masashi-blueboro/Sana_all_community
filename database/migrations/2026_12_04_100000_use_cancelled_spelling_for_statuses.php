<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Standardize the cancelled status spelling across events, Help listings, Help applications, and cancellation notifications
return new class extends Migration
{
    private array $notificationTypes = [
        'event_canceled' => 'event_cancelled',
        'participant_canceled' => 'participant_cancelled',
        'help_canceled' => 'help_cancelled',
    ];

    public function up(): void
    {
        DB::table('events')->where('status', 'canceled')->update(['status' => 'cancelled']);
        DB::table('helps')->where('status', 'canceled')->update(['status' => 'cancelled']);
        DB::table('help_applications')->where('status', 'canceled')->update(['status' => 'cancelled']);

        foreach ($this->notificationTypes as $old => $new) {
            DB::table('notifications')->where('type', $old)->update(['type' => $new]);
        }
    }

    public function down(): void
    {
        DB::table('events')->where('status', 'cancelled')->update(['status' => 'canceled']);
        DB::table('helps')->where('status', 'cancelled')->update(['status' => 'canceled']);
        DB::table('help_applications')->where('status', 'cancelled')->update(['status' => 'canceled']);

        foreach ($this->notificationTypes as $old => $new) {
            DB::table('notifications')->where('type', $new)->update(['type' => $old]);
        }
    }
};
