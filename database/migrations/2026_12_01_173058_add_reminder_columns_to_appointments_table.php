<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('meet_url')->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable()->after('meet_url');
            $table->timestamp('reminder_24h_sent_at')->nullable()->after('confirmed_at');
            $table->timestamp('reminder_2h_sent_at')->nullable()->after('reminder_24h_sent_at');
            $table->timestamp('post_meeting_sent_at')->nullable()->after('reminder_2h_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn([
                'meet_url',
                'confirmed_at',
                'reminder_24h_sent_at',
                'reminder_2h_sent_at',
                'post_meeting_sent_at',
            ]);
        });
    }
};
