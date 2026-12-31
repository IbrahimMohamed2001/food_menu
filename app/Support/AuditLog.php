<?php

namespace App\Support;

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records who changed what, in plain words (M15). Model observers record edits, and actions record
 * what is not an edit, such as pairing a tablet.
 *
 * Never put a secret in a description: administrators read them all.
 */
final class AuditLog
{
    /**
     * @param  User|string|null  $by  Who made the change, when it is not the signed-in staff member. A name alone
     *                                stands for someone without an account, such as a guest at a room's tablet.
     */
    public function record(AuditArea $area, string $description, User|string|null $by = null): AuditEntry
    {
        // The panel's guard by name: on the API, the default guard's user is a tablet.
        $user = is_string($by) ? null : $by ?? Auth::guard('web')->user();

        return AuditEntry::query()->create([
            'user_id' => $user?->getKey(),
            'user_name' => is_string($by) ? $by : $user?->name,
            'area' => $area,
            'description' => $description,
        ]);
    }

    /**
     * Records one entry for each of these attributes that the update changed. Call it from the
     * model's `updated` event, while the model still knows the old values.
     *
     * @param  array<string, Closure(mixed, mixed): string>  $descriptions  keyed by attribute, given its old and new value
     */
    public function recordChanges(AuditArea $area, Model $model, array $descriptions): void
    {
        foreach ($descriptions as $attribute => $describe) {
            if ($model->wasChanged($attribute)) {
                $this->record($area, $describe($model->getOriginal($attribute), $model->getAttribute($attribute)));
            }
        }
    }
}
