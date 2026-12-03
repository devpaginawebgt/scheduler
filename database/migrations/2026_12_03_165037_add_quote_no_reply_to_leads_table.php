<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dateTime('quote_no_reply_at')->nullable()->after('quote_sent_at');
            $table->dateTime('quote_no_reply_sent_at')->nullable()->after('quote_no_reply_at');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['quote_no_reply_at', 'quote_no_reply_sent_at']);
        });
    }
};
