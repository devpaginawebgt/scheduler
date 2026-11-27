<?php

namespace Database\Seeders;

use App\Models\Stage;
use Illuminate\Database\Seeder;

class StageSeeder extends Seeder
{
    public function run(): void
    {
        $stages = [
            ['name' => 'Nueva',       'position' => 1],
            ['name' => 'Seguimiento', 'position' => 2],
            ['name' => 'Demo',        'position' => 3],
            ['name' => 'Cliente',     'position' => 4],
            ['name' => 'Descartado',  'position' => 5],
        ];

        foreach ($stages as $stage) {
            Stage::updateOrCreate(['position' => $stage['position']], $stage);
        }
    }
}
