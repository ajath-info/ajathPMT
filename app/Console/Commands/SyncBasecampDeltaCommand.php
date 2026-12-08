<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\User;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\Document;
use App\Models\ChatMessage;
use App\Models\Checkin;
use App\Models\Task;

class SyncBasecampDeltaCommand extends Command
{
    protected $signature = 'basecamp:sync-delta {--org=1 : Target organization ID}';

    protected $description = 'Safely and idempotently sync missing Basecamp 4135299 delta records while preserving all live Workspace-only data.';

    public function handle(): int
    {
        $jsonPath = database_path('data/basecamp_4135299_delta.json');
        if (!is_file($jsonPath)) {
            $this->error("Delta data file missing: {$jsonPath}");
            return self::FAILURE;
        }

        $data = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($data)) {
            $this->error('Failed to parse basecamp_4135299_delta.json');
            return self::FAILURE;
        }

        $orgId = (int) $this->option('org');
        $org = Organization::find($orgId) ?? Organization::first();
        if (!$org) {
            $this->error('No organization found in database.');
            return self::FAILURE;
        }
        $orgId = (int) $org->id;

        $counts = [
            'people_synced' => 0,
            'people_deactivated' => 0,
            'projects_updated' => 0,
            'hq_messages_added' => 0,
            'tender_uploads_added' => 0,
            'tender_chats_added' => 0,
            'veggie_updates' => 0,
            'mgmt_comments_added' => 0,
            'tasks_cleaned' => 0,
        ];

        $resolveUser = function (?string $email, string $fallbackName, ?string $jobTitle = null, ?string $bcId = null, ?string $company = null, bool $isActive = true) use ($orgId): User {
            $normEmail = strtolower(trim((string) $email));
            $u = null;
            if ($normEmail !== '') {
                $u = User::whereRaw('LOWER(email) = ?', [$normEmail])->first();
            }
            if (!$u && $bcId) {
                $u = User::where('basecamp_id', $bcId)->first();
            }
            if (!$u) {
                $u = User::where('name', $fallbackName)->first();
            }
            if (!$u) {
                $safeEmail = $normEmail !== '' ? $normEmail : (Str::slug($fallbackName) . '@ajath-sync.local');
                $u = User::create([
                    'name' => $fallbackName,
                    'email' => $safeEmail,
                    'password' => Hash::make(Str::random(40)),
                    'job_title' => $jobTitle ?: 'Team Member',
                    'timezone' => 'Asia/Kolkata',
                    'basecamp_id' => $bcId ?: null,
                ]);
            } else {
                $dirty = false;
                if ($bcId && empty($u->basecamp_id)) {
                    $u->basecamp_id = $bcId;
                    $dirty = true;
                }
                if ($jobTitle && empty($u->job_title)) {
                    $u->job_title = $jobTitle;
                    $dirty = true;
                }
                if ($dirty) $u->save();
            }
            return $u;
        };

        $findProject = function (string $bcId, array $nameCandidates, ?int $fallbackId = null) use ($orgId): ?Project {
            $p = Project::where('organization_id', $orgId)->where('basecamp_id', $bcId)->first();
            if ($p) return $p;
            foreach ($nameCandidates as $cand) {
                $p = Project::where('organization_id', $orgId)->whereRaw('LOWER(name) = ?', [strtolower($cand)])->first();
                if ($p) return $p;
            }
            foreach ($nameCandidates as $cand) {
                $p = Project::where('organization_id', $orgId)->where('name', 'like', '%' . $cand . '%')->first();
                if ($p) return $p;
            }
            if ($fallbackId) {
                $p = Project::where('organization_id', $orgId)->find($fallbackId);
                if ($p) return $p;
            }
            return null;
        };

        // 1. Sync 78 Active People & 43 Companies
        $activeEmails = [];
        $activeUserIds = [];
        foreach ((array) ($data['active_people'] ?? []) as $p) {
            $email = strtolower(trim((string) ($p['email'] ?? '')));
            if ($email === '') continue;
            $activeEmails[] = $email;

            $u = $resolveUser(
                $email,
                $p['name'] ?? $email,
                $p['job_title'] ?? null,
                $p['basecamp_id'] ?? null,
                $p['company'] ?? null
            );
            $activeUserIds[] = (int) $u->id;

            $role = 'MEMBER';
            if (!empty($p['owner'])) $role = 'OWNER';
            elseif (!empty($p['admin'])) $role = 'ADMIN';
            elseif (!empty($p['client'])) $role = 'CLIENT';

            $isOutsider = empty($p['employee']) && empty($p['client']) && empty($p['admin']) && empty($p['owner']);

            $member = OrganizationMember::firstOrNew([
                'organization_id' => $orgId,
                'user_id' => $u->id,
            ]);
            // Never demote an existing OWNER
            if ($member->role !== 'OWNER') {
                $member->role = $role;
            }
            $member->client_company = !empty($p['company']) ? $p['company'] : ($member->client_company ?: null);
            $member->is_active = true;
            $member->is_outside_collaborator = $isOutsider;
            if (!empty($p['auth_badge'])) {
                $member->auth_badge = $p['auth_badge'];
            }
            if (!$member->joined_at) {
                $member->joined_at = !empty($p['created_at']) ? Carbon::parse($p['created_at']) : now();
            }
            $member->save();
            $counts['people_synced']++;
        }

        // Keep active recent authors (e.g. Gaurav Khulbey) active even if not on page 1 of Basecamp people.json
        $recentAuthorIds = Discussion::where('created_at', '>=', now()->subDays(120))
            ->distinct()
            ->pluck('author_id')
            ->filter()
            ->map(fn($v) => (int) $v)
            ->all();
        if (!empty($recentAuthorIds)) {
            foreach ($recentAuthorIds as $authorUid) {
                $member = OrganizationMember::firstOrNew([
                    'organization_id' => $orgId,
                    'user_id' => $authorUid,
                ]);
                if (!$member->role) {
                    $member->role = 'MEMBER';
                }
                $member->is_active = true;
                if (!$member->joined_at) {
                    $member->joined_at = now();
                }
                $member->save();
            }
            $activeUserIds = array_values(array_unique(array_merge($activeUserIds, $recentAuthorIds)));
        }

        // Mark non-active legacy imported accounts inactive WITHOUT deleting them (preserves historical authorship!)
        if (count($activeUserIds) >= 50) {
            $deactivated = OrganizationMember::where('organization_id', $orgId)
                ->whereNotIn('user_id', $activeUserIds)
                ->where('role', '!=', 'OWNER')
                ->where(fn($q) => $q->whereNull('is_active')->orWhere('is_active', true))
                ->update(['is_active' => false]);
            $counts['people_deactivated'] = (int) $deactivated;
        }

        // Persist the 43 companies into org->settings['companies']
        $companyNames = collect($data['active_people'] ?? [])
            ->filter(fn($p) => !empty($p['company']) && strcasecmp($p['company'], $org->name) !== 0)
            ->groupBy(fn($p) => strtolower($p['company']))
            ->map(fn($grp) => [
                'name' => $grp->first()['company'],
                'is_client' => $grp->contains(fn($x) => !empty($x['client'])),
            ])
            ->values()
            ->all();
        if (!empty($companyNames)) {
            $settings = is_array($org->settings) ? $org->settings : [];
            $settings['companies'] = $companyNames;
            $org->settings = $settings;
            $org->save();
        }

        // 2. Sync Project Archive Status & Real Archive Badges (NEVER touch Workspace-native projects >= 213)
        foreach ((array) ($data['projects'] ?? []) as $projData) {
            $bcId = (string) ($projData['basecamp_id'] ?? '');
            $pName = trim((string) ($projData['name'] ?? ''));
            if ($pName === '') continue;

            $nameVariants = [$pName];
            if (strcasecmp($pName, 'MonumentsApp') === 0) {
                $nameVariants[] = 'monumental';
                $nameVariants[] = 'monumental app';
            }

            $proj = $findProject($bcId, $nameVariants);
            if ($proj && (int) $proj->id < 213) {
                $changed = false;
                if ($bcId !== '' && empty($proj->basecamp_id)) {
                    $proj->basecamp_id = $bcId;
                    $changed = true;
                }
                if (($projData['status'] ?? '') === 'ARCHIVED' && $proj->status !== 'ARCHIVED') {
                    $proj->status = 'ARCHIVED';
                    $changed = true;
                }
                if (!empty($projData['archived_by']) && $proj->archived_by !== $projData['archived_by']) {
                    $proj->archived_by = $projData['archived_by'];
                    $changed = true;
                }
                if (!empty($projData['archived_at']) && !$proj->archived_at) {
                    $proj->archived_at = Carbon::parse($projData['archived_at']);
                    $changed = true;
                }
                if ($changed) {
                    $proj->save();
                    $counts['projects_updated']++;
                }
            }
        }

        // 3. HQ Missing Messages (Oct 29 - Dec 5, 2026) — PRESERVES Gaurav's Dec 8 live Workspace posts!
        $hq = $findProject('10007038', ['Ajath Infotech Pvt Ltd HQ'], 4);
        if ($hq) {
            foreach ((array) ($data['hq_messages'] ?? []) as $msg) {
                $bcId = (string) ($msg['basecamp_id'] ?? '');
                $title = trim((string) ($msg['title'] ?? ''));
                if ($title === '' || $title === 'Untitled') continue;

                $createdAt = Carbon::parse($msg['created_at']);
                $exists = Discussion::where('project_id', $hq->id)
                    ->where(function ($q) use ($bcId, $title, $createdAt) {
                        if ($bcId !== '') {
                            $q->where('basecamp_id', $bcId);
                        }
                        $q->orWhere(function ($s) use ($title, $createdAt) {
                            $s->where('title', $title)
                              ->whereDate('created_at', $createdAt->toDateString());
                        });
                    })
                    ->exists();

                if ($exists) continue;

                $author = $resolveUser($msg['author_email'] ?? 'gaurav@ajath.com', $msg['author_name'] ?? 'Gaurav Khulbey', 'Cybersecurity Expert');
                $disc = new Discussion([
                    'project_id' => $hq->id,
                    'basecamp_id' => $bcId ?: null,
                    'title' => $title,
                    'category' => $msg['category'] ?? 'Worklog',
                    'content' => $msg['content'] ?? '',
                    'author_id' => $author->id,
                ]);
                $disc->created_at = $createdAt;
                $disc->updated_at = !empty($msg['updated_at']) ? Carbon::parse($msg['updated_at']) : $createdAt;
                $disc->timestamps = false;
                $disc->save();
                $counts['hq_messages_added']++;
            }
        }

        // 4. Tender (43700779 / WS 29): Folder GEM/2026/B/8256474 + 5 PDFs + 12 Chat messages + custom tool title "Chat" + clean bogus duplicate tasks
        $tender = $findProject('43700779', ['Tender'], 29);
        if ($tender) {
            $cfg = is_array($tender->tools_config) ? $tender->tools_config : [];
            $cfg['campfire'] = array_merge($cfg['campfire'] ?? [], ['enabled' => true, 'title' => 'Chat']);
            $tender->tools_config = $cfg;
            $tender->save();

            // Ensure folder record exists
            $pawan = $resolveUser('pawandeep.kaur.khalsa@gmail.com', 'Pawandeep Kaur', 'Manager');
            if (!Document::where('project_id', $tender->id)->where('title', 'GEM/2026/B/8256474')->exists()) {
                $folderDoc = new Document([
                    'project_id' => $tender->id,
                    'title' => 'GEM/2026/B/8256474',
                    'content' => 'Tender folder synced from Basecamp 4135299',
                    'author_id' => $pawan->id,
                ]);
                $folderDoc->created_at = Carbon::parse('2026-11-13T17:29:00Z');
                $folderDoc->updated_at = $folderDoc->created_at;
                $folderDoc->timestamps = false;
                $folderDoc->save();
            }

            foreach ((array) ($data['tender_uploads'] ?? []) as $up) {
                $bcId = (string) ($up['basecamp_id'] ?? '');
                $exists = Document::where('project_id', $tender->id)
                    ->where(fn($q) => $q->where('basecamp_id', $bcId)->orWhere(fn($s) => $s->where('title', $up['title'])->where('folder_name', $up['folder_name'])))
                    ->exists();
                if ($exists) continue;

                $author = $resolveUser($up['author_email'] ?? 'pawandeep.kaur.khalsa@gmail.com', $up['author_name'] ?? 'Pawandeep Kaur');
                $doc = new Document([
                    'project_id' => $tender->id,
                    'basecamp_id' => $bcId ?: null,
                    'folder_name' => $up['folder_name'] ?? 'GEM/2026/B/8256474',
                    'title' => $up['title'],
                    'file_size' => (int) ($up['file_size'] ?? 0),
                    'mime_type' => $up['mime_type'] ?? 'application/pdf',
                    'content' => '',
                    'author_id' => $author->id,
                ]);
                $doc->created_at = Carbon::parse($up['created_at']);
                $doc->updated_at = $doc->created_at;
                $doc->timestamps = false;
                $doc->save();
                $counts['tender_uploads_added']++;
            }

            foreach ((array) ($data['tender_chats'] ?? []) as $chat) {
                $bcId = (string) ($chat['basecamp_id'] ?? '');
                $exists = ChatMessage::where('project_id', $tender->id)
                    ->where('type', 'project')
                    ->where(fn($q) => $q->where('basecamp_id', $bcId)->orWhere('content', $chat['content']))
                    ->exists();
                if ($exists) continue;

                $sender = $resolveUser($chat['sender_email'] ?? 'pawandeep.kaur.khalsa@gmail.com', $chat['sender_name'] ?? 'Pawandeep Kaur');
                $cm = new ChatMessage([
                    'project_id' => $tender->id,
                    'organization_id' => $orgId,
                    'basecamp_id' => $bcId ?: null,
                    'sender_id' => $sender->id,
                    'content' => $chat['content'],
                    'attachment_name' => $chat['attachment_name'] ?? null,
                    'attachment_size' => $chat['attachment_size'] ?? null,
                    'type' => 'project',
                ]);
                $cm->created_at = Carbon::parse($chat['created_at']);
                $cm->updated_at = $cm->created_at;
                $cm->timestamps = false;
                $cm->save();
                $counts['tender_chats_added']++;
            }

            // Clean duplicate bogus completed Thdc India Limited tasks on Tender (keep 1 if present, delete duplicates)
            $thdcIds = Task::where('project_id', $tender->id)
                ->where('title', 'like', 'Thdc India Limited%')
                ->orderBy('id')
                ->pluck('id');
            if ($thdcIds->count() > 1) {
                $toDelete = $thdcIds->slice(1)->all();
                $counts['tasks_cleaned'] += Task::whereIn('id', $toDelete)->delete();
            }
        }

        // 5. Veggie- Pro Mobile Apps (47706932 / WS 34): Campfire + Check-ins + Message author fixes + 3 Message Boards
        $veggie = $findProject('47706932', ['Veggie- Pro Mobile Apps', 'Veggie- Pro'], 34);
        if ($veggie) {
            $cfg = is_array($veggie->tools_config) ? $veggie->tools_config : [];
            $cfg['message_boards'] = ['Message Board', 'Progress Updates', 'Client Releases'];
            $veggie->tools_config = $cfg;
            $veggie->save();

            foreach ((array) ($data['veggie_chats'] ?? []) as $vc) {
                $bcId = (string) ($vc['basecamp_id'] ?? '');
                if (ChatMessage::where('project_id', $veggie->id)->where('type', 'project')->where(fn($q) => $q->where('basecamp_id', $bcId)->orWhere('content', $vc['content']))->exists()) {
                    continue;
                }
                $sender = $resolveUser($vc['sender_email'] ?? 'nirdesh.verma@ajath.com', $vc['sender_name'] ?? 'Nirdesh Verma');
                $cm = new ChatMessage([
                    'project_id' => $veggie->id,
                    'organization_id' => $orgId,
                    'basecamp_id' => $bcId ?: null,
                    'sender_id' => $sender->id,
                    'content' => $vc['content'],
                    'type' => 'project',
                ]);
                $cm->created_at = Carbon::parse($vc['created_at']);
                $cm->updated_at = $cm->created_at;
                $cm->timestamps = false;
                $cm->save();
                $counts['veggie_updates']++;
            }

            foreach ((array) ($data['veggie_checkins'] ?? []) as $vq) {
                $bcId = (string) ($vq['basecamp_id'] ?? '');
                if (Checkin::where('project_id', $veggie->id)->where(fn($q) => $q->where('basecamp_id', $bcId)->orWhere('question', $vq['question']))->exists()) {
                    continue;
                }
                $askedOfStr = implode(', ', (array) ($vq['asked_of'] ?? []));
                $ch = new Checkin([
                    'project_id' => $veggie->id,
                    'basecamp_id' => $bcId ?: null,
                    'question' => $vq['question'],
                    'frequency' => 'weekly',
                    'time' => '09:00',
                    'is_paused' => (bool) ($vq['is_paused'] ?? false),
                    'asked_of' => $askedOfStr !== '' ? $askedOfStr : null,
                ]);
                $ch->created_at = Carbon::parse($vq['created_at']);
                $ch->updated_at = $ch->created_at;
                $ch->timestamps = false;
                $ch->save();
                $counts['veggie_updates']++;
            }

            foreach ((array) ($data['veggie_messages'] ?? []) as $vm) {
                $author = $resolveUser($vm['author_email'] ?? null, $vm['author_name'] ?? 'Team Member');
                $bcId = (string) ($vm['basecamp_id'] ?? '');
                $existing = Discussion::where('project_id', $veggie->id)
                    ->where(fn($q) => $q->where('basecamp_id', $bcId)->orWhereRaw('TRIM(title) = ?', [trim($vm['title'])]))
                    ->first();
                if ($existing) {
                    $dirty = false;
                    if ((int) $existing->author_id !== (int) $author->id) {
                        $existing->author_id = $author->id;
                        $dirty = true;
                    }
                    if ($bcId && $existing->basecamp_id !== $bcId) {
                        $existing->basecamp_id = $bcId;
                        $dirty = true;
                    }
                    $bName = $vm['board_name'] ?? 'Message Board';
                    if ($existing->board_name !== $bName) {
                        $existing->board_name = $bName;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $existing->timestamps = false;
                        $existing->save();
                        $counts['veggie_updates']++;
                    }
                } else {
                    $disc = new Discussion([
                        'project_id' => $veggie->id,
                        'basecamp_id' => $bcId ?: null,
                        'board_name' => $vm['board_name'] ?? 'Message Board',
                        'title' => trim($vm['title']),
                        'category' => $vm['category'] ?? 'General',
                        'content' => $vm['content'] ?? '',
                        'author_id' => $author->id,
                    ]);
                    $disc->created_at = Carbon::parse($vm['created_at']);
                    $disc->updated_at = $disc->created_at;
                    $disc->timestamps = false;
                    $disc->save();
                    $counts['veggie_updates']++;
                }
            }
        }

        // 6. Ajath Management - 2026 (10377660 / WS 5): 2 missing comments on Daily Scrum – MoM - 21/1/2026 + 2 Card Tables
        $mgmt = $findProject('10377660', ['Ajath Management - 2026'], 5);
        if ($mgmt) {
            $cfg = is_array($mgmt->tools_config) ? $mgmt->tools_config : [];
            $cfg['card_table'] = ['enabled' => true, 'title' => 'Card Table'];
            $cfg['card_tables'] = [
                ['key' => 'board_1', 'title' => 'Card Table (General)'],
                ['key' => 'board_2', 'title' => 'Card Table (Sales Pipeline)'],
            ];
            $mgmt->tools_config = $cfg;
            $mgmt->save();

            $scrumDisc = Discussion::where('project_id', $mgmt->id)
                ->where('title', 'like', '%Daily Scrum%21/1/2026%')
                ->first();
            if ($scrumDisc) {
                foreach ((array) ($data['management_comments'] ?? []) as $mc) {
                    $author = $resolveUser($mc['author_email'] ?? 'manjot@ajath.com', $mc['author_name'] ?? 'Manjot Singh');
                    $snippetPrefix = mb_substr($mc['content'], 0, 40);
                    $exists = DiscussionComment::where('discussion_id', $scrumDisc->id)
                        ->where('content', 'like', $snippetPrefix . '%')
                        ->exists();
                    if ($exists) continue;

                    $dc = new DiscussionComment([
                        'discussion_id' => $scrumDisc->id,
                        'author_id' => $author->id,
                        'content' => $mc['content'],
                    ]);
                    $dc->created_at = Carbon::parse($mc['created_at']);
                    $dc->updated_at = $dc->created_at;
                    $dc->timestamps = false;
                    $dc->save();
                    $counts['mgmt_comments_added']++;
                }
            }
        }

        // 7. Ride My Cars (Edward) (43478015 / WS 26): clear bogus Shachish Sneh assignee on Dependency Checklist template items
        $rmc = $findProject('43478015', ['Ride My Cars (Edward)', 'Ride My Cars'], 26);
        if ($rmc) {
            $shachishId = User::where('email', 'shachish@ajath.com')->value('id') ?? 60;
            $cleared = Task::where('project_id', $rmc->id)
                ->where('list_name', 'Dependency Checklist')
                ->where('assigned_to', $shachishId)
                ->where('status', '!=', 'DONE')
                ->update(['assigned_to' => null]);
            $counts['tasks_cleaned'] += (int) $cleared;
        }

        $summary = sprintf(
            'Synced %d active people (%d legacy marked inactive), %d projects updated, +%d HQ messages, +%d Tender uploads, +%d Tender chat lines, %d Veggie-Pro updates, +%d Management comments, %d tasks cleaned.',
            $counts['people_synced'],
            $counts['people_deactivated'],
            $counts['projects_updated'],
            $counts['hq_messages_added'],
            $counts['tender_uploads_added'],
            $counts['tender_chats_added'],
            $counts['veggie_updates'],
            $counts['mgmt_comments_added'],
            $counts['tasks_cleaned']
        );
        $this->info($summary);

        return self::SUCCESS;
    }
}
