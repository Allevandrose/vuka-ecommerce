<?php

namespace Database\Factories;

use App\Enums\UserType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'user_type' => UserType::Customer->value,
            'is_active' => true,
            'auth_provider' => 'local',
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    // ============================================
    // ROLE STATES
    // ============================================

    public function customer(): static
    {
        return $this->state(fn(array $attributes) => [
            'user_type' => UserType::Customer->value,
            'is_active' => true,
            'approved_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn(array $attributes) => [
            'user_type' => UserType::Admin->value,
            'is_active' => true,
            'approved_at' => now(),
        ]);
    }

    public function delivery(): static
    {
        return $this->state(fn(array $attributes) => [
            'user_type' => UserType::Delivery->value,
            'is_active' => true,
            'approved_at' => now(),
        ]);
    }

    public function pickup(): static
    {
        return $this->state(fn(array $attributes) => [
            'user_type' => UserType::Pickup->value,
            'is_active' => true,
            'approved_at' => now(),
        ]);
    }

    public function vendor(): static
    {
        return $this->state(fn(array $attributes) => [
            'user_type' => UserType::Vendor->value,
            'is_active' => true,
            'approved_at' => now(),
        ]);
    }

    // ============================================
    // STATUS STATES
    // ============================================

    public function unapproved(): static
    {
        return $this->state(fn(array $attributes) => [
            'approved_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function weekendOverride(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_weekend_override' => true,
        ]);
    }

    public function googleOnly(): static
    {
        return $this->state(fn(array $attributes) => [
            'password' => null,
            'google_id' => (string) Str::uuid(),
            'auth_provider' => 'google',
        ]);
    }
}
