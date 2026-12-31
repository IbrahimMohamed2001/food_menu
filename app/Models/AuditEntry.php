<?php

namespace App\Models;

use App\Enums\AuditArea;
use Carbon\CarbonImmutable;
use Database\Factories\AuditEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * One change a staff member made, or a guest's cancellation, in plain words (M15). App\Support\AuditLog writes the entries,
 * and nothing edits them. The nightly model:prune deletes them after the time administrators set
 * on the Settings page.
 *
 * The staff member's name is kept as it was, so the entry still reads right once the account is
 * renamed or deleted. An entry without a name was made on the server, such as by app:create-admin.
 *
 * @property ?int $user_id
 * @property ?string $user_name
 * @property AuditArea $area
 * @property string $description
 * @property CarbonImmutable $created_at
 */
#[Table('audit_log')]
#[Fillable(['user_id', 'user_name', 'area', 'description'])]
class AuditEntry extends Model
{
    /** @use HasFactory<AuditEntryFactory> */
    use HasFactory, MassPrunable;

    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'area' => AuditArea::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * The entries older than the time administrators chose to keep them.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::query()->where(
            'created_at',
            '<',
            now()->subMonthsNoOverflow(AuditSetting::current()->retention_months),
        );
    }

    /**
     * Everyone in the log, deleted accounts included, under the name of their latest entry.
     *
     * @return array<int, string> names keyed by user ID
     */
    public static function staffNames(): array
    {
        return static::query()
            ->whereIn('id', static::query()->selectRaw('max(id)')->whereNotNull('user_id')->groupBy('user_id'))
            ->orderBy('user_name')
            ->pluck('user_name', 'user_id')
            ->all();
    }
}
