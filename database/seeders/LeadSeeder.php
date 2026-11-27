<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\Stage;
use Illuminate\Database\Seeder;

class LeadSeeder extends Seeder
{
    public function run(): void
    {
        $stages = [
            ['name' => 'Nueva',       'count' => 2, 'details' => false],
            ['name' => 'Demo',        'count' => 2, 'details' => true],
            ['name' => 'Seguimiento', 'count' => 1, 'details' => true],
            ['name' => 'Cliente',     'count' => 1, 'details' => true],
            ['name' => 'Descartado',  'count' => 1, 'details' => true],
        ];

        foreach ($stages as $entry) {
            $stage = Stage::where('name', $entry['name'])->first();

            $factory = Lead::factory()->count($entry['count']);

            if ($entry['details']) {
                $factory = $factory->withDetails();
            }

            $factory->create(['stage_id' => $stage->id]);
        }
    }
}
