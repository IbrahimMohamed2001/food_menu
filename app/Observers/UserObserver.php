<?php

namespace App\Observers;

use App\Enums\AuditArea;
use App\Enums\StaffRole;
use App\Models\User;
use App\Support\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * Records changes to staff accounts. Alert preferences are personal and stay out of the log.
 */
class UserObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function created(User $user): void
    {
        $this->auditLog->record(AuditArea::Staff, "Added the staff account {$user->name} ({$user->email}) as {$this->roleLabel($user->role)}");
    }

    public function updated(User $user): void
    {
        $this->auditLog->recordChanges(AuditArea::Staff, $user, [
            'name' => fn (string $old, string $new): string => "Renamed the staff account {$old} to {$new}",
            'email' => fn (string $old, string $new): string => "Changed the email of {$user->name} from {$old} to {$new}",
            'role' => fn (?StaffRole $old, ?StaffRole $new): string => "Changed the role of {$user->name} from {$this->roleLabel($old)} to {$this->roleLabel($new)}",
        ]);

        // Signing in can store the same password with a stronger hash. Nobody is signed in yet then,
        // and nobody changed the password.
        if (Auth::guard('web')->check()) {
            $this->auditLog->recordChanges(AuditArea::Staff, $user, [
                'password' => fn (): string => "Changed the password of {$user->name}",
            ]);
        }
    }

    public function deleted(User $user): void
    {
        $this->auditLog->record(AuditArea::Staff, "Deleted the staff account {$user->name} ({$user->email})");
    }

    private function roleLabel(?StaffRole $role): string
    {
        return $role?->getLabel() ?? 'no role';
    }
}
