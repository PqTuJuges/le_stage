<?php

namespace Database\Factories;

use App\Enums\AgreementStatus;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Internship>
 */
class InternshipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->intern(),
            'company_name' => fake()->company(),
            'company_number' => null,
            'mentor_name' => fake()->name(),
            'mentor_email' => fake()->safeEmail(),
            'mentor_phone' => fake()->phoneNumber(),
            'starts_on' => now()->startOfMonth()->toDateString(),
            'ends_on' => now()->endOfMonth()->toDateString(),
            'already_employed' => false,
            'agreement_status' => AgreementStatus::Pending,
        ];
    }

    public function signed(): static
    {
        return $this->state(fn () => [
            'agreement_status' => AgreementStatus::Signed,
            'agreement_signed_at' => now()->toDateString(),
        ]);
    }
}
