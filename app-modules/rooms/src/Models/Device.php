<?php

namespace Modules\Rooms\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Modules\Rooms\Database\Factories\DeviceFactory;

#[Fillable(['room_id', 'name', 'identifier', 'paired_at', 'last_seen_at', 'app_version', 'revoked_at'])]
class Device extends Model
{
    /**
     * A tablet counts as offline after this long without contact. It calls GET /devices/me every
     * 5 minutes, so 15 minutes means it missed at least two heartbeats.
     */
    public const OFFLINE_AFTER_MINUTES = 15;

    /** @use HasFactory<DeviceFactory> */
    use Authenticatable, HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paired_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * The plain-text Sanctum token, available only on the instance returned by PairDevice.
     * It is a declared property, so Eloquent never treats it as an attribute or relation
     * and it is never persisted.
     */
    public ?string $plainTextToken = null;

    /**
     * The room this device is paired to (null when revoked).
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * The pairing codes that created this device.
     */
    public function pairingCodes(): HasMany
    {
        return $this->hasMany(DevicePairingCode::class);
    }

    /**
     * Determine whether this device is currently active (paired, not revoked).
     */
    public function isActive(): bool
    {
        return $this->revoked_at === null && $this->room_id !== null;
    }

    /**
     * Revoke this device: set revoked_at, clear room_id, and delete its tokens.
     */
    public function revoke(): void
    {
        DB::transaction(function () {
            $this->tokens()->delete();
            $this->update([
                'revoked_at' => now(),
                'room_id' => null,
            ]);
        });
    }

    /**
     * Record that the tablet contacted the server, with the app version it reported, if any.
     *
     * last_seen_at moves at most once a minute and app_version only when it changes,
     * so most requests write nothing.
     */
    public function recordContact(?string $appVersion): void
    {
        $changes = [];

        if ($this->last_seen_at === null || $this->last_seen_at->diffInSeconds(now()) >= 60) {
            $changes['last_seen_at'] = now();
        }

        if ($appVersion !== null && $appVersion !== $this->app_version) {
            $changes['app_version'] = $appVersion;
        }

        if ($changes !== []) {
            $this->update($changes);
        }
    }

    /**
     * Determine whether the tablet contacted the server within the last OFFLINE_AFTER_MINUTES.
     */
    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->isAfter(now()->subMinutes(self::OFFLINE_AFTER_MINUTES));
    }

    /**
     * Tablets that contacted the server within the last OFFLINE_AFTER_MINUTES.
     */
    #[Scope]
    protected function online(Builder $query): void
    {
        $query->where('last_seen_at', '>', now()->subMinutes(self::OFFLINE_AFTER_MINUTES));
    }

    /**
     * Tablets with no contact for OFFLINE_AFTER_MINUTES, or none since they were paired.
     */
    #[Scope]
    protected function offline(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('last_seen_at')
            ->orWhere('last_seen_at', '<=', now()->subMinutes(self::OFFLINE_AFTER_MINUTES)));
    }
}
