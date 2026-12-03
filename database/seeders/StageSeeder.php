<?php

namespace Database\Seeders;

use App\Models\Stage;
use Illuminate\Database\Seeder;

class StageSeeder extends Seeder
{
    public function run(): void
    {
        $stages = [
            [
                'name' => 'Nueva',
                'position' => 1,
                'header_class' => 'bg-white',
                'header_text_class' => 'text-gray-800',
                'header_badge_class' => 'bg-gray-100 text-gray-400',
                'card_class' => 'bg-white border-gray-100',
            ],
            [
                'name' => 'Demo',
                'position' => 2,
                'header_class' => 'bg-orange-100',
                'header_text_class' => 'text-orange-800',
                'header_badge_class' => 'bg-orange-200 text-orange-700',
                'card_class' => 'bg-orange-50 border-orange-100',
            ],
            [
                'name' => 'Cotizacion',
                'position' => 3,
                'header_class' => 'bg-blue-100',
                'header_text_class' => 'text-blue-800',
                'header_badge_class' => 'bg-blue-200 text-blue-700',
                'card_class' => 'bg-blue-50 border-blue-100',
            ],
            [
                'name' => 'Cliente',
                'position' => 4,
                'header_class' => 'bg-emerald-100',
                'header_text_class' => 'text-emerald-800',
                'header_badge_class' => 'bg-emerald-200 text-emerald-700',
                'card_class' => 'bg-emerald-50 border-emerald-100',
            ],
            [
                'name' => 'Descartado',
                'position' => 5,
                'header_class' => 'bg-red-100',
                'header_text_class' => 'text-red-500',
                'header_badge_class' => 'bg-red-300 text-red-500',
                'card_class' => 'bg-red-100 border-red-200',
            ],
        ];

        foreach ($stages as $stage) {
            Stage::updateOrCreate(['position' => $stage['position']], $stage);
        }
    }
}
