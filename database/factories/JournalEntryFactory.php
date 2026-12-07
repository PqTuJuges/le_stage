<?php

namespace Database\Factories;

use App\Enums\Location;
use App\Models\Internship;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'internship_id' => Internship::factory()->signed(),
            'worked_on' => now()->startOfMonth()->addDays(fake()->unique()->numberBetween(0, 27))->toDateString(),
            'hours' => 7.5,
            'location' => Location::OnSite,
            'tasks' => fake()->sentence(),
        ];
    }
}
