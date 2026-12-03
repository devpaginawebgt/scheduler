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
            $table->timestamp('attended_at')->nullable()->after('confirmed_at');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('attended_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('attended_at')->nullable()->after('appointment_id');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('attended_at');
        });
    }
};
