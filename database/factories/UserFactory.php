<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
// Factory tạo dữ liệu giả cho model User khi test hoặc seed database.
class UserFactory extends Factory
{
    /**
     * Mật khẩu dùng chung cho các user giả để tránh hash lặp lại nhiều lần.
     */
    protected static ?string $password;

    /**
     * Khai báo dữ liệu mặc định cho một user giả.
     *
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
        ];
    }

    /**
     * Tạo state cho user chưa xác thực email.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
