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
        return [
            'name' => fake()->name(),
            'nim' => fake()->unique()->numerify('504#####'),
            'study_program' => fake()->randomElement(['Sistem Informasi', 'Teknik Informatika', 'Ilmu Komputer']),
            'email' => fake()->unique()->safeEmail(),
            'timezone' => 'Asia/Jakarta',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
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

    /**
     * Indicate that the model registered via Google without academic profile or password yet.
     */
    public function googleIncomplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim' => null,
            'study_program' => null,
            'password' => null,
            'google_id' => 'google-'.fake()->unique()->numerify('##########'),
            'password_changed_at' => null,
        ]);
    }
}
