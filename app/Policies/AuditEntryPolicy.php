<?php

namespace App\Policies;

use App\Models\AuditEntry;
use App\Models\User;

/**
 * Administrators read the audit log, and nobody changes it. Filament allows abilities a policy
 * leaves out, so they are denied explicitly.
 */
class AuditEntryPolicy
{
    /**
     * Determine whether the user can view any entries.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the entry.
     */
    public function view(User $user, AuditEntry $auditEntry): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create entries.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the entry.
     */
    public function update(User $user, AuditEntry $auditEntry): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the entry.
     */
    public function delete(User $user, AuditEntry $auditEntry): bool
    {
        return false;
    }
}
