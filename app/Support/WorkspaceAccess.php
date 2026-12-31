<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;

class WorkspaceAccess
{
    /**
     * Non-directory seed/test project rows excluded from Home, directory, reports, and activity lists.
     */
    public const EXCLUDED_SEED_PROJECT_IDS = [6, 12, 19, 30, 32];

    /**
     * Resolve the active organization ID that the user actually belongs to.
     */
    public static function activeOrgId(User $user): int
    {
        $sessionOrgId = (int) session('active_org_id', 0);
        if ($sessionOrgId > 0) {
            $isMember = OrganizationMember::where('organization_id', $sessionOrgId)
                ->where('user_id', $user->id)
                ->exists();
            if ($isMember) {
                return $sessionOrgId;
            }
        }

        $firstOrgId = (int) (OrganizationMember::where('user_id', $user->id)
            ->orderBy('id')
            ->value('organization_id') ?? 0);

        if ($firstOrgId > 0) {
            return $firstOrgId;
        }

        return (int) (Organization::orderBy('id')->value('id') ?? 1);
    }

    /**
     * Fetch the user's authoritative organization role directly from DB (never trusts session alone).
     */
    public static function orgRole(User $user, ?int $orgId = null): string
    {
        $resolvedOrgId = $orgId && $orgId > 0 ? $orgId : self::activeOrgId($user);
        $role = OrganizationMember::where('organization_id', $resolvedOrgId)
            ->where('user_id', $user->id)
            ->value('role');

        return strtoupper(trim((string) $role));
    }

    public static function isFullAccessRole(?string $role): bool
    {
        return in_array(strtoupper(trim((string) $role)), ['OWNER', 'ADMIN'], true);
    }

    public static function isClientRole(?string $role): bool
    {
        return strtoupper(trim((string) $role)) === 'CLIENT';
    }

    public static function isFullAccess(User $user, ?int $orgId = null): bool
    {
        return self::isFullAccessRole(self::orgRole($user, $orgId));
    }

    public static function isClient(User $user, ?int $orgId = null): bool
    {
        return self::isClientRole(self::orgRole($user, $orgId));
    }

    public static function requireOrgAdmin(User $user, ?int $orgId = null, string $message = 'Only Owners and Administrators can access this page.'): string
    {
        $role = self::orgRole($user, $orgId);
        if (!self::isFullAccessRole($role)) {
            abort(403, $message);
        }
        return $role;
    }

    public static function requireNotClient(User $user, ?int $orgId = null, string $message = 'Clients do not have permission to access this area.'): string
    {
        $role = self::orgRole($user, $orgId);
        if ($role === '' || self::isClientRole($role)) {
            abort(403, $message);
        }
        return $role;
    }

    /**
     * Project IDs in the organization that the user can access.
     *
     * @return int[]
     */
    public static function accessibleProjectIds(int $orgId, User $user, bool $includeArchived = false): array
    {
        $role = self::orgRole($user, $orgId);
        if ($role === '') {
            return [];
        }

        $q = Project::where('organization_id', $orgId)
            ->where('status', '!=', 'TRASHED')
            ->whereNotIn('id', self::EXCLUDED_SEED_PROJECT_IDS);
        if (!$includeArchived) {
            $q->where('status', 'ACTIVE');
        }
        if (!self::isFullAccessRole($role)) {
            $q->whereHas('members', fn ($sq) => $sq->where('user_id', $user->id));
        }

        return $q->pluck('id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * People visible to the user:
     * - For CLIENT and MEMBER (non-admin employee): strictly users sharing at least one non-trashed, non-seed project in the org.
     * - For OWNER/ADMIN: all active organization members.
     *
     * @return int[]
     */
    public static function visibleUserIds(int $orgId, User $user, bool $includeSelf = false): array
    {
        $role = self::orgRole($user, $orgId);
        if ($role === '') {
            return $includeSelf ? [(int) $user->id] : [];
        }

        if (!self::isFullAccessRole($role)) {
            $projIds = self::accessibleProjectIds($orgId, $user, true);
            $ids = [];
            if (!empty($projIds)) {
                $ids = ProjectMember::whereIn('project_id', $projIds)
                    ->pluck('user_id')
                    ->map(fn ($v) => (int) $v)
                    ->unique()
                    ->values()
                    ->all();
            }
            if ($includeSelf && !in_array((int) $user->id, $ids, true)) {
                $ids[] = (int) $user->id;
            } elseif (!$includeSelf) {
                $ids = array_values(array_filter($ids, fn ($id) => $id !== (int) $user->id));
            }
            return $ids;
        }

        $q = OrganizationMember::where('organization_id', $orgId)
            ->where(fn ($sub) => $sub->whereNull('is_active')->orWhere('is_active', true));
        if (!$includeSelf) {
            $q->where('user_id', '!=', $user->id);
        }

        return $q->pluck('user_id')->map(fn ($v) => (int) $v)->unique()->values()->all();
    }

    public static function canInteractWithUser(int $orgId, User $actor, int $targetUserId): bool
    {
        if ((int) $actor->id === $targetUserId) {
            return true;
        }
        $allowed = self::visibleUserIds($orgId, $actor, false);
        return in_array($targetUserId, $allowed, true);
    }

    /**
     * Check whether a tool is visible on the project for the given org role.
     */
    public static function canSeeTool(Project $project, string $toolKey, string $orgRole): bool
    {
        $cfg = $project->resolvedToolsConfig();
        if (!isset($cfg[$toolKey])) {
            return !self::isClientRole($orgRole);
        }
        $tool = $cfg[$toolKey];
        if (!($tool['enabled'] ?? false)) {
            return false;
        }
        if (self::isClientRole($orgRole)) {
            return (bool) ($tool['client_visible'] ?? false);
        }
        return true;
    }

    /**
     * Check whether a project item (Discussion, Task, Document) is visible for the given org role.
     */
    public static function canSeeItem($item, string $orgRole): bool
    {
        if (!$item) {
            return false;
        }
        if (self::isClientRole($orgRole)) {
            return (bool) ($item->is_client_visible ?? false);
        }
        return true;
    }

    /**
     * Deduplicate secondary alias accounts for non-admin rosters, preferring the primary account
     * (lowest user ID). Also suppresses unverified single-word first-name aliases (e.g. "Manjot")
     * when a verified full-name account sharing that first name (e.g. "Manjot Singh") is present.
     */
    public static function dedupePeople($users)
    {
        $deduped = collect($users)
            ->sortBy('id')
            ->unique(fn ($u) => strtolower(trim((string) ($u->name ?? ''))))
            ->values();

        $verifiedFirstNames = [];
        foreach ($deduped as $u) {
            $norm = strtolower(trim((string) ($u->name ?? '')));
            if (!str_contains($norm, ' ')) {
                continue;
            }
            $attrs = method_exists($u, 'getAttributes') ? $u->getAttributes() : [];
            $isVerified = !array_key_exists('email_verified_at', $attrs) || !empty($u->email_verified_at);
            if ($isVerified) {
                $first = explode(' ', $norm)[0];
                $verifiedFirstNames[$first] = true;
            }
        }

        if (!empty($verifiedFirstNames)) {
            $deduped = $deduped->reject(function ($u) use ($verifiedFirstNames) {
                $norm = strtolower(trim((string) ($u->name ?? '')));
                if ($norm === '' || str_contains($norm, ' ') || !isset($verifiedFirstNames[$norm])) {
                    return false;
                }
                $attrs = method_exists($u, 'getAttributes') ? $u->getAttributes() : [];
                return array_key_exists('email_verified_at', $attrs) && empty($u->email_verified_at);
            })->values();
        }

        return $deduped
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
