<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bot_conversations', function (Blueprint $table) {
            $table->timestamp('follow_up_2h_sent_at')->nullable()->after('origin');
            $table->timestamp('follow_up_22h_sent_at')->nullable()->after('follow_up_2h_sent_at');
            $table->timestamp('follow_up_3d_sent_at')->nullable()->after('follow_up_22h_sent_at');
            $table->boolean('messaging_consent')->nullable()->after('follow_up_3d_sent_at');
            $table->timestamp('messaging_consent_at')->nullable()->after('messaging_consent');
            $table->timestamp('unsubscribed_at')->nullable()->after('messaging_consent_at');
        });
    }

    public function down(): void
    {
        Schema::table('bot_conversations', function (Blueprint $table) {
            $table->dropColumn([
                'follow_up_2h_sent_at',
                'follow_up_22h_sent_at',
                'follow_up_3d_sent_at',
                'messaging_consent',
                'messaging_consent_at',
                'unsubscribed_at',
            ]);
        });
    }
};
