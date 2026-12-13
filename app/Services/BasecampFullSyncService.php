<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Checkin;
use App\Models\CheckinAnswer;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\Document;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ScheduleEvent;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Support\RichText;
use App\Support\Slugger;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BasecampFullSyncService
{
    /** @var array<string, User> */
    private array $userCache = [];

    /** @var array<string, Project> */
    private array $projectCache = [];

    /** @var array<string, Discussion> */
    private array $discussionCache = [];

    /** @var array<string, Task> */
    private array $taskCache = [];

    /** @var array<string, Checkin> */
    private array $checkinCache = [];

    private bool $hasDcBcId = false;
    private bool $hasTcBcId = false;
    private bool $hasCaBcId = false;
    private bool $hasSeBcId = false;

    /**
     * Safely and idempotently sync a batch payload exported from Basecamp 4/5 JSON API.
     * NEVER deletes or overwrites Workspace-native records (where basecamp_id IS NULL).
     */
    public function syncPayload(array $payload, int $orgId, int $fallbackUserId): array
    {
        $org = Organization::find($orgId) ?? Organization::firstOrFail();
        $orgId = (int) $org->id;

        $this->hasDcBcId = Schema::hasColumn('discussion_comments', 'basecamp_id');
        $this->hasTcBcId = Schema::hasColumn('task_comments', 'basecamp_id');
        $this->hasCaBcId = Schema::hasColumn('checkin_answers', 'basecamp_id');
        $this->hasSeBcId = Schema::hasTable('schedule_events') && Schema::hasColumn('schedule_events', 'basecamp_id');

        $stats = [
            'projects_synced' => 0,
            'people_synced' => 0,
            'discussions_updated' => 0,
            'discussions_created' => 0,
            'discussion_comments_synced' => 0,
            'tasks_synced' => 0,
            'task_comments_synced' => 0,
            'documents_synced' => 0,
            'chat_messages_synced' => 0,
            'checkins_synced' => 0,
            'checkin_answers_synced' => 0,
            'schedule_events_synced' => 0,
        ];

        // 1. People
        foreach ((array) ($payload['people'] ?? []) as $p) {
            if (!is_array($p)) {
                continue;
            }
            $this->resolveUser($p, $orgId, true);
            $stats['people_synced']++;
        }

        // 2. Projects
        foreach ((array) ($payload['projects'] ?? []) as $projData) {
            if (!is_array($projData)) {
                continue;
            }
            $proj = $this->upsertProject($projData, $orgId, $fallbackUserId);
            if ($proj) {
                $stats['projects_synced']++;
                if (!empty($projData['members']) && is_array($projData['members'])) {
                    foreach ($projData['members'] as $mData) {
                        if (!is_array($mData)) {
                            continue;
                        }
                        $u = $this->resolveUser($mData, $orgId, false);
                        $pRole = !empty($mData['client']) ? 'PROJECT_CLIENT' : 'PROJECT_MEMBER';
                        ProjectMember::firstOrCreate(
                            ['project_id' => $proj->id, 'user_id' => $u->id],
                            ['role' => $pRole]
                        );
                    }
                }
            }
        }

        // 3. Discussions (Message Board full HTML bodies)
        foreach ((array) ($payload['discussions'] ?? []) as $m) {
            if (!is_array($m)) {
                continue;
            }
            $proj = $this->findProjectForItem($m, $orgId);
            if (!$proj) {
                continue;
            }
            $res = $this->upsertDiscussion($m, $proj, $orgId, $fallbackUserId);
            if ($res === 'created') {
                $stats['discussions_created']++;
            } elseif ($res === 'updated') {
                $stats['discussions_updated']++;
            }
        }

        // 4. Discussion Comments
        foreach ((array) ($payload['discussion_comments'] ?? []) as $c) {
            if (!is_array($c)) {
                continue;
            }
            if ($this->upsertDiscussionComment($c, $orgId, $fallbackUserId)) {
                $stats['discussion_comments_synced']++;
            }
        }

        // 5. Tasks (To-dos with full HTML descriptions)
        foreach ((array) ($payload['tasks'] ?? []) as $t) {
            if (!is_array($t)) {
                continue;
            }
            $proj = $this->findProjectForItem($t, $orgId);
            if (!$proj) {
                continue;
            }
            if ($this->upsertTask($t, $proj, $orgId, $fallbackUserId)) {
                $stats['tasks_synced']++;
            }
        }

        // 6. Task Comments
        foreach ((array) ($payload['task_comments'] ?? []) as $tc) {
            if (!is_array($tc)) {
                continue;
            }
            if ($this->upsertTaskComment($tc, $orgId, $fallbackUserId)) {
                $stats['task_comments_synced']++;
            }
        }

        // 7. Documents & Uploads
        foreach ((array) ($payload['documents'] ?? []) as $d) {
            if (!is_array($d)) {
                continue;
            }
            $proj = $this->findProjectForItem($d, $orgId);
            if (!$proj) {
                continue;
            }
            if ($this->upsertDocument($d, $proj, $orgId, $fallbackUserId)) {
                $stats['documents_synced']++;
            }
        }

        // 8. Chat Messages (Campfire)
        foreach ((array) ($payload['chat_messages'] ?? []) as $cm) {
            if (!is_array($cm)) {
                continue;
            }
            $proj = $this->findProjectForItem($cm, $orgId);
            if (!$proj) {
                continue;
            }
            if ($this->upsertChatMessage($cm, $proj, $orgId, $fallbackUserId)) {
                $stats['chat_messages_synced']++;
            }
        }

        // 9. Check-in Questions & Answers
        foreach ((array) ($payload['checkins'] ?? []) as $ch) {
            if (!is_array($ch)) {
                continue;
            }
            $proj = $this->findProjectForItem($ch, $orgId);
            if (!$proj) {
                continue;
            }
            if ($this->upsertCheckin($ch, $proj)) {
                $stats['checkins_synced']++;
            }
        }
        foreach ((array) ($payload['checkin_answers'] ?? []) as $ca) {
            if (!is_array($ca)) {
                continue;
            }
            if ($this->upsertCheckinAnswer($ca, $orgId, $fallbackUserId)) {
                $stats['checkin_answers_synced']++;
            }
        }

        // 10. Schedule Events
        if (Schema::hasTable('schedule_events')) {
            foreach ((array) ($payload['schedule_events'] ?? []) as $ev) {
                if (!is_array($ev)) {
                    continue;
                }
                $proj = $this->findProjectForItem($ev, $orgId);
                if (!$proj) {
                    continue;
                }
                if ($this->upsertScheduleEvent($ev, $proj, $orgId, $fallbackUserId)) {
                    $stats['schedule_events_synced']++;
                }
            }
        }

        Slugger::flushCache();
        $this->discussionCache = [];
        $this->taskCache = [];
        $this->checkinCache = [];

        return $stats;
    }

    private function resolveUser(array $data, int $orgId, bool $syncOrgMembership): User
    {
        $bcId = trim((string) ($data['id'] ?? ($data['basecamp_id'] ?? '')));
        $email = strtolower(trim((string) ($data['email_address'] ?? ($data['email'] ?? ''))));
        $name = trim((string) ($data['name'] ?? ''));
        $title = trim((string) ($data['title'] ?? ($data['job_title'] ?? '')));
        $company = trim((string) ($data['company']['name'] ?? (is_string($data['company'] ?? null) ? $data['company'] : '')));

        $cacheKey = $bcId !== '' ? ('bc:' . $bcId) : ($email !== '' ? ('em:' . $email) : ('nm:' . strtolower($name)));
        if (isset($this->userCache[$cacheKey])) {
            return $this->userCache[$cacheKey];
        }

        $u = null;
        if ($bcId !== '') {
            $u = User::where('basecamp_id', $bcId)->first();
        }
        if (!$u && $email !== '') {
            $u = User::whereRaw('LOWER(email) = ?', [$email])->first();
        }
        if (!$u && $name !== '') {
            $u = User::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        }

        if (!$u) {
            $safeName = $name !== '' ? $name : ($email !== '' ? explode('@', $email)[0] : 'Basecamp Member');
            $safeEmail = $email !== '' ? $email : (Slugger::clean($safeName, 'member') . '-' . ($bcId ?: rand(1000, 9999)) . '@ajath-sync.local');
            $u = User::create([
                'name' => $safeName,
                'email' => $safeEmail,
                'password' => Hash::make(Str::random(40)),
                'job_title' => $title !== '' ? $title : 'Team Member',
                'timezone' => 'Asia/Kolkata',
                'basecamp_id' => $bcId !== '' ? $bcId : null,
            ]);
        } else {
            $dirty = false;
            if ($bcId !== '' && empty($u->basecamp_id)) {
                $u->basecamp_id = $bcId;
                $dirty = true;
            }
            if ($title !== '' && (empty($u->job_title) || $u->job_title === 'Team Member')) {
                $u->job_title = $title;
                $dirty = true;
            }
            if ($dirty) {
                $u->save();
            }
        }

        if ($syncOrgMembership) {
            $role = 'MEMBER';
            if (!empty($data['owner'])) {
                $role = 'OWNER';
            } elseif (!empty($data['admin'])) {
                $role = 'ADMIN';
            } elseif (!empty($data['client'])) {
                $role = 'CLIENT';
            }
            $member = OrganizationMember::firstOrNew([
                'organization_id' => $orgId,
                'user_id' => $u->id,
            ]);
            if ($member->role !== 'OWNER') {
                $member->role = $role;
            }
            if ($company !== '') {
                $member->client_company = $company;
            }
            if (!$member->exists) {
                $member->is_active = true;
                $member->joined_at = now();
            }
            $member->save();
        }

        $this->userCache[$cacheKey] = $u;
        return $u;
    }

    private function upsertProject(array $data, int $orgId, int $fallbackUserId): ?Project
    {
        $bcId = trim((string) ($data['id'] ?? ($data['basecamp_id'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        if ($bcId === '' && $name === '') {
            return null;
        }

        $proj = null;
        if ($bcId !== '') {
            $proj = Project::where('organization_id', $orgId)->where('basecamp_id', $bcId)->first();
        }
        if (!$proj && $name !== '') {
            $proj = Project::where('organization_id', $orgId)->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        }

        $statusRaw = strtolower((string) ($data['status'] ?? 'active'));
        $status = $statusRaw === 'archived' ? 'ARCHIVED' : ($statusRaw === 'trashed' ? 'TRASHED' : 'ACTIVE');

        if (!$proj) {
            $proj = new Project([
                'organization_id' => $orgId,
                'basecamp_id' => $bcId !== '' ? $bcId : null,
                'name' => $name !== '' ? $name : ('Project ' . $bcId),
                'description' => trim((string) ($data['description'] ?? '')),
                'status' => $status,
                'created_by' => $fallbackUserId,
            ]);
            if (!empty($data['created_at'])) {
                $proj->created_at = $this->parseDate($data['created_at']);
                $proj->updated_at = $this->parseDate($data['updated_at'] ?? $data['created_at']);
                $proj->timestamps = false;
            }
            $proj->save();
        } else {
            // Never overwrite Workspace-native projects that have no basecamp_id if matched accidentally
            $dirty = false;
            if ($bcId !== '' && empty($proj->basecamp_id)) {
                $proj->basecamp_id = $bcId;
                $dirty = true;
            }
            $desc = trim((string) ($data['description'] ?? ''));
            if ($desc !== '' && empty($proj->description)) {
                $proj->description = $desc;
                $dirty = true;
            }
            if ($dirty) {
                $proj->save();
            }
        }

        if ($bcId !== '') {
            $this->projectCache[$bcId] = $proj;
        }

        return $proj;
    }

    private function findProjectForItem(array $item, int $orgId): ?Project
    {
        $bcId = trim((string) ($item['project_bc_id'] ?? ($item['bucket_id'] ?? ($item['bucket']['id'] ?? ''))));
        if ($bcId !== '' && isset($this->projectCache[$bcId])) {
            return $this->projectCache[$bcId];
        }
        if ($bcId !== '') {
            $p = Project::where('organization_id', $orgId)->where('basecamp_id', $bcId)->first();
            if ($p) {
                $this->projectCache[$bcId] = $p;
                return $p;
            }
        }
        $pName = trim((string) ($item['project_name'] ?? ($item['bucket']['name'] ?? '')));
        if ($pName !== '') {
            $p = Project::where('organization_id', $orgId)->whereRaw('LOWER(name) = ?', [strtolower($pName)])->first();
            if ($p) {
                if ($bcId !== '') {
                    $this->projectCache[$bcId] = $p;
                }
                return $p;
            }
        }

        return null;
    }

    private function upsertDiscussion(array $m, Project $proj, int $orgId, int $fallbackUserId): ?string
    {
        $bcId = trim((string) ($m['id'] ?? ($m['basecamp_id'] ?? '')));
        $title = trim((string) ($m['subject'] ?? ($m['title'] ?? '')));
        if ($title === '') {
            $title = 'Untitled';
        }

        $rawHtml = (string) ($m['content'] ?? '');
        $cleanHtml = RichText::sanitize($rawHtml);
        $createdAt = !empty($m['created_at']) ? $this->parseDate($m['created_at']) : null;
        $updatedAt = !empty($m['updated_at']) ? $this->parseDate($m['updated_at']) : $createdAt;

        $authorId = $fallbackUserId;
        if (!empty($m['creator']) && is_array($m['creator'])) {
            $authorId = $this->resolveUser($m['creator'], $orgId, false)->id;
        }

        $disc = null;
        if ($bcId !== '') {
            $disc = Discussion::where('project_id', $proj->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$disc && $createdAt) {
            // Fallback match by title + ±1 day (timezone tolerance) ONLY if existing row has no conflicting basecamp_id
            $disc = Discussion::where('project_id', $proj->id)
                ->where(function ($q) use ($bcId) {
                    $q->whereNull('basecamp_id')->orWhere('basecamp_id', '')->orWhere('basecamp_id', $bcId);
                })
                ->whereRaw('TRIM(title) = ?', [$title])
                ->whereBetween('created_at', [
                    $createdAt->copy()->subDay()->startOfDay(),
                    $createdAt->copy()->addDay()->endOfDay(),
                ])
                ->first();
        }

        $category = trim((string) ($m['category']['name'] ?? (is_string($m['category'] ?? null) ? $m['category'] : '')));
        $boardName = trim((string) ($m['board_name'] ?? ($m['parent']['title'] ?? '')));
        $visibleToClients = (bool) ($m['visible_to_clients'] ?? ($m['is_client_visible'] ?? false));

        $mode = 'updated';
        if (!$disc) {
            $disc = new Discussion([
                'project_id' => $proj->id,
                'basecamp_id' => $bcId !== '' ? $bcId : null,
                'title' => Str::limit($title, 250, ''),
                'category' => $category !== '' ? $category : 'General',
                'board_name' => $boardName !== '' ? $boardName : null,
                'content' => $cleanHtml,
                'author_id' => $authorId,
                'is_client_visible' => $visibleToClients,
            ]);
            if ($createdAt) {
                $disc->created_at = $createdAt;
                $disc->updated_at = $updatedAt ?? $createdAt;
                $disc->timestamps = false;
            }
            $disc->save();
            $mode = 'created';
        } else {
            if ($bcId !== '' && empty($disc->basecamp_id)) {
                $disc->basecamp_id = $bcId;
            }
            if ($cleanHtml !== '') {
                $disc->content = $cleanHtml;
            }
            if ($title !== '' && $title !== 'Untitled') {
                $disc->title = Str::limit($title, 250, '');
            }
            if ($category !== '') {
                $disc->category = $category;
            }
            if ($boardName !== '') {
                $disc->board_name = $boardName;
            }
            $disc->is_client_visible = $visibleToClients;
            if (!empty($m['creator']) && is_array($m['creator'])) {
                $disc->author_id = $authorId;
            }
            if ($createdAt) {
                $disc->created_at = $createdAt;
                $disc->updated_at = $updatedAt ?? $createdAt;
            }
            $disc->timestamps = false;
            $disc->save();
        }

        if ($bcId !== '') {
            $this->discussionCache[$bcId] = $disc;
        }

        return $mode;
    }

    private function upsertDiscussionComment(array $c, int $orgId, int $fallbackUserId): bool
    {
        $discBcId = trim((string) ($c['discussion_bc_id'] ?? ($c['parent']['id'] ?? '')));
        if ($discBcId === '') {
            return false;
        }

        $disc = $this->discussionCache[$discBcId] ?? Discussion::where('basecamp_id', $discBcId)->first();
        if (!$disc) {
            return false;
        }
        $this->discussionCache[$discBcId] = $disc;

        $bcId = trim((string) ($c['id'] ?? ($c['basecamp_id'] ?? '')));
        $cleanHtml = RichText::sanitize((string) ($c['content'] ?? ''));
        if ($cleanHtml === '') {
            return false;
        }

        $authorId = $fallbackUserId;
        if (!empty($c['creator']) && is_array($c['creator'])) {
            $authorId = $this->resolveUser($c['creator'], $orgId, false)->id;
        }

        $createdAt = !empty($c['created_at']) ? $this->parseDate($c['created_at']) : null;
        $updatedAt = !empty($c['updated_at']) ? $this->parseDate($c['updated_at']) : $createdAt;

        $existing = null;
        if ($this->hasDcBcId && $bcId !== '') {
            $existing = DiscussionComment::where('discussion_id', $disc->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$existing && $createdAt) {
            $existing = DiscussionComment::where('discussion_id', $disc->id)
                ->where('author_id', $authorId)
                ->where('created_at', $createdAt->toDateTimeString())
                ->first();
        }

        if (!$existing) {
            $dc = new DiscussionComment([
                'discussion_id' => $disc->id,
                'author_id' => $authorId,
                'content' => $cleanHtml,
            ]);
            if ($this->hasDcBcId && $bcId !== '') {
                $dc->basecamp_id = $bcId;
            }
            if ($createdAt) {
                $dc->created_at = $createdAt;
                $dc->updated_at = $updatedAt ?? $createdAt;
                $dc->timestamps = false;
            }
            $dc->save();
        } else {
            $existing->content = $cleanHtml;
            $existing->author_id = $authorId;
            if ($this->hasDcBcId && $bcId !== '' && empty($existing->basecamp_id)) {
                $existing->basecamp_id = $bcId;
            }
            if ($createdAt) {
                $existing->created_at = $createdAt;
                $existing->updated_at = $updatedAt ?? $createdAt;
            }
            $existing->timestamps = false;
            $existing->save();
        }

        return true;
    }

    private function upsertTask(array $t, Project $proj, int $orgId, int $fallbackUserId): bool
    {
        $bcId = trim((string) ($t['id'] ?? ($t['basecamp_id'] ?? '')));
        $title = trim((string) ($t['content'] ?? ($t['title'] ?? '')));
        if ($bcId === '' && $title === '') {
            return false;
        }

        $descRaw = (string) ($t['description'] ?? ($t['notes'] ?? ''));
        $cleanDesc = RichText::sanitize($descRaw);
        $listName = trim((string) ($t['list_name'] ?? ($t['parent']['title'] ?? 'To-dos')));
        $status = !empty($t['completed']) || strtoupper((string) ($t['status'] ?? '')) === 'DONE' ? 'DONE' : 'TODO';
        $dueOn = !empty($t['due_on']) ? substr((string) $t['due_on'], 0, 10) : null;
        $visibleToClients = (bool) ($t['visible_to_clients'] ?? ($t['is_client_visible'] ?? false));

        $creatorId = $fallbackUserId;
        if (!empty($t['creator']) && is_array($t['creator'])) {
            $creatorId = $this->resolveUser($t['creator'], $orgId, false)->id;
        }
        $assigneeId = null;
        if (!empty($t['assignees'][0]) && is_array($t['assignees'][0])) {
            $assigneeId = $this->resolveUser($t['assignees'][0], $orgId, false)->id;
        } elseif (!empty($t['assignee']) && is_array($t['assignee'])) {
            $assigneeId = $this->resolveUser($t['assignee'], $orgId, false)->id;
        }

        $createdAt = !empty($t['created_at']) ? $this->parseDate($t['created_at']) : null;
        $updatedAt = !empty($t['updated_at']) ? $this->parseDate($t['updated_at']) : $createdAt;

        $task = null;
        if ($bcId !== '') {
            $task = Task::where('project_id', $proj->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$task && $title !== '') {
            $task = Task::where('project_id', $proj->id)
                ->where(function ($q) use ($bcId) {
                    $q->whereNull('basecamp_id')->orWhere('basecamp_id', '')->orWhere('basecamp_id', $bcId);
                })
                ->whereRaw('TRIM(title) = ?', [$title])
                ->first();
        }

        if (!$task) {
            $task = new Task([
                'project_id' => $proj->id,
                'basecamp_id' => $bcId !== '' ? $bcId : null,
                'list_name' => Str::limit($listName ?: 'To-dos', 240, ''),
                'title' => Str::limit($title ?: 'Untitled To-do', 250, ''),
                'description' => $cleanDesc !== '' ? $cleanDesc : null,
                'status' => $status,
                'priority' => 'MEDIUM',
                'due_date' => $dueOn,
                'assigned_to' => $assigneeId,
                'created_by' => $creatorId,
                'is_client_visible' => $visibleToClients,
            ]);
            if ($createdAt) {
                $task->created_at = $createdAt;
                $task->updated_at = $updatedAt ?? $createdAt;
                $task->timestamps = false;
            }
            $task->save();
        } else {
            if ($bcId !== '' && empty($task->basecamp_id)) {
                $task->basecamp_id = $bcId;
            }
            if ($cleanDesc !== '') {
                $task->description = $cleanDesc;
            }
            if ($listName !== '') {
                $task->list_name = Str::limit($listName, 240, '');
            }
            $task->status = $status;
            if ($dueOn) {
                $task->due_date = $dueOn;
            }
            if ($assigneeId !== null) {
                $task->assigned_to = $assigneeId;
            }
            $task->is_client_visible = $visibleToClients;
            if ($createdAt) {
                $task->created_at = $createdAt;
                $task->updated_at = $updatedAt ?? $createdAt;
            }
            $task->timestamps = false;
            $task->save();
        }

        if ($bcId !== '') {
            $this->taskCache[$bcId] = $task;
        }

        return true;
    }

    private function upsertTaskComment(array $tc, int $orgId, int $fallbackUserId): bool
    {
        $taskBcId = trim((string) ($tc['task_bc_id'] ?? ($tc['parent']['id'] ?? '')));
        if ($taskBcId === '') {
            return false;
        }
        $task = $this->taskCache[$taskBcId] ?? Task::where('basecamp_id', $taskBcId)->first();
        if (!$task) {
            return false;
        }
        $this->taskCache[$taskBcId] = $task;

        $bcId = trim((string) ($tc['id'] ?? ($tc['basecamp_id'] ?? '')));
        $cleanHtml = RichText::sanitize((string) ($tc['content'] ?? ''));
        if ($cleanHtml === '') {
            return false;
        }

        $authorId = $fallbackUserId;
        if (!empty($tc['creator']) && is_array($tc['creator'])) {
            $authorId = $this->resolveUser($tc['creator'], $orgId, false)->id;
        }
        $createdAt = !empty($tc['created_at']) ? $this->parseDate($tc['created_at']) : null;
        $updatedAt = !empty($tc['updated_at']) ? $this->parseDate($tc['updated_at']) : $createdAt;

        $existing = null;
        if ($this->hasTcBcId && $bcId !== '') {
            $existing = TaskComment::where('task_id', $task->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$existing && $createdAt) {
            $existing = TaskComment::where('task_id', $task->id)
                ->where('author_id', $authorId)
                ->where('created_at', $createdAt->toDateTimeString())
                ->first();
        }

        if (!$existing) {
            $row = new TaskComment([
                'task_id' => $task->id,
                'author_id' => $authorId,
                'content' => $cleanHtml,
            ]);
            if ($this->hasTcBcId && $bcId !== '') {
                $row->basecamp_id = $bcId;
            }
            if ($createdAt) {
                $row->created_at = $createdAt;
                $row->updated_at = $updatedAt ?? $createdAt;
                $row->timestamps = false;
            }
            $row->save();
        } else {
            $existing->content = $cleanHtml;
            $existing->author_id = $authorId;
            if ($this->hasTcBcId && $bcId !== '' && empty($existing->basecamp_id)) {
                $existing->basecamp_id = $bcId;
            }
            if ($createdAt) {
                $existing->created_at = $createdAt;
                $existing->updated_at = $updatedAt ?? $createdAt;
            }
            $existing->timestamps = false;
            $existing->save();
        }

        return true;
    }

    private function upsertDocument(array $d, Project $proj, int $orgId, int $fallbackUserId): bool
    {
        $bcId = trim((string) ($d['id'] ?? ($d['basecamp_id'] ?? '')));
        $title = trim((string) ($d['filename'] ?? ($d['title'] ?? '')));
        if ($bcId === '' && $title === '') {
            return false;
        }

        $cleanHtml = RichText::sanitize((string) ($d['content'] ?? ($d['description'] ?? '')));
        $folderName = trim((string) ($d['folder_name'] ?? ($d['parent']['title'] ?? '')));
        if ($folderName === 'Docs & Files') {
            $folderName = '';
        }
        $authorId = $fallbackUserId;
        if (!empty($d['creator']) && is_array($d['creator'])) {
            $authorId = $this->resolveUser($d['creator'], $orgId, false)->id;
        }
        $createdAt = !empty($d['created_at']) ? $this->parseDate($d['created_at']) : null;
        $updatedAt = !empty($d['updated_at']) ? $this->parseDate($d['updated_at']) : $createdAt;

        $doc = null;
        if ($bcId !== '') {
            $doc = Document::where('project_id', $proj->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$doc && $title !== '') {
            $doc = Document::where('project_id', $proj->id)->whereRaw('TRIM(title) = ?', [$title])->first();
        }

        if (!$doc) {
            $doc = new Document([
                'project_id' => $proj->id,
                'basecamp_id' => $bcId !== '' ? $bcId : null,
                'title' => Str::limit($title ?: 'Document', 250, ''),
                'folder_name' => $folderName !== '' ? Str::limit($folderName, 240, '') : null,
                'content' => $cleanHtml,
                'file_size' => isset($d['byte_size']) ? (int) $d['byte_size'] : null,
                'mime_type' => $d['content_type'] ?? null,
                'is_client_visible' => (bool) ($d['visible_to_clients'] ?? false),
                'author_id' => $authorId,
            ]);
            if ($createdAt) {
                $doc->created_at = $createdAt;
                $doc->updated_at = $updatedAt ?? $createdAt;
                $doc->timestamps = false;
            }
            $doc->save();
        } else {
            if ($bcId !== '' && empty($doc->basecamp_id)) {
                $doc->basecamp_id = $bcId;
            }
            if ($cleanHtml !== '') {
                $doc->content = $cleanHtml;
            }
            if ($folderName !== '' && empty($doc->folder_name)) {
                $doc->folder_name = Str::limit($folderName, 240, '');
            }
            if (isset($d['byte_size']) && empty($doc->file_size)) {
                $doc->file_size = (int) $d['byte_size'];
            }
            if (!empty($d['content_type']) && empty($doc->mime_type)) {
                $doc->mime_type = $d['content_type'];
            }
            $doc->is_client_visible = (bool) ($d['visible_to_clients'] ?? $doc->is_client_visible);
            if ($createdAt) {
                $doc->created_at = $createdAt;
                $doc->updated_at = $updatedAt ?? $createdAt;
            }
            $doc->timestamps = false;
            $doc->save();
        }

        return true;
    }

    private function upsertChatMessage(array $cm, Project $proj, int $orgId, int $fallbackUserId): bool
    {
        $bcId = trim((string) ($cm['id'] ?? ($cm['basecamp_id'] ?? '')));
        $rawContent = (string) ($cm['content'] ?? '');
        $cleanText = RichText::isHtml($rawContent) ? RichText::sanitize($rawContent) : trim(str_replace(["\r\n", "\r"], "\n", $rawContent));
        $attName = $cm['attachment_name'] ?? ($cm['attachments'][0]['filename'] ?? null);
        $attSize = isset($cm['attachment_size']) ? (int) $cm['attachment_size'] : (isset($cm['attachments'][0]['byte_size']) ? (int) $cm['attachments'][0]['byte_size'] : null);
        if ($cleanText === '' && $attName) {
            $cleanText = '[Attachment: ' . $attName . ']';
        }
        if ($cleanText === '') {
            return false;
        }

        $senderId = $fallbackUserId;
        if (!empty($cm['creator']) && is_array($cm['creator'])) {
            $senderId = $this->resolveUser($cm['creator'], $orgId, false)->id;
        }
        $createdAt = !empty($cm['created_at']) ? $this->parseDate($cm['created_at']) : null;

        $existing = null;
        if ($bcId !== '') {
            $existing = ChatMessage::where('project_id', $proj->id)->where('type', 'project')->where('basecamp_id', $bcId)->first();
        }
        if (!$existing && $createdAt) {
            $existing = ChatMessage::where('project_id', $proj->id)
                ->where('type', 'project')
                ->where('sender_id', $senderId)
                ->where('created_at', $createdAt->toDateTimeString())
                ->first();
        }

        if (!$existing) {
            $row = new ChatMessage([
                'project_id' => $proj->id,
                'organization_id' => $orgId,
                'basecamp_id' => $bcId !== '' ? $bcId : null,
                'sender_id' => $senderId,
                'content' => $cleanText,
                'attachment_name' => $attName,
                'attachment_size' => $attSize,
                'type' => 'project',
            ]);
            if ($createdAt) {
                $row->created_at = $createdAt;
                $row->updated_at = $createdAt;
                $row->timestamps = false;
            }
            $row->save();
        } else {
            if ($bcId !== '' && empty($existing->basecamp_id)) {
                $existing->basecamp_id = $bcId;
            }
            $existing->content = $cleanText;
            if ($attName && empty($existing->attachment_name)) {
                $existing->attachment_name = $attName;
            }
            if ($attSize && empty($existing->attachment_size)) {
                $existing->attachment_size = $attSize;
            }
            $existing->timestamps = false;
            $existing->save();
        }

        return true;
    }

    private function upsertCheckin(array $ch, Project $proj): bool
    {
        $bcId = trim((string) ($ch['id'] ?? ($ch['basecamp_id'] ?? '')));
        $question = trim((string) ($ch['title'] ?? ($ch['question'] ?? '')));
        if ($bcId === '' && $question === '') {
            return false;
        }

        $row = null;
        if ($bcId !== '') {
            $row = Checkin::where('project_id', $proj->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$row && $question !== '') {
            $row = Checkin::where('project_id', $proj->id)->where('question', $question)->first();
        }

        $createdAt = !empty($ch['created_at']) ? $this->parseDate($ch['created_at']) : null;
        if (!$row) {
            $row = new Checkin([
                'project_id' => $proj->id,
                'basecamp_id' => $bcId !== '' ? $bcId : null,
                'question' => Str::limit($question ?: 'Check-in', 250, ''),
                'frequency' => (string) ($ch['schedule']['frequency'] ?? ($ch['frequency'] ?? 'weekly')),
                'time' => (string) ($ch['schedule']['hour'] ?? ($ch['time'] ?? '09:00')),
                'is_paused' => (bool) ($ch['paused'] ?? ($ch['is_paused'] ?? false)),
            ]);
            if ($createdAt) {
                $row->created_at = $createdAt;
                $row->updated_at = $createdAt;
                $row->timestamps = false;
            }
            $row->save();
        } elseif ($bcId !== '' && empty($row->basecamp_id)) {
            $row->basecamp_id = $bcId;
            $row->save();
        }

        if ($bcId !== '') {
            $this->checkinCache[$bcId] = $row;
        }

        return true;
    }

    private function upsertCheckinAnswer(array $ca, int $orgId, int $fallbackUserId): bool
    {
        $checkinBcId = trim((string) ($ca['checkin_bc_id'] ?? ($ca['parent']['id'] ?? '')));
        if ($checkinBcId === '') {
            return false;
        }
        $ch = $this->checkinCache[$checkinBcId] ?? Checkin::where('basecamp_id', $checkinBcId)->first();
        if (!$ch) {
            return false;
        }
        $this->checkinCache[$checkinBcId] = $ch;

        $bcId = trim((string) ($ca['id'] ?? ($ca['basecamp_id'] ?? '')));
        $cleanHtml = RichText::sanitize((string) ($ca['content'] ?? ($ca['answer'] ?? '')));
        if ($cleanHtml === '') {
            return false;
        }

        $userId = $fallbackUserId;
        if (!empty($ca['creator']) && is_array($ca['creator'])) {
            $userId = $this->resolveUser($ca['creator'], $orgId, false)->id;
        }
        $createdAt = !empty($ca['created_at']) ? $this->parseDate($ca['created_at']) : null;

        $existing = null;
        if ($this->hasCaBcId && $bcId !== '') {
            $existing = CheckinAnswer::where('checkin_id', $ch->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$existing && $createdAt) {
            $existing = CheckinAnswer::where('checkin_id', $ch->id)
                ->where('user_id', $userId)
                ->where('created_at', $createdAt->toDateTimeString())
                ->first();
        }

        if (!$existing) {
            $row = new CheckinAnswer([
                'checkin_id' => $ch->id,
                'user_id' => $userId,
                'answer' => $cleanHtml,
            ]);
            if ($this->hasCaBcId && $bcId !== '') {
                $row->basecamp_id = $bcId;
            }
            if ($createdAt) {
                $row->created_at = $createdAt;
                $row->updated_at = $createdAt;
                $row->timestamps = false;
            }
            $row->save();
        } else {
            $existing->answer = $cleanHtml;
            $existing->timestamps = false;
            $existing->save();
        }

        return true;
    }

    private function upsertScheduleEvent(array $ev, Project $proj, int $orgId, int $fallbackUserId): bool
    {
        $bcId = trim((string) ($ev['id'] ?? ($ev['basecamp_id'] ?? '')));
        $title = trim((string) ($ev['summary'] ?? ($ev['title'] ?? '')));
        if ($title === '') {
            return false;
        }

        $startsAt = !empty($ev['starts_at']) ? $this->parseDate($ev['starts_at']) : null;
        $endsAt = !empty($ev['ends_at']) ? $this->parseDate($ev['ends_at']) : $startsAt;
        if (!$startsAt) {
            return false;
        }

        $creatorId = $fallbackUserId;
        if (!empty($ev['creator']) && is_array($ev['creator'])) {
            $creatorId = $this->resolveUser($ev['creator'], $orgId, false)->id;
        }
        $notes = RichText::sanitize((string) ($ev['description'] ?? ($ev['notes'] ?? '')));

        $existing = null;
        if ($this->hasSeBcId && $bcId !== '') {
            $existing = ScheduleEvent::where('project_id', $proj->id)->where('basecamp_id', $bcId)->first();
        }
        if (!$existing) {
            $existing = ScheduleEvent::where('project_id', $proj->id)
                ->where('title', $title)
                ->whereDate('start_date', $startsAt->toDateString())
                ->first();
        }

        $attrs = [
            'organization_id' => $orgId,
            'project_id' => $proj->id,
            'created_by' => $creatorId,
            'title' => Str::limit($title, 250, ''),
            'notes' => $notes !== '' ? $notes : null,
            'start_date' => $startsAt->toDateString(),
            'end_date' => ($endsAt ?? $startsAt)->toDateString(),
            'start_time' => !empty($ev['all_day']) ? null : $startsAt->timezone('Asia/Kolkata')->format('g:ia'),
            'end_time' => !empty($ev['all_day']) ? null : ($endsAt ? $endsAt->timezone('Asia/Kolkata')->format('g:ia') : null),
            'all_day' => (bool) ($ev['all_day'] ?? false),
        ];
        if ($this->hasSeBcId && $bcId !== '') {
            $attrs['basecamp_id'] = $bcId;
        }

        if (!$existing) {
            ScheduleEvent::create($attrs);
        } else {
            $existing->fill($attrs);
            $existing->save();
        }

        return true;
    }

    private function parseDate(mixed $val): ?Carbon
    {
        if (empty($val)) {
            return null;
        }
        try {
            return Carbon::parse((string) $val);
        } catch (\Throwable) {
            return null;
        }
    }
}
