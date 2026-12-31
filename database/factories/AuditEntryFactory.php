<?php

namespace Database\Factories;

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditEntry>
 */
class AuditEntryFactory extends Factory
{
    /**
     * Define the model's default state: an entry made on the server, without a staff member.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'user_name' => null,
            'area' => AuditArea::Menu,
            'description' => fake()->sentence(),
        ];
    }

    public function by(User $user): static
    {
        return $this->state(['user_id' => $user->id, 'user_name' => $user->name]);
    }
}
