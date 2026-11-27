<?php

namespace Database\Factories;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'whatsapp_name' => fake()->name(),
            'conversation_id' => null,
            'stage_id' => fake()->numberBetween(1, 5),
            'appointment_id' => null,
            'name' => fake()->optional(0.7)->name(),
            'company' => fake()->optional(0.6)->company(),
            'email' => fake()->optional(0.6)->safeEmail(),
            'messages' => fake()->optional(0.5)->numberBetween(10, 2000),
            'business' => fake()->optional(0.5)->bs(),
            'source' => fake()->optional(0.8)->randomElement([
                'meta_ad',
                'landing_demo',
                'landing_question',
                'landing_price',
            ]),
        ];
    }
}
