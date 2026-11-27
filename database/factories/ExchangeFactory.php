<?php

namespace Database\Factories;

use App\Models\Exchange;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExchangeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'listing_id' => SkillListing::factory(),
            'offered_skill_id' => Skill::factory(),
            'requester_id' => User::factory(),
            // The recipient is always the listing owner.
            'recipient_id' => fn (array $attributes) => SkillListing::find($attributes['listing_id'])->user_id,
            'message' => fake()->sentence(12),
            'status' => Exchange::PENDING,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => Exchange::ACTIVE, 'started_at' => now()->subDays(3)]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => Exchange::COMPLETED, 'started_at' => now()->subDays(20), 'completed_at' => now()->subDay()]);
    }
}
