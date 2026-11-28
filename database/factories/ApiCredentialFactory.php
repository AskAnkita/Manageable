<?php

namespace Database\Factories;

use App\Models\ApiCredential;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApiCredential>
 */
class ApiCredentialFactory extends Factory
{
    protected $model = ApiCredential::class;

    /**
     * The secret every factory-made credential is given, so tests can sign requests.
     */
    public const TEST_SECRET = ApiCredential::SECRET_PREFIX.'testsecrettestsecrettestsecrettestsecret12345678';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true).' site',
            'client_id' => ApiCredential::CLIENT_ID_PREFIX.Str::random(24),
            'secret_hash' => Hash::make(self::TEST_SECRET),
            'secret_last_four' => Str::substr(self::TEST_SECRET, -4),
            'last_used_at' => null,
            'revoked_at' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => ['revoked_at' => now()]);
    }
}
