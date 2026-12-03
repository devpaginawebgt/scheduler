<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->string('header_class')->default('bg-white');
            $table->string('header_text_class')->default('text-gray-800');
            $table->string('header_badge_class')->default('bg-gray-100 text-gray-400');
            $table->string('card_class')->default('bg-white border-gray-100');
        });

        $styles = [
            'Demo' => [
                'header_class' => 'bg-orange-100',
                'header_text_class' => 'text-orange-800',
                'header_badge_class' => 'bg-orange-200 text-orange-700',
                'card_class' => 'bg-orange-50 border-orange-100',
            ],
            'Cotizacion' => [
                'header_class' => 'bg-blue-100',
                'header_text_class' => 'text-blue-800',
                'header_badge_class' => 'bg-blue-200 text-blue-700',
                'card_class' => 'bg-blue-50 border-blue-100',
            ],
            'Cliente' => [
                'header_class' => 'bg-emerald-100',
                'header_text_class' => 'text-emerald-800',
                'header_badge_class' => 'bg-emerald-200 text-emerald-700',
                'card_class' => 'bg-emerald-50 border-emerald-100',
            ],
            'Descartado' => [
                'header_class' => 'bg-red-100',
                'header_text_class' => 'text-red-500',
                'header_badge_class' => 'bg-red-300 text-red-500',
                'card_class' => 'bg-red-100 border-red-200',
            ],
        ];

        foreach ($styles as $name => $values) {
            DB::table('stages')->where('name', $name)->update($values);
        }
    }

    public function down(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->dropColumn(['header_class', 'header_text_class', 'header_badge_class', 'card_class']);
        });
    }
};
