<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @var array{organization_id:int,unit_id:int}|null
     */
    protected static ?array $defaultTenant = null;

    public function configure(): static
    {
        return $this->afterMaking(function (User $user): void {
            if ($user->organization_id && $user->unit_id) {
                return;
            }

            $tenant = $this->createTenant();

            $user->organization_id ??= $tenant['organization_id'];
            $user->unit_id ??= $tenant['unit_id'];
        });
    }

    /**
     * Define the model's default state.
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
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * @return array{organization_id:int,unit_id:int}
     */
    private function createTenant(): array
    {
        $cached = $this->resolveCachedTenant();
        if ($cached !== null) {
            return $cached;
        }

        $slugBase = Str::slug(fake()->unique()->company() . '-' . fake()->unique()->numerify('###'));

        $organization = Organization::query()->create([
            'name' => fake()->company(),
            'slug' => $slugBase,
            'active' => true,
        ]);

        $unit = Unit::query()->create([
            'organization_id' => $organization->id,
            'name' => 'Matriz',
            'slug' => $slugBase,
            'is_headquarters' => true,
            'active' => true,
        ]);

        self::$defaultTenant = [
            'organization_id' => (int) $organization->id,
            'unit_id' => (int) $unit->id,
        ];

        return self::$defaultTenant;
    }

    /**
     * @return array{organization_id:int,unit_id:int}|null
     */
    private function resolveCachedTenant(): ?array
    {
        if (self::$defaultTenant === null) {
            return null;
        }

        $organizationId = (int) (self::$defaultTenant['organization_id'] ?? 0);
        $unitId = (int) (self::$defaultTenant['unit_id'] ?? 0);

        if ($organizationId <= 0 || $unitId <= 0) {
            return null;
        }

        $unitExists = Unit::query()
            ->where('organization_id', $organizationId)
            ->whereKey($unitId)
            ->exists();

        return $unitExists ? self::$defaultTenant : null;
    }
}
