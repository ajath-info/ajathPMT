<?php

namespace App\Services;

use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkspaceNotification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Extract mentioned user IDs from text like "@Gaurav" or "@Shachish Sneh".
     */
    public static function extractMentionedUserIds(string $text, int $orgId): array
    {
        if (!str_contains($text, '@')) {
            return [];
        }
        $lower = strtolower($text);
        $memberIds = OrganizationMember::where('organization_id', $orgId)
            ->where(fn($q) => $q->whereNull('is_active')->orWhere('is_active', true))
            ->pluck('user_id');

        $users = User::whereIn('id', $memberIds)->get(['id', 'name', 'email']);
        $mentioned = [];
        foreach ($users as $u) {
            $name = strtolower(trim((string) $u->name));
            if ($name === '') {
                continue;
            }
            $first = strtolower(explode(' ', $name)[0]);
            if (
                str_contains($lower, '@' . $name) ||
                (strlen($first) >= 3 && preg_match('/@' . preg_quote($first, '/') . '\b/i', $text))
            ) {
                $mentioned[] = (int) $u->id;
            }
        }
        return array_values(array_unique($mentioned));
    }

    /**
     * Create in-app notifications and optionally send email notifications respecting each user's preferences.
     */
    public static function notifyUsers(
        iterable $recipients,
        User $actor,
        array $payload,
        bool $isPingOrMention = false,
        array $mentionedUserIds = []
    ): int {
        if (!Schema::hasTable('workspace_notifications')) {
            return 0;
        }

        $orgId = (int) ($payload['organization_id'] ?? session('active_org_id', 1));
        $projectId = isset($payload['project_id']) ? (int) $payload['project_id'] : null;
        $projectName = (string) ($payload['project_name'] ?? '');
        $type = (string) ($payload['type'] ?? 'message');
        $title = Str::limit((string) ($payload['title'] ?? 'New update'), 240);
        $snippet = Str::limit(preg_replace('/\s+/', ' ', trim((string) ($payload['snippet'] ?? ''))), 280);
        $url = \App\Support\Slugger::rewriteUrlString((string) ($payload['url'] ?? '/'));
        $sendEmails = (bool) ($payload['send_email'] ?? true);

        $seen = [];
        $created = 0;
        $emailsSent = 0;
        $maxSyncEmails = 6;

        foreach ($recipients as $recipient) {
            if (!$recipient instanceof User) {
                continue;
            }
            $uid = (int) $recipient->id;
            if ($uid === (int) $actor->id || isset($seen[$uid])) {
                continue;
            }
            $seen[$uid] = true;

            $isMention = in_array($uid, $mentionedUserIds, true);
            $directAlert = $isPingOrMention || $isMention;

            try {
                WorkspaceNotification::create([
                    'organization_id' => $orgId,
                    'user_id' => $uid,
                    'actor_id' => $actor->id,
                    'project_id' => $projectId,
                    'type' => $isMention ? 'mention' : $type,
                    'title' => $title,
                    'snippet' => $snippet,
                    'url' => $url,
                    'is_read' => false,
                    'is_bubbled' => false,
                ]);
                $created++;
            } catch (\Throwable $e) {
                continue;
            }

            if (!$sendEmails || $emailsSent >= $maxSyncEmails || !WorkspaceMailer::isConfigured()) {
                continue;
            }

            if (self::shouldSendEmailTo($recipient, $directAlert)) {
                $subjectPrefix = $projectName !== '' ? "[{$projectName}] " : '[Ajath Workspace] ';
                $subject = $subjectPrefix . Str::limit($title, 90);
                if (WorkspaceMailer::sendNotificationEmail(
                    $recipient,
                    $actor,
                    $subject,
                    $title,
                    $snippet ?: $title,
                    $url,
                    $projectName
                )) {
                    $emailsSent++;
                }
            }
        }

        return $created;
    }

    /**
     * Notify members of a project (plus mentioned users), excluding the actor.
     */
    public static function notifyProjectMembers(
        Project $project,
        User $actor,
        array $payload,
        ?array $onlyUserIds = null,
        string $textForMentions = ''
    ): int {
        $orgId = (int) ($project->organization_id ?: session('active_org_id', 1));
        $mentionedIds = $textForMentions !== '' ? self::extractMentionedUserIds($textForMentions, $orgId) : [];

        if (is_array($onlyUserIds)) {
            $targetIds = array_values(array_unique(array_merge($onlyUserIds, $mentionedIds)));
            $recipients = User::whereIn('id', $targetIds)->get();
        } else {
            $project->loadMissing('members');
            $recipients = $project->members;
            if (!empty($mentionedIds)) {
                $extra = User::whereIn('id', $mentionedIds)->get();
                $recipients = $recipients->merge($extra)->unique('id');
            }
        }

        $payload['organization_id'] = $orgId;
        $payload['project_id'] = $project->id;
        $payload['project_name'] = $project->name;

        return self::notifyUsers($recipients, $actor, $payload, false, $mentionedIds);
    }

    public static function shouldSendEmailTo(User $recipient, bool $isPingOrMention): bool
    {
        if (!WorkspaceMailer::isDeliverableEmail($recipient->email)) {
            return false;
        }
        $prefs = $recipient->getNotificationPrefs();
        if (empty($prefs['notifications_on']) || !empty($prefs['silenced']) || empty($prefs['send_email'])) {
            return false;
        }
        if (($prefs['what_choice'] ?? 'everything') === 'pings_mentions' && !$isPingOrMention) {
            return false;
        }
        if (($prefs['when_choice'] ?? 'always') === 'work_hours') {
            $now = now()->timezone($recipient->timezone ?: 'Asia/Kolkata');
            if ($now->isWeekend()) {
                return false;
            }
            $hhmm = $now->format('H:i');
            $start = (string) ($prefs['work_start'] ?? '09:00');
            $end = (string) ($prefs['work_end'] ?? '18:00');
            if ($hhmm < $start || $hhmm > $end) {
                return false;
            }
        }
        return true;
    }
}
