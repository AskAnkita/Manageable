<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A client ID and secret pair another website uses to reach the booking API.
 *
 * Only the hash of the secret is kept, so a lost secret cannot be recovered —
 * the owner revokes the credential and issues a new one.
 */
class ApiCredential extends Model
{
    use HasFactory;

    /**
     * Prefix on every client ID, so a key found in someone's config is recognisable.
     */
    public const CLIENT_ID_PREFIX = 'mgb_id_';

    public const SECRET_PREFIX = 'mgb_sk_';

    protected $fillable = [
        'user_id', 'name', 'client_id', 'secret_hash', 'secret_last_four',
        'last_used_at', 'revoked_at',
    ];

    protected $hidden = ['secret_hash'];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Credentials that have not been revoked.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * Issue a new credential, returning it alongside the one and only copy of the
     * plain secret. The caller must show that secret now; it is never readable again.
     *
     * @return array{credential: self, secret: string}
     */
    public static function issueFor(User $user, string $name): array
    {
        $secret = self::SECRET_PREFIX.Str::random(48);

        $credential = $user->apiCredentials()->create([
            'name' => $name,
            'client_id' => self::CLIENT_ID_PREFIX.Str::random(24),
            'secret_hash' => Hash::make($secret),
            'secret_last_four' => Str::substr($secret, -4),
        ]);

        return ['credential' => $credential, 'secret' => $secret];
    }

    public function secretMatches(string $secret): bool
    {
        return Hash::check($secret, $this->secret_hash);
    }

    /**
     * A masked form safe to print in the dashboard next to the client ID.
     */
    public function maskedSecret(): string
    {
        return self::SECRET_PREFIX.str_repeat('•', 8).$this->secret_last_four;
    }
}
