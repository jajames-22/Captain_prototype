<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();

        return [
            'first_name' => $firstName,
            'middle_name' => fake()->optional(0.4)->lastName(),
            'last_name' => $lastName,
            'name' => $firstName.' '.$lastName,
            'email' => fake()->unique()->safeEmail(),
            'academic_status' => fake()->randomElement(['Undergraduate', 'Graduate', 'Faculty', 'Independent Researcher']),
            'schools' => [fake()->company().' University'],
            'major_field' => fake()->randomElement(['Computer Science', 'Marine Biology', 'Information Systems', 'Environmental Science']),
            'bio' => fake()->sentence(12),
            'credentials' => [
                'titles' => [],
                'orcid' => null,
                'google_scholar' => null,
                'researchgate' => null,
            ],
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'active_context' => 'researcher',
            'is_system_admin' => false,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function systemAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_system_admin' => true,
            'academic_status' => 'Faculty',
        ]);
    }
}
