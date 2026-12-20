<?php

namespace Modules\User\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Modules\Role\Models\Role;
use Modules\User\Models\User;

/**
 * Backend (admin) users. The model is `User`, the table is `admin`.
 *
 * @extends Factory<User>
 */
class AdminFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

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
            'status' => config('core.enabled'),
            'role_id' => fn () => Role::query()->create([
                'name' => 'Test role',
                'slug' => 'test-role-'.fake()->unique()->numerify('#####'),
                'permissions' => json_encode([]),
            ])->id,
        ];
    }

    /**
     * Give the admin a role holding exactly these permission keys (route names such as "admin.user.index").
     *
     * @param  array<int, string>  $permissions
     */
    public function withRole(array $permissions, string $slug = 'test-role'): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->create([
                'name' => ucfirst(str_replace('-', ' ', $slug)),
                'slug' => $slug,
                'permissions' => json_encode(array_values($permissions)),
            ])->id,
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['status' => config('core.disabled')]);
    }
}
