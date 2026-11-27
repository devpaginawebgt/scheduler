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
            'whatsapp_name'   => fake()->name(),
            'phone'           => fake()->e164PhoneNumber(),
            'conversation_id' => null,
            'stage_id'        => 1,
            'appointment_id'  => null,
            'name'            => null,
            'company'         => null,
            'email'           => null,
            'messages'        => null,
            'business'        => null,
            'source'          => null,
        ];
    }

    public function withDetails(): static
    {
        return $this->state(fn () => [
            'name'     => fake()->name(),
            'company'  => fake()->optional(0.8)->company(),
            'email'    => fake()->optional(0.8)->safeEmail(),
            'messages' => fake()->numberBetween(10, 2000),
            'business' => fake()->optional(0.7)->bs(),
            'source'   => fake()->randomElement([
                'meta_ad',
                'landing_demo',
                'landing_question',
                'landing_price',
            ]),
        ]);
    }
}
