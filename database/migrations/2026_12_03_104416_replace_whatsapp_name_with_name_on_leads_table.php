<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Copy whatsapp_name into name where name is still null, fallback to 'Usuario'
        DB::table('leads')->whereNull('name')->update([
            'name' => DB::raw("COALESCE(whatsapp_name, 'Usuario')"),
        ]);

        // Set remaining nulls (shouldn't happen, but safety net)
        DB::table('leads')->whereNull('name')->update(['name' => 'Usuario']);

        Schema::table('leads', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->dropColumn('whatsapp_name');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('whatsapp_name')->after('id')->default('');
            $table->string('name')->nullable()->change();
        });

        DB::table('leads')->update([
            'whatsapp_name' => DB::raw('name'),
        ]);
    }
};
