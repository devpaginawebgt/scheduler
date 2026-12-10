<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // bot_conversations: each follow-up query filters state + the respective sent_at column
        Schema::table('bot_conversations', function (Blueprint $table) {
            $table->index(['state', 'follow_up_2h_sent_at'], 'bc_state_fu2h');
            $table->index(['state', 'follow_up_22h_sent_at'], 'bc_state_fu22h');
            $table->index(['state', 'follow_up_3d_sent_at'], 'bc_state_fu3d');
        });

        // appointments: range on scheduled_at paired with the nullable sentinel column
        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['reminder_24h_sent_at', 'scheduled_at'], 'appt_rem24h_sched');
            $table->index(['reminder_2h_sent_at',  'scheduled_at'], 'appt_rem2h_sched');
            $table->index(['post_meeting_sent_at', 'attended_at', 'scheduled_at'], 'appt_postmeet');
        });

        // leads: quote no-reply follow-up filters by sent_at IS NULL then range on quote_no_reply_at
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['quote_no_reply_sent_at', 'quote_no_reply_at'], 'leads_qnr');
        });
    }

    public function down(): void
    {
        Schema::table('bot_conversations', function (Blueprint $table) {
            $table->dropIndex('bc_state_fu2h');
            $table->dropIndex('bc_state_fu22h');
            $table->dropIndex('bc_state_fu3d');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appt_rem24h_sched');
            $table->dropIndex('appt_rem2h_sched');
            $table->dropIndex('appt_postmeet');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('leads_qnr');
        });
    }
};
