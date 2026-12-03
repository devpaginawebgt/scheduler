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
        Schema::create('api_logs', function (Blueprint $table) {
            $table->id();
            $table->string('service')->index();
            $table->string('type');
            $table->unsignedInteger('chatwoot_conversation_id')->nullable()->index();
            $table->string('phone')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->boolean('success');
            $table->json('payload')->nullable();
            $table->json('response_body')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};
