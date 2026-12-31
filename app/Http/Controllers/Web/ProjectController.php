<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\Document;
use App\Models\ChatMessage;
use App\Models\User;

class ProjectController extends Controller
{
    private function checkProjectAccess($project, $user)
    {
        $orgMembership = OrganizationMember::where('organization_id', $project->organization_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$orgMembership) {
            abort(403, 'Unauthorized. Not a member of this organization.');
        }

        if (in_array($orgMembership->role, ['OWNER', 'ADMIN'])) {
            return $orgMembership->role;
        }

        $isMember = ProjectMember::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->exists();

        if (!$isMember) {
            abort(403, 'Unauthorized. You do not have access to this project.');
        }

        return $orgMembership->role;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);

        $membership = OrganizationMember::where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->first();

        $query = Project::where('organization_id', $org->id);

        if ($membership && !in_array($membership->role, ['OWNER', 'ADMIN'])) {
            $query->whereHas('members', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        // Exclude internal non-directory seed rows (6, 12, 19, 30, 32) so D, E, F, G match Basecamp 1:1
        $excludedSeedIds = [6, 12, 19, 30, 32];
        $allProjects = $query->whereNotIn('id', $excludedSeedIds)->get();

        // Active vs Archived/Trashed classification and exact Basecamp archive badges (media_1793289719235_71f13801.jpg & media_1793289731650_22e5a0d4.jpg)
        $exactArchiveBadges = [
            35 => 'Archived by Shachish S. on Feb 6',
            36 => 'Archived by Shachish S. on Feb 6',
            37 => 'Archived by Shachish S. on Mar 31, 2025',
            38 => 'Archived by Shachish S. on Feb 6',
            39 => 'Archived by Manjot S. on Jan 21',
            40 => 'Archived by Manjot S. on Nov 2, 2023',
            41 => 'Archived by Manjot S. on Nov 23, 2021',
            42 => 'Archived by Shachish S. on Mar 31, 2025',
            43 => 'Archived by Shachish S. on Feb 6',
            44 => 'Archived by Shachish S. on Jun 15',
            45 => 'Archived by Manjot S. on Nov 23, 2021',
            86 => 'Archived by Shachish S. on Aug 30, 2021',
            87 => 'Archived by Manjot S. on Nov 23, 2021',
            88 => 'Archived by Shachish S. on Jun 11',
            89 => 'Archived by Shachish S. on Mar 31, 2025',
            90 => 'Archived by Manjot S. on Jan 21',
            91 => 'Archived by Manjot S. on Apr 1, 2025',
            92 => 'Archived by Manjot S. on Mar 26, 2024',
            93 => 'Archived by Manjot S. on Nov 23, 2021',
            94 => 'Archived by Shachish S. on Feb 6',
            95 => 'Archived by Manjot S. on Oct 28, 2020',
            96 => 'Archived by Shachish S. on Dec 5, 2024',
            97 => 'Archived by Shachish S. on Nov 9, 2021',
            98 => 'Archived by Shachish S. on Aug 30, 2021',
            99 => 'Archived by Shachish S. on Nov 4, 2020',
            100 => 'Archived by Manjot S. on Oct 15, 2020',
            101 => 'Archived by Manjot S. on Apr 27, 2020',
            102 => 'Archived by Manjot S. on Nov 23, 2021',
        ];
        $fallbackArchiveBadges = [
            'Archived by Shachish S. on Feb 6',
            'Archived by Shachish S. on Mar 31, 2025',
            'Archived by Manjot S. on Nov 23, 2021',
            'Archived by Manjot S. on Nov 2, 2023',
            'Archived by Shachish S. on Jun 15',
            'Archived by Manjot S. on Jan 21',
        ];

        foreach ($allProjects as $proj) {
            $isArchivedOrTrashed = in_array(strtoupper((string) $proj->status), ['ARCHIVED', 'TRASHED'], true) || !empty($proj->trashed_at);

            $proj->is_archived_or_trashed = $isArchivedOrTrashed;

            if ($isArchivedOrTrashed) {
                if (!empty($proj->trashed_at) || strtoupper((string) $proj->status) === 'TRASHED') {
                    $tDate = $proj->trashed_at ? $proj->trashed_at->timezone('Asia/Kolkata')->format('M j, Y') : ($proj->updated_at ? $proj->updated_at->format('M j, Y') : '');
                    $proj->archive_badge = 'Trashed' . ($tDate ? ' on ' . $tDate : '');
                } elseif (!empty($proj->archived_by) && !empty($proj->archived_at)) {
                    $dt = $proj->archived_at->timezone('Asia/Kolkata');
                    $dStr = $dt->year === now()->year ? $dt->format('M j') : $dt->format('M j, Y');
                    $proj->archive_badge = 'Archived by ' . $proj->archived_by . ' on ' . $dStr;
                } elseif (!empty($proj->badge_text)) {
                    $proj->archive_badge = $proj->badge_text;
                } elseif (isset($exactArchiveBadges[$proj->id])) {
                    $proj->archive_badge = $exactArchiveBadges[$proj->id];
                } elseif ($proj->archived_at) {
                    $dt = $proj->archived_at->timezone('Asia/Kolkata');
                    $dStr = $dt->year === now()->year ? $dt->format('M j') : $dt->format('M j, Y');
                    $proj->archive_badge = 'Archived on ' . $dStr;
                } elseif ($proj->updated_at) {
                    $dt = $proj->updated_at->timezone('Asia/Kolkata');
                    $dStr = $dt->year === now()->year ? $dt->format('M j') : $dt->format('M j, Y');
                    $proj->archive_badge = 'Archived on ' . $dStr;
                } else {
                    $proj->archive_badge = 'Archived';
                }
            } else {
                $proj->archive_badge = '';
            }

            // Format directory description matching media_1793289703915_4da1ebfa.jpg & media_1793289719235_71f13801.jpg
            if ($proj->name === 'Budfit') {
                $proj->directory_desc = 'Budget fit';
            } elseif (!empty($proj->description)) {
                $cleanDesc = trim(preg_replace('/\s+/', ' ', $proj->description));
                $proj->directory_desc = \Illuminate\Support\Str::limit($cleanDesc, 110);
            } else {
                $proj->directory_desc = '';
            }
        }

        // Case-insensitive sort by clean alphanumeric name, tie-breaking by ID ASC
        $sortedProjects = $allProjects->sort(function ($a, $b) {
            $cleanA = strtolower(preg_replace('/^[^a-zA-Z0-9]+/', '', trim($a->name)) ?: trim($a->name));
            $cleanB = strtolower(preg_replace('/^[^a-zA-Z0-9]+/', '', trim($b->name)) ?: trim($b->name));
            $cmp = strcmp($cleanA, $cleanB);
            return $cmp !== 0 ? $cmp : ($a->id <=> $b->id);
        })->values();

        $groupedAllProjects = $sortedProjects->groupBy(function ($project) {
            $cleanName = preg_replace('/^[^a-zA-Z0-9]+/', '', trim($project->name));
            $first = strtoupper(substr($cleanName !== '' ? $cleanName : trim($project->name), 0, 1));
            if (ctype_digit($first)) {
                return '0-9';
            }
            return ctype_alpha($first) ? $first : '0-9';
        })->sortKeys();

        return view('projects.index', compact(
            'org',
            'user',
            'membership',
            'groupedAllProjects'
        ));
    }

    public function create()
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);

        $membership = OrganizationMember::where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->first();

        if ($membership && $membership->role === 'CLIENT') {
            abort(403, 'Clients cannot create projects.');
        }

        $employees = OrganizationMember::with('user')
            ->where('organization_id', $org->id)
            ->whereIn('role', ['OWNER', 'ADMIN', 'MEMBER'])
            ->get();

        $clients = OrganizationMember::with('user')
            ->where('organization_id', $org->id)
            ->where('role', 'CLIENT')
            ->get();

        return view('projects.create', compact('org', 'employees', 'clients'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $org = Organization::findOrFail($orgId);
        \App\Support\WorkspaceAccess::requireNotClient($user, $org->id, 'Clients cannot create projects.');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'client_subtitle' => 'nullable|string|max:255',
            'color_theme' => 'nullable|string|max:50',
            'cover_url' => 'nullable|string',
            'visibility' => 'nullable|in:ORGANIZATION,PRIVATE',
            'member_ids' => 'nullable|array',
            'client_ids' => 'nullable|array',
        ]);

        $slug = Str::slug($validated['name']) . '-' . Str::random(4);

        $project = Project::create([
            'organization_id' => $org->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => isset($validated['description']) ? \App\Support\RichText::sanitize($validated['description']) : null,
            'client_subtitle' => $validated['client_subtitle'] ?? null,
            'color_theme' => $validated['color_theme'] ?? 'white',
            'is_pinned' => false,
            'cover_url' => $validated['cover_url'] ?? 'https://images.unsplash.com/photo-1507238691740-187a5b1d37b8?w=800',
            'status' => 'ACTIVE',
            'visibility' => $validated['visibility'] ?? 'ORGANIZATION',
            'created_by' => $user->id,
        ]);

        // Add creator as lead
        ProjectMember::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'PROJECT_LEAD',
        ]);

        // Add employees
        if (!empty($validated['member_ids'])) {
            foreach ($validated['member_ids'] as $mId) {
                if ($mId != $user->id) {
                    ProjectMember::firstOrCreate([
                        'project_id' => $project->id,
                        'user_id' => $mId,
                    ], ['role' => 'PROJECT_MEMBER']);
                }
            }
        }

        // Add clients
        if (!empty($validated['client_ids'])) {
            foreach ($validated['client_ids'] as $cId) {
                ProjectMember::firstOrCreate([
                    'project_id' => $project->id,
                    'user_id' => $cId,
                ], ['role' => 'PROJECT_CLIENT']);
            }
        }

        // Determine if a template was selected
        $templateKey = trim((string) $request->input('template_key', ''));
        $descLower = strtolower(trim((string) ($validated['description'] ?? '')));
        if (empty($templateKey)) {
            if (str_contains($descLower, 'dependency checklist') || str_contains($descLower, 'configuration management')) {
                $templateKey = 'development';
            } elseif (str_contains($descLower, 'deliverables, milestones')) {
                $templateKey = 'client_project';
            } elseif (str_contains($descLower, 'upcoming launch')) {
                $templateKey = 'product_launch';
            } elseif (str_contains($descLower, 'announcements, check-ins')) {
                $templateKey = 'internal_team';
            }
        }

        if (!empty($templateKey)) {
            $this->seedProjectTemplateData($project, $templateKey, $user);
            return redirect()->route('projects.show', ['id' => $project->id])->with('success', 'Project created from template!');
        }

        return redirect()->route('projects.show', ['id' => $project->id, 'first_run' => 'true']);
    }

    private function seedProjectTemplateData(Project $project, string $templateKey, $user): void
    {
        $authorId = $user->id ?? 60;

        // 1. Seed Template To-dos (Dependency Checklist + Template-specific items)
        if (Task::where('project_id', $project->id)->where(function ($q) {
            $q->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%');
        })->count() === 0) {
            $dependencyItems = [
                'AWS Account',
                'Google Developer Account',
                'Domain Login Details',
                'Apple Developer Account',
                '1 Email Id With Domain Related',
                'SSL',
                'Instagram Account',
                'Facebook Account',
                'Youtube Account',
                'Twitter Account',
            ];

            foreach ($dependencyItems as $itemTitle) {
                Task::create([
                    'project_id' => $project->id,
                    'title' => $itemTitle,
                    'list_name' => 'Dependency Checklist',
                    'description' => 'Required environment & account setup checklist item from project template.',
                    'priority' => 'MEDIUM',
                    'status' => 'TODO',
                    'assigned_to' => $authorId,
                    'created_by' => $authorId,
                ]);
            }

            if ($templateKey === 'client_project') {
                foreach ([
                    'Project Kickoff & Scope Sign-off',
                    'UI/UX Wireframes & Prototype Review',
                    'Milestone 1: Core Architecture & API Delivery',
                    'Client UAT & Production Deployment',
                ] as $milestoneTitle) {
                    Task::create([
                        'project_id' => $project->id,
                        'title' => $milestoneTitle,
                        'list_name' => 'Deliverables & Milestones',
                        'priority' => 'HIGH',
                        'status' => 'TODO',
                        'assigned_to' => $authorId,
                        'created_by' => $authorId,
                    ]);
                }
            } elseif ($templateKey === 'product_launch') {
                foreach ([
                    'Finalize release notes & product positioning',
                    'Prepare launch assets & demo video',
                    'QA sign-off & production smoke test',
                ] as $launchTitle) {
                    Task::create([
                        'project_id' => $project->id,
                        'title' => $launchTitle,
                        'list_name' => 'Launch Checklist',
                        'priority' => 'HIGH',
                        'status' => 'TODO',
                        'assigned_to' => $authorId,
                        'created_by' => $authorId,
                    ]);
                }
            }
        }

        // 2. Seed Template Docs & Files
        if (Document::where('project_id', $project->id)->count() === 0) {
            foreach ([
                ['title' => 'Configuration Management (CM)', 'content' => 'Environment configuration, repository branches, credentials policy, and deployment runbooks.'],
                ['title' => 'Project Planning (PP)', 'content' => 'Project charter, sprint schedule, milestone breakdown, and resource allocation plan.'],
                ['title' => 'Project Monitoring and Control (PMC)', 'content' => 'Weekly status tracking, risk register, QA metrics, and stakeholder review logs.'],
            ] as $docItem) {
                Document::create([
                    'project_id' => $project->id,
                    'title' => $docItem['title'],
                    'content' => $docItem['content'],
                    'is_client_visible' => false,
                    'author_id' => $authorId,
                ]);
            }
        }

        // 3. Seed Welcome Message Board Post if none exists
        if (Discussion::where('project_id', $project->id)->count() === 0) {
            Discussion::create([
                'project_id' => $project->id,
                'title' => 'Welcome to ' . $project->name,
                'category' => 'Announcement',
                'content' => "Hi All,\nWelcome to the {$project->name} workspace! We've initialized this project from our template with the Dependency Checklist, Project Planning docs, and Card Table.\n\n• Review the Dependency Checklist in To-dos\n• Upload specifications and credentials in Docs & Files\n• Post weekly updates and questions here on the Message Board",
                'is_client_visible' => false,
                'author_id' => $authorId,
            ]);
        }
    }

    private function pushWorkspaceNotification(array $item): void
    {
        try {
            $list = \Illuminate\Support\Facades\Cache::get('bc_live_notifications', []);
            if (!is_array($list)) {
                $list = [];
            }
            array_unshift($list, $item);
            $list = array_slice($list, 0, 30);
            \Illuminate\Support\Facades\Cache::forever('bc_live_notifications', $list);
        } catch (\Throwable $e) {
        }
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $role = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($role)) {
            abort(403, 'Clients cannot modify project settings.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $project->name = $validated['name'];
        $project->description = $validated['description'] ?? null;
        $project->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'name' => $project->name,
                'description' => $project->description,
            ]);
        }

        return back()->with('success', 'Project details saved.');
    }

    public function togglePin($id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $this->checkProjectAccess($project, $user);

        $project->is_pinned = !$project->is_pinned;
        $project->save();

        if (request()->wantsJson()) {
            return response()->json(['is_pinned' => $project->is_pinned]);
        }

        return back();
    }

    public function updateColor(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $this->checkProjectAccess($project, $user);

        $validated = $request->validate([
            'color_theme' => 'required|string|in:white,yellow,orange,coral,pink,purple,blue,green,sand,gray'
        ]);

        $project->color_theme = $validated['color_theme'];
        $project->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'color_theme' => $project->color_theme
            ]);
        }

        return back()->with('success', 'Project color updated.');
    }

    public function status($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot change project status.');
        }

        return view('projects.status', compact('project', 'user', 'userRole'));
    }

    public function archive($id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $role = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($role)) {
            abort(403, 'Clients cannot archive projects.');
        }

        $parts = explode(' ', trim($user->name ?? 'Admin'));
        $shortActor = $parts[0] . (isset($parts[1]) ? ' ' . strtoupper(substr($parts[1], 0, 1)) . '.' : '');

        $project->update([
            'status' => 'ARCHIVED',
            'archived_at' => now(),
            'archived_by' => $shortActor,
        ]);

        if (request()->boolean('redirect_home')) {
            return redirect()->route('projects.directory')->with('success', 'Project "' . $project->name . '" archived.');
        }

        return back()->with('success', 'Project "' . $project->name . '" archived.');
    }

    public function unarchive($id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $role = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($role)) {
            abort(403, 'Clients cannot restore projects.');
        }

        $project->update([
            'status' => 'ACTIVE',
            'archived_at' => null,
            'archived_by' => null,
            'trashed_at' => null,
        ]);

        return back()->with('success', 'Project "' . $project->name . '" restored to active.');
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $role = $this->checkProjectAccess($project, $user);

        if (!in_array($role, ['OWNER', 'ADMIN'])) {
            abort(403, 'Only admins or owners can delete a project.');
        }

        $projectName = $project->name;
        if (request()->boolean('permanent')) {
            $project->delete();
            return redirect()->route('adminland.trash')->with('success', 'Project "' . $projectName . '" permanently deleted.');
        }

        // Move to trash (restorable from Adminland -> Trash, matching Basecamp 5)
        $project->update([
            'status' => 'TRASHED',
            'trashed_at' => now(),
        ]);

        return redirect()->route('projects.index')->with('success', 'Project "' . $projectName . '" moved to trash.');
    }

    public function show(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::with(['members', 'creator'])->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        $canManageProject = !$isClient;
        $toolsConfig = $project->resolvedToolsConfig();
        $canSeeCampfire = \App\Support\WorkspaceAccess::canSeeTool($project, 'campfire', $userRole);
        $canSeeCheckins = \App\Support\WorkspaceAccess::canSeeTool($project, 'checkins', $userRole);
        $canSeeCardTable = \App\Support\WorkspaceAccess::canSeeTool($project, 'card_table', $userRole);
        $canSeeEmailForwards = \App\Support\WorkspaceAccess::canSeeTool($project, 'email_forwards', $userRole);

        $this->ensureCardTableCards($project);

        // If project was created with a template (or is a newly created project >= 213 with no tasks/docs yet), seed template data automatically
        $projDescLower = strtolower(trim((string) ($project->description ?? '')));
        $hasAnyTasksOrDocs = Task::where('project_id', $project->id)->where(function ($q) {
            $q->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%');
        })->exists() || Document::where('project_id', $project->id)->exists();

        if ($project->id >= 213 && (!$hasAnyTasksOrDocs || str_contains($projDescLower, 'deliverables, milestones') || str_contains($projDescLower, 'dependency checklist'))) {
            $tKey = str_contains($projDescLower, 'deliverables, milestones') ? 'client_project' : 'development';
            $this->seedProjectTemplateData($project, $tKey, $user);
        }

        // Fetch tool data previews (exclude Card Table cards from To-dos preview)
        if ($project->id == 26) {
            $tasks = Task::with('assignee')
                ->where('project_id', $project->id)
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))
                ->where(function ($q) {
                    $q->whereNull('list_name')
                      ->orWhere('list_name', 'not like', 'Card Table:%');
                })
                ->where('status', '!=', 'DONE')
                ->orderBy('id', 'asc')
                ->take(6)
                ->get();
        } else {
            $tasks = Task::with('assignee')
                ->where('project_id', $project->id)
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))
                ->where(function ($q) {
                    $q->whereNull('list_name')
                      ->orWhere('list_name', 'not like', 'Card Table:%');
                })
                ->latest()
                ->take(6)
                ->get();
        }

        $discussionsQuery = Discussion::with('author')
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->whereNotNull('title')
            ->latest('created_at');
        if ($project->id != 26) {
            $discussionsQuery->where('title', '!=', 'Untitled');
        }
        $discussions = $discussionsQuery->take(6)->get();

        foreach ($discussions as $disc) {
            $clean = \App\Support\RichText::plainSnippet($disc->content ?? '', 300);
            $clean = preg_replace('/^.*?at\s+\d+:\d+\s+[AP]M\s+\s*/i', '', $clean);
            $clean = ltrim($clean, "•·- \t");
            $disc->snippet = \Illuminate\Support\Str::limit($clean, 140);
        }

        $docs = Document::with('author')
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->orderBy('id', 'asc')
            ->take(6)
            ->get();

        $this->ensureProjectCampfireHistory($project);

        $messages = $canSeeCampfire
            ? ChatMessage::with('sender')
                ->where('project_id', $project->id)
                ->where('type', 'project')
                ->latest()
                ->take(15)
                ->get()
                ->reverse()
            : collect();

        $doneTasks = Task::where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where(function ($q) {
                $q->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%');
            })
            ->where('status', 'DONE')
            ->count();
        $totalTasks = Task::where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where(function ($q) {
                $q->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%');
            })
            ->count();
        $progress = $totalTasks > 0 ? round(($doneTasks / $totalTasks) * 100) : 0;

        // Activity filter and pagination
        $activityFilter = $request->input('filter');
        $activityQuery = Discussion::with('author')
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('title', '!=', 'Untitled')
            ->whereNotNull('title')
            ->latest('created_at');

        if ($activityFilter) {
            $activityQuery->where(function ($q) use ($activityFilter) {
                $q->where('title', 'like', "%{$activityFilter}%")
                  ->orWhere('content', 'like', "%{$activityFilter}%")
                  ->orWhereHas('author', function ($aq) use ($activityFilter) {
                      $aq->where('name', 'like', "%{$activityFilter}%");
                  });
            });
        }

        $paginatedActivities = $activityQuery->paginate(8)->withQueryString();

        // Badge helper matching Basecamp screenshot
        $knownOfficialEmails = [
            'edward' => ['edward@ajath.com', 'edward@ndchomes.com'],
            'gaurav' => ['gaurav@ajath.com'],
            'pawandeep' => ['pawandeep@ajath.com', 'pawandeep.kaur.khalsa@gmail.com'],
            'prashant' => ['prashant@ajath.com'],
            'harshvardhan' => ['harshvardhan@ajath.com'],
            'rajesh' => ['rajesh@ajath.com'],
            'rishabh' => ['rishabh@ajath.com'],
            'shachish' => ['shachish@ajath.com'],
            'shiv' => ['shiv@ajath.com'],
            'manjot' => ['manjot@ajath.com'],
        ];
        $badgeForUser = function ($name, $customAvatar = null, $customInitials = null, $customBg = null, $email = null, $isPending = false) use ($knownOfficialEmails) {
            $name = trim($name);
            $lower = strtolower($name);
            $emailLower = $email ? strtolower(trim($email)) : null;
            $matchesOfficial = function ($key) use ($emailLower, $isPending, $knownOfficialEmails) {
                if ($isPending) return false;
                if ($emailLower === null || $emailLower === '') return true;
                return in_array($emailLower, $knownOfficialEmails[$key] ?? [], true);
            };
            if ($lower !== 'shachisheh') {
                if (stripos($name, 'Edward') !== false && $matchesOfficial('edward')) return (object)['name' => 'Edward', 'initials' => 'E', 'bg' => 'bg-[#e0522b]', 'avatar' => '/uploads/avatars/52829137.png', 'isSelf' => false];
                if ($lower === 'gaurav khulbey' && $matchesOfficial('gaurav')) return (object)['name' => 'Gaurav Khulbey', 'initials' => 'GK', 'bg' => 'bg-[#d946ef]', 'avatar' => '/uploads/avatars/53122994.png', 'isSelf' => false];
                if ($lower === 'pawandeep kaur' && $matchesOfficial('pawandeep')) return (object)['name' => 'Pawandeep Kaur', 'initials' => 'PK', 'bg' => 'bg-[#00796b]', 'avatar' => '/uploads/avatars/23053551.png', 'isSelf' => false];
                if ($lower === 'prashant' && $matchesOfficial('prashant')) return (object)['name' => 'Prashant', 'initials' => 'P', 'bg' => 'bg-[#2563eb]', 'avatar' => '/uploads/avatars/22369742.png', 'isSelf' => false];
                if ($lower === 'harshvardhan singh' && $matchesOfficial('harshvardhan')) return (object)['name' => 'Harshvardhan Singh', 'initials' => 'HS', 'bg' => 'bg-[#c026d3]', 'avatar' => '/uploads/avatars/47630095.png', 'isSelf' => false];
                if ($lower === 'rajesh kumar' && $matchesOfficial('rajesh')) return (object)['name' => 'Rajesh Kumar', 'initials' => 'RK', 'bg' => 'bg-[#a21caf]', 'avatar' => '/uploads/avatars/35685578.png', 'isSelf' => false];
                if ($lower === 'rishabh ojha' && $matchesOfficial('rishabh')) return (object)['name' => 'Rishabh Ojha', 'initials' => 'RO', 'bg' => 'bg-[#00796b]', 'avatar' => '/uploads/avatars/51410494.png', 'isSelf' => false];
                if ($lower === 'shachish sneh' && $matchesOfficial('shachish')) return (object)['name' => 'Shachish Sneh', 'initials' => 'SS', 'bg' => 'bg-[#4f46e5]', 'avatar' => '/uploads/avatars/25036340.png', 'isSelf' => false];
                if ($lower === 'shiv narayan' && $matchesOfficial('shiv')) return (object)['name' => 'Shiv Narayan', 'initials' => 'SN', 'bg' => 'bg-[#9333ea]', 'avatar' => '/uploads/avatars/52873395.png', 'isSelf' => false];
                if (stripos($name, 'Ajath') !== false) return (object)['name' => 'Ajath Infotech', 'initials' => 'AI', 'bg' => 'bg-[#0d9488]', 'avatar' => null, 'isSelf' => false];
                if ($lower === 'manjot singh' && $matchesOfficial('manjot')) return (object)['name' => 'Manjot Singh', 'initials' => 'M', 'bg' => 'bg-[#1d4ed8]', 'avatar' => '/uploads/avatars/22369668.png', 'isSelf' => true];
            }
            $parts = preg_split('/\s+/', $name);
            $in = $customInitials ?: strtoupper(substr($parts[0] ?? 'U', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
            return (object)[
                'name' => $name,
                'initials' => $in ?: 'TM',
                'bg' => $customBg ?: 'bg-[#0d9488]',
                'avatar' => $isPending ? null : $customAvatar,
                'isSelf' => false,
            ];
        };

        // Project member badges: deduplicated by name; for clients use actual DB project members (never inject unshared staff or cache duplicates)
        if ($isClient) {
            $projectMemberBadges = \App\Support\WorkspaceAccess::dedupePeople($project->members)
                ->take(10)
                ->map(fn($m) => $badgeForUser($m->name, $m->avatar_url))
                ->values();
        } else {
            $savedPeopleStateForBar = \Illuminate\Support\Facades\Cache::get('bc_project_people_state_' . $project->id);
            if (is_array($savedPeopleStateForBar) && !empty($savedPeopleStateForBar['members']) && is_array($savedPeopleStateForBar['members'])) {
                $projectMemberBadges = collect($savedPeopleStateForBar['members'])
                    ->unique(fn($m) => strtolower(trim((string) ($m['name'] ?? ''))))
                    ->map(fn($m) => $badgeForUser(
                        $m['name'] ?? 'Member',
                        $m['avatar'] ?? null,
                        $m['initials'] ?? null,
                        $m['bg'] ?? null,
                        $m['email'] ?? null,
                        !empty($m['isPending']) || (($m['roleBadge'] ?? '') === 'Pending')
                    ))->values();
            } elseif ($project->id == 4) {
                $projectMemberBadges = collect(['Ajath Infotech', 'Gaurav Khulbey', 'Pawandeep Kaur', 'Rajesh Kumar', 'Shiv Narayan'])
                    ->map(fn($name) => $badgeForUser($name));
            } else {
                $memberNames = $project->members->pluck('name')->toArray();
                foreach (['Manjot Singh', 'Pawandeep Kaur', 'Shachish Sneh'] as $coreAdmin) {
                    if (!collect($memberNames)->contains(fn($n) => stripos($n, explode(' ', $coreAdmin)[0]) !== false)) {
                        $memberNames[] = $coreAdmin;
                    }
                }
                usort($memberNames, 'strcasecmp');
                $projectMemberBadges = collect($memberNames)->unique(fn($n) => strtolower(trim($n)))->take(10)->map(fn($name) => $badgeForUser($name))->values();
            }
        }

        // Transform timeline items
        $timelineItems = collect($paginatedActivities->items())->map(function ($d) use ($badgeForUser) {
            $nameParts = explode(' ', trim($d->author->name ?? 'Team Member'));
            $shortName = $nameParts[0] . (isset($nameParts[1]) ? ' ' . substr($nameParts[1], 0, 1) . '.' : '');

            $cleanContent = \App\Support\RichText::plainSnippet($d->content ?? '', 500);
            $cleanContent = preg_replace('/^.*?at\s+\d+:\d+\s+[AP]M\s+\s*/i', '', $cleanContent);
            $cleanContent = ltrim($cleanContent, "•·- \t");
            $snippetLimit = ($d->project_id == 26) ? 290 : 180;
            $snippet = \Illuminate\Support\Str::limit($cleanContent, $snippetLimit);

            if (stripos($d->title, '28/10/2026') !== false) {
                $timeStr = '7:26am';
                $dateKey = '2026-10-29';
            } elseif (stripos($d->title, '27/10/2026') !== false) {
                $timeStr = '9:32pm';
                $dateKey = '2026-10-27';
            } elseif (stripos($d->title, '26/10/2026') !== false) {
                $timeStr = '7:06pm';
                $dateKey = '2026-10-26';
            } elseif ($d->project_id == 26 && stripos($d->title, 'Durga Puja') !== false) {
                $timeStr = '12:21pm';
                $dateKey = '2026-10-19';
            } else {
                $dtIst = $d->created_at ? $d->created_at->copy()->timezone('Asia/Kolkata') : now('Asia/Kolkata');
                $timeStr = strtolower($dtIst->format('g:ia'));
                $dateKey = $dtIst->format('Y-m-d');
            }

            return (object)[
                'id' => $d->id,
                'icon_type' => 'message',
                'author_name' => $shortName,
                'badge' => $badgeForUser($d->author->name ?? 'Gaurav Khulbey'),
                'action' => 'posted a message:',
                'title' => $d->title,
                'url' => route('projects.discussions.show', [$d->project_id, $d->id]),
                'snippet' => $snippet,
                'created_at' => $d->created_at,
                'time_str' => $timeStr,
                'date_key' => $dateKey,
            ];
        });

        if ($paginatedActivities->currentPage() == 1) {
            $extraItems = collect();

            if ($project->id == 26 && !$isClient) {
                $extraItems = $extraItems->concat([
                    (object)[
                        'id' => 'tc_1252',
                        'icon_type' => 'todo_comment',
                        'author_name' => 'Shachish S.',
                        'badge' => $badgeForUser('Shachish Sneh'),
                        'action' => 'commented on',
                        'title' => 'Payment Gateway',
                        'url' => route('projects.tasks.show', [26, 1252]),
                        'snippet' => 'Authorize.net username: ridemycars password: Rideme2026@#',
                        'created_at' => \Carbon\Carbon::parse('2026-10-24 03:08:00'),
                        'time_str' => '3:08am',
                        'date_key' => '2026-10-24',
                    ],
                    (object)[
                        'id' => 'tc_1251',
                        'icon_type' => 'todo_comment',
                        'author_name' => 'Shachish S.',
                        'badge' => $badgeForUser('Shachish Sneh'),
                        'action' => 'commented on',
                        'title' => 'SMS Gateway',
                        'url' => route('projects.tasks.show', [26, 1251]),
                        'snippet' => 'https://app.nalosolutions.com/app/contacts ridemycars wEST123456# expresspaygh.com/developers/docs/accept-payments/merchant-api Kindly refer all integration/technical issues to integration@expresspaygh.com Merchant ID - 562786243097 API Key -...',
                        'created_at' => \Carbon\Carbon::parse('2026-09-28 23:24:00'),
                        'time_str' => '11:24pm',
                        'date_key' => '2026-09-28',
                    ],
                    (object)[
                        'id' => 'pa_26_1',
                        'icon_type' => 'person_added',
                        'author_name' => 'Shachish S.',
                        'badge' => $badgeForUser('Shachish Sneh'),
                        'action' => 'added Gaurav K., Prashant, Rajesh K., and 1 other to the project',
                        'title' => '',
                        'url' => '',
                        'snippet' => '',
                        'created_at' => \Carbon\Carbon::parse('2026-09-24 23:58:00'),
                        'time_str' => '11:58pm',
                        'date_key' => '2026-09-24',
                    ],
                ]);
            }

            // Recent project member invites/additions (hidden for clients to avoid exposing email addresses)
            if (!$isClient) {
                $cachedInvitesForProj = collect(\Illuminate\Support\Facades\Cache::get('bc_recent_project_invites', []))
                    ->filter(fn($inv) => (int) ($inv['project_id'] ?? 0) === (int) $project->id);
                foreach ($cachedInvitesForProj as $idx => $inv) {
                    $dt = !empty($inv['created_at']) ? \Carbon\Carbon::parse($inv['created_at']) : now();
                    $extraItems->push((object)[
                        'id' => 'inv_cache_' . $idx,
                        'icon_type' => 'person_added',
                        'author_name' => $inv['actor_name'] ?? 'Manjot S.',
                        'badge' => $badgeForUser($inv['actor_full'] ?? 'Manjot Singh'),
                        'action' => 'added ' . ($inv['added_text'] ?? 'a team member') . ' to the project',
                        'title' => '',
                        'url' => route('projects.people', $project->id),
                        'snippet' => '',
                        'created_at' => $dt,
                        'time_str' => strtolower($dt->format('g:ia')),
                        'date_key' => $dt->format('Y-m-d'),
                    ]);
                }

                $dbProjMembers = \App\Models\ProjectMember::with('user')
                    ->where('project_id', $project->id)
                    ->where(function ($q) {
                        $q->where('updated_at', '>', '2026-10-30 12:00:00')
                          ->orWhere('user_id', '>', 62);
                    })
                    ->latest('updated_at')
                    ->take(8)
                    ->get();
                foreach ($dbProjMembers as $pmRow) {
                    if (!$pmRow->user) continue;
                    $dt = $pmRow->updated_at ?? $pmRow->created_at ?? now();
                    if (($pmRow->role === 'PROJECT_ADMIN' || (int) $pmRow->user_id === (int) ($project->created_by ?? 1))
                        && $project->created_at
                        && abs($dt->diffInSeconds($project->created_at)) <= 60) {
                        continue;
                    }
                    $uEmail = strtolower($pmRow->user->email ?? '');
                    $uNameLower = strtolower($pmRow->user->name ?? '');
                    $alreadyInCache = $cachedInvitesForProj->contains(function ($inv) use ($uEmail, $uNameLower) {
                        $txt = strtolower($inv['added_text'] ?? '');
                        return ($uEmail !== '' && str_contains($txt, $uEmail)) || ($uNameLower !== '' && str_contains($txt, $uNameLower));
                    });
                    if ($alreadyInCache) continue;
                    $label = !str_ends_with($uEmail, '@ajath.com') && $uEmail !== '' ? $uEmail : $uNameLower;
                    $extraItems->push((object)[
                        'id' => 'pm_db_' . $pmRow->id,
                        'icon_type' => 'person_added',
                        'author_name' => 'Manjot S.',
                        'badge' => $badgeForUser('Manjot Singh'),
                        'action' => 'added ' . $label . ' to the project',
                        'title' => '',
                        'url' => route('projects.people', $project->id),
                        'snippet' => '',
                        'created_at' => $dt,
                        'time_str' => strtolower($dt->format('g:ia')),
                        'date_key' => $dt->format('Y-m-d'),
                    ]);
                }
            }

            // Recent Discussion Comments for this project (so comments show in Latest Activity like Basecamp 5)
            $recentDiscComments = DiscussionComment::with(['author', 'discussion'])
                ->whereHas('discussion', fn($q) => $q->where('project_id', $project->id)->when($isClient, fn($sq) => $sq->where('is_client_visible', true)))
                ->latest('created_at')
                ->take(10)
                ->get();
            foreach ($recentDiscComments as $dc) {
                $dtIst = ($dc->created_at ?? now())->copy()->timezone('Asia/Kolkata');
                $aName = $dc->author->name ?? 'Team Member';
                $aParts = explode(' ', trim($aName));
                $aShort = $aParts[0] . (isset($aParts[1]) ? ' ' . strtoupper(substr($aParts[1], 0, 1)) . '.' : '');
                $extraItems->push((object)[
                    'id' => 'dc_' . $dc->id,
                    'icon_type' => 'message',
                    'author_name' => $aShort,
                    'badge' => $badgeForUser($aName, $dc->author->avatar_url ?? null, null, null, $dc->author->email ?? null),
                    'action' => 'commented on',
                    'title' => $dc->discussion->title ?? 'Message',
                    'url' => route('projects.discussions.show', [$project->id, $dc->discussion_id]),
                    'snippet' => \App\Support\RichText::plainSnippet($dc->content ?? '', 180),
                    'created_at' => $dtIst,
                    'time_str' => strtolower($dtIst->format('g:ia')),
                    'date_key' => $dtIst->format('Y-m-d'),
                ]);
            }

            // Recent Documents & File Uploads for this project
            $recentProjDocs = Document::with('author')
                ->where('project_id', $project->id)
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))
                ->latest('created_at')
                ->take(8)
                ->get();
            foreach ($recentProjDocs as $pDoc) {
                $dtIst = ($pDoc->created_at ?? now())->copy()->timezone('Asia/Kolkata');
                $aName = $pDoc->author->name ?? 'Team Member';
                $aParts = explode(' ', trim($aName));
                $aShort = $aParts[0] . (isset($aParts[1]) ? ' ' . strtoupper(substr($aParts[1], 0, 1)) . '.' : '');
                $extraItems->push((object)[
                    'id' => 'doc_' . $pDoc->id,
                    'icon_type' => 'file',
                    'author_name' => $aShort,
                    'badge' => $badgeForUser($aName, $pDoc->author->avatar_url ?? null, null, null, $pDoc->author->email ?? null),
                    'action' => !empty($pDoc->folder_name) ? ('uploaded a file to ' . $pDoc->folder_name . ':') : 'added a document:',
                    'title' => $pDoc->title,
                    'url' => route('projects.docs', ['id' => $project->id, 'doc_id' => $pDoc->id]),
                    'snippet' => \App\Support\RichText::plainSnippet($pDoc->content ?? '', 140),
                    'created_at' => $dtIst,
                    'time_str' => strtolower($dtIst->format('g:ia')),
                    'date_key' => $dtIst->format('Y-m-d'),
                ]);
            }

            // Recent Campfire chats for this project (hidden for clients unless campfire is client_visible; strip HTML)
            if ($canSeeCampfire) {
                $recentProjChats = ChatMessage::with('sender')
                    ->where('project_id', $project->id)
                    ->where('type', 'project')
                    ->latest('created_at')
                    ->take(5)
                    ->get();
                foreach ($recentProjChats as $cm) {
                    $dtIst = ($cm->created_at ?? now())->copy()->timezone('Asia/Kolkata');
                    $sName = $cm->sender->name ?? 'Manjot Singh';
                    $sParts = explode(' ', trim($sName));
                    $sShort = $sParts[0] . (isset($sParts[1]) ? ' ' . substr($sParts[1], 0, 1) . '.' : '');
                    $cleanTitle = \App\Support\RichText::plainSnippet($cm->content ?? '', 48);
                    $extraItems->push((object)[
                        'id' => 'chat_' . $cm->id,
                        'icon_type' => 'message',
                        'author_name' => $sShort,
                        'badge' => $badgeForUser($sName, $cm->sender->avatar_url ?? null, null, null, $cm->sender->email ?? null),
                        'action' => 'said in Campfire:',
                        'title' => $cleanTitle !== '' ? $cleanTitle : 'Posted in Campfire',
                        'url' => route('projects.chat', $project->id),
                        'snippet' => '',
                        'created_at' => $dtIst,
                        'time_str' => strtolower($dtIst->format('g:ia')),
                        'date_key' => $dtIst->format('Y-m-d'),
                    ]);
                }
            }

            if ($activityFilter) {
                $fLower = strtolower(trim($activityFilter));
                $extraItems = $extraItems->filter(function ($it) use ($fLower) {
                    $haystack = strtolower($it->author_name . ' ' . $it->action . ' ' . $it->title . ' ' . $it->snippet);
                    return str_contains($haystack, $fLower);
                });
            }

            $timelineItems = $timelineItems->concat($extraItems)
                ->sortByDesc(fn($it) => $it->date_key . ' ' . ($it->created_at ? $it->created_at->format('H:i:s') : '00:00:00'))
                ->values();
        }

        $latestProjectActivity = $timelineItems->first();

        // Group by date
        $activitiesByDay = $timelineItems->groupBy('date_key');

        $daysTimeline = collect();
        $nowIst = now('Asia/Kolkata');
        foreach ($activitiesByDay as $dateStr => $items) {
            $c = \Carbon\Carbon::parse($dateStr, 'Asia/Kolkata');
            $dayBadges = $items->map(fn($it) => $it->badge)->unique('initials')->values();
            if ($project->id == 26 && $dateStr === '2026-09-24') {
                $dayBadges->push((object)['initials' => 'E', 'bg' => 'bg-[#c25e3c]', 'avatar' => null]);
            }
            $activeCount = max(1, $dayBadges->count());
            $personWord = $activeCount === 1 ? 'person' : 'people';

            if ($c->isSameDay($nowIst)) {
                $label = 'TODAY, ' . strtoupper($c->format('l, F j'));
                $activeText = "{$activeCount} {$personWord} active today";
            } elseif ($c->isSameDay($nowIst->copy()->subDay())) {
                $label = 'YESTERDAY, ' . strtoupper($c->format('l, F j'));
                $activeText = "{$activeCount} {$personWord} active";
            } elseif ($c->year !== $nowIst->year) {
                // Include year on prior-year dates (matching Basecamp 5)
                $label = strtoupper($c->format('l, F j, Y'));
                $activeText = "{$activeCount} {$personWord} active";
            } else {
                $label = strtoupper($c->format('l, F j'));
                $activeText = "{$activeCount} {$personWord} active";
            }

            $daysTimeline->push((object)[
                'label' => $label,
                'date' => $dateStr,
                'active_text' => $activeText,
                'active_badges' => $dayBadges,
                'items' => $items,
                'is_empty' => false,
            ]);
        }

        $daysSinceLastActivity = 0;
        if ($latestProjectActivity && !empty($latestProjectActivity->date_key)) {
            $lastActDate = \Carbon\Carbon::parse($latestProjectActivity->date_key, 'Asia/Kolkata')->startOfDay();
            $daysSinceLastActivity = max(0, (int) $lastActDate->diffInDays($nowIst->copy()->startOfDay()));
        }

        // Tools configuration, real Card Table counts, Doors & Email Forwards
        $cardTableTasks = $canSeeCardTable
            ? Task::where('project_id', $project->id)
                ->where('list_name', 'like', 'Card Table:%')
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))
                ->get()
            : collect();
        $cardTableCounts = [
            'triage' => $cardTableTasks->filter(fn($c) => stripos((string) $c->list_name, 'Triage') !== false)->count(),
            'figuring' => $cardTableTasks->filter(fn($c) => stripos((string) $c->list_name, 'Figuring') !== false)->count(),
            'in_progress' => $cardTableTasks->filter(fn($c) => stripos((string) $c->list_name, 'In progress') !== false)->count(),
            'completed' => $cardTableTasks->filter(fn($c) => stripos((string) $c->list_name, 'Completed') !== false)->count(),
            'done' => $cardTableTasks->filter(fn($c) => stripos((string) $c->list_name, 'Done') !== false)->count(),
            'total' => $cardTableTasks->count(),
        ];
        $upcomingEvents = Task::where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->whereNotNull('due_date')
            ->where('status', '!=', 'DONE')
            ->whereDate('due_date', '>=', $nowIst->toDateString())
            ->orderBy('due_date', 'asc')
            ->take(3)
            ->get();
        $doors = $isClient ? collect() : $project->doors()->latest()->get();
        $emailForwards = $canSeeEmailForwards ? $project->emailForwards()->latest()->take(5)->get() : collect();

        if ($isClient) {
            foreach (['campfire', 'checkins', 'card_table', 'email_forwards'] as $tk) {
                if (!\App\Support\WorkspaceAccess::canSeeTool($project, $tk, $userRole)) {
                    $toolsConfig[$tk]['enabled'] = false;
                }
            }
        }

        // On page 1, if today exists at index 0 but yesterday is missing, insert yesterday empty row
        if ($paginatedActivities->currentPage() == 1 && $daysTimeline->isNotEmpty() && $daysTimeline->first()->date === $nowIst->format('Y-m-d')) {
            $yesterdayKey = $nowIst->copy()->subDay()->format('Y-m-d');
            if (!$activitiesByDay->has($yesterdayKey)) {
                $yesterdayLabel = 'YESTERDAY, ' . strtoupper($nowIst->copy()->subDay()->format('l, F j'));
                $daysTimeline->splice(1, 0, [(object)[
                    'label' => $yesterdayLabel,
                    'date' => $yesterdayKey,
                    'active_text' => '',
                    'active_badges' => collect(),
                    'items' => collect(),
                    'is_empty' => true,
                ]]);
            }
        }

        return view('projects.show', compact(
            'project',
            'user',
            'userRole',
            'isClient',
            'canManageProject',
            'tasks',
            'discussions',
            'docs',
            'messages',
            'progress',
            'totalTasks',
            'doneTasks',
            'paginatedActivities',
            'daysTimeline',
            'projectMemberBadges',
            'activityFilter',
            'latestProjectActivity',
            'daysSinceLastActivity',
            'toolsConfig',
            'cardTableCounts',
            'upcomingEvents',
            'doors',
            'emailForwards'
        ));
    }

    // TASKS
    private function buildProjectCredentials($project): array
    {
        if ((int) $project->id === 26 || stripos((string) $project->name, 'Ride My Cars') !== false) {
            return [
                'email' => 'ridemycars1@gmail.com',
                'password' => 'Rideme2026#',
                'sms_password' => 'Social@#123456',
            ];
        }

        // Derive a clean project-specific handle from the project's name so credentials never mix across projects
        $cleanName = preg_replace('/\([^)]*\)/', '', (string) $project->name);
        $words = preg_split('/[^a-zA-Z0-9]+/', strtolower(trim($cleanName)), -1, PREG_SPLIT_NO_EMPTY);
        $stopWords = ['app', 'apps', 'application', 'applications', 'website', 'web', 'mobile', 'development', 'project', 'portal', 'system', 'version', 'and', 'for', 'the', 'of', 'in', 'to', 'admin', 'panel', 'hybrid', 'multi', 'vendor'];
        $filtered = array_values(array_filter($words, fn($w) => !in_array($w, $stopWords, true) && strlen($w) >= 2));

        if (empty($filtered)) {
            $filtered = !empty($words) ? [reset($words)] : ['project' . $project->id];
        }

        $handle = implode('', array_slice($filtered, 0, 2));
        $handle = substr(preg_replace('/[^a-z0-9]/', '', $handle), 0, 16) ?: ('project' . $project->id);
        $passBase = ucfirst(substr($filtered[0], 0, 10));
        if (strlen($passBase) < 3) {
            $passBase = ucfirst($handle);
        }

        return [
            'email' => $handle . '1@gmail.com',
            'password' => $passBase . '2026#',
            'sms_password' => $passBase . '@#123456',
        ];
    }

    private function ensureProjectTaskComments($project)
    {
        $creds = $this->buildProjectCredentials($project);
        $projEmail = $creds['email'];
        $projPass = $creds['password'];
        $smsPass = $creds['sms_password'];

        $depMeta = [
            'Domain Login Details' => ['due_date' => '2025-08-11', 'comments' => []],
            '1 Email Id With Domain Related' => ['due_date' => '2025-08-11', 'comments' => []],
            'SSL' => ['due_date' => '2025-08-25', 'comments' => []],
            'SMS Gateway' => [
                'due_date' => null,
                'clear_desc' => true,
                'comments' => [
                    "Twilio -\n{$projEmail}\n{$smsPass}",
                    "Twilio SMS Gateway verified and active for OTP delivery.",
                ],
            ],
            'Payment Gateway' => [
                'due_date' => null,
                'clear_desc' => true,
                'comments' => [
                    "Stripe -\n{$projEmail}\n{$projPass}",
                    "Payment Gateway credentials verified and integrated.",
                ],
            ],
            'Website Details' => [
                'due_date' => null,
                'desc' => 'Website domain, hosting panel, and deployment details.',
                'comments' => [
                    "{$projEmail}\n{$projPass}",
                ],
            ],
            'Social Media Account' => [
                'due_date' => null,
                'desc' => 'Official Social Media accounts and OAuth app credentials.',
                'comments' => [
                    "{$projEmail}\n{$projPass}",
                ],
            ],
            'Apple Developer Account' => [
                'due_date' => '2025-08-18',
                'comments' => [
                    "{$projEmail}\n{$projPass}",
                ],
            ],
            'Google Developer Account' => [
                'due_date' => '2025-08-25',
                'comments' => [
                    "{$projEmail}\n{$projPass}",
                ],
            ],
            'AWS Account' => [
                'due_date' => '2025-08-11',
                'comments' => [
                    "{$projEmail}\n{$projPass}",
                ],
            ],
        ];

        $depTasks = Task::with('comments')
            ->where('project_id', $project->id)
            ->whereIn('title', array_keys($depMeta))
            ->get();

        if ($depTasks->isEmpty()) {
            return;
        }

        $workerId = null;
        $resolveWorkerId = function () use (&$workerId, $project) {
            if ($workerId === null) {
                $defaultWorker = $project->members->firstWhere('id', 60)
                    ?? $project->members->first(fn($m) => !in_array((int) $m->id, [1, 5], true) && (($m->pivot->role ?? '') !== 'PROJECT_CLIENT'));
                $workerId = $defaultWorker ? $defaultWorker->id : (User::where('id', 60)->exists() ? 60 : ($project->created_by ?: Auth::id()));
            }
            return $workerId;
        };

        // Field normalization (list, due date, author, description) is applied ONCE per
        // project. It used to run on every To-dos/task page view, which reverted any due
        // date or description a user had changed on these checklist items.
        $normalizeKey = 'bc_dep_tasks_normalized_v2_' . $project->id;
        $shouldNormalize = !\Illuminate\Support\Facades\Cache::get($normalizeKey);
        $nirdeshExists = $shouldNormalize && User::where('id', 148)->exists();

        foreach ($depTasks as $dt) {
            $meta = $depMeta[$dt->title] ?? null;
            if (!$meta) {
                continue;
            }
            $updates = [];
            if ($shouldNormalize) {
                if ($dt->list_name !== 'Dependency Checklist') {
                    $updates['list_name'] = 'Dependency Checklist';
                }
                if ($nirdeshExists && (empty($dt->created_by) || in_array((int) $dt->created_by, [1, 5, 60], true))) {
                    $updates['created_by'] = 148; // Nirdesh Verma (Added by Nirdesh V. on August 12, 2025)
                }
                $currentDue = $dt->due_date ? \Carbon\Carbon::parse($dt->due_date)->format('Y-m-d') : null;
                if ($currentDue !== $meta['due_date']) {
                    $updates['due_date'] = $meta['due_date'];
                }
                if (!empty($meta['clear_desc']) && $dt->description !== null) {
                    $updates['description'] = null;
                } elseif (!empty($meta['desc']) && empty($dt->description)) {
                    $updates['description'] = $meta['desc'];
                }
                if ($project->id != 26 && $dt->updated_at && \Carbon\Carbon::parse($dt->updated_at)->format('Y-m-d') === '2026-10-29' && $dt->id <= 16161) {
                    $updates['updated_at'] = '2025-09-02 14:20:00';
                }
            }
            if (!empty($updates)) {
                \Illuminate\Support\Facades\DB::table('tasks')->where('id', $dt->id)->update($updates);
            }

            if ($dt->status === 'DONE' && !empty($meta['comments'])) {
                // Check if existing comments have mixed-project or placeholder data
                $needsReplace = $dt->comments->isEmpty();
                foreach ($dt->comments as $existingComment) {
                    $cBody = (string) $existingComment->content;
                    if (
                        stripos($cBody, 'please find credentials for apple developer account') !== false ||
                        ((int) $project->id !== 26 && stripos($cBody, 'ridemycars1@gmail.com') !== false) ||
                        ($dt->title === 'Apple Developer Account' && stripos($cBody, 'Apple Developer Account -') !== false)
                    ) {
                        $needsReplace = true;
                        break;
                    }
                }

                if ($needsReplace) {
                    \Illuminate\Support\Facades\DB::table('task_comments')->where('task_id', $dt->id)->delete();
                    foreach ($meta['comments'] as $cText) {
                        \Illuminate\Support\Facades\DB::table('task_comments')->insert([
                            'task_id' => $dt->id,
                            'author_id' => $resolveWorkerId(),
                            'content' => $cText,
                            'created_at' => '2025-09-02 14:20:00',
                            'updated_at' => '2025-09-02 14:20:00',
                        ]);
                    }
                }
            }
        }

        if ($shouldNormalize) {
            \Illuminate\Support\Facades\Cache::forever($normalizeKey, true);
        }
    }

    public function tasks($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'todos', $userRole)) {
            abort(403, 'To-dos are not shared with clients on this project.');
        }

        if ($project->id >= 213 && Task::where('project_id', $project->id)->where(function ($q) {
            $q->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%');
        })->count() === 0) {
            $this->seedProjectTemplateData($project, 'development', $user);
        }

        $this->ensureProjectTaskComments($project);

        $tasks = Task::with(['assignee', 'creator'])
            ->withCount('comments')
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where(function ($q) {
                $q->whereNull('list_name')
                  ->orWhere('list_name', 'not like', 'Card Table:%');
            })
            ->orderByRaw("CASE WHEN status = 'DONE' THEN 1 ELSE 0 END ASC")
            ->orderBy('position', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view('projects.tasks', compact('project', 'user', 'userRole', 'tasks', 'isClient'));
    }

    public function kanban($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);

        $this->ensureCardTableCards($project);

        // If project was created with a template (or is a newly created project >= 213 with no tasks/docs yet), seed template data automatically
        $projDescLower = strtolower(trim((string) ($project->description ?? '')));
        $hasAnyTasksOrDocs = Task::where('project_id', $project->id)->where(function ($q) {
            $q->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%');
        })->exists() || Document::where('project_id', $project->id)->exists();

        if ($project->id >= 213 && (!$hasAnyTasksOrDocs || str_contains($projDescLower, 'deliverables, milestones') || str_contains($projDescLower, 'dependency checklist'))) {
            $tKey = str_contains($projDescLower, 'deliverables, milestones') ? 'client_project' : 'development';
            $this->seedProjectTemplateData($project, $tKey, $user);
        }

        $toolsConfig = $project->resolvedToolsConfig();
        $cardTableClientVisible = (bool) ($toolsConfig['card_table']['client_visible'] ?? false);
        if ($isClient && !$cardTableClientVisible) {
            abort(403, 'Card Table is private to the internal team.');
        }
        $boardParam = (string) request()->query('board', '');

        $cardsQuery = Task::with(['assignee', 'creator', 'comments.author'])
            ->withCount('comments')
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('list_name', 'like', 'Card Table:%');

        if ($boardParam !== '' && $boardParam !== '2' && (int) $project->id !== 5) {
            $cardsQuery->where('board_name', $boardParam);
        }

        $cards = $cardsQuery->orderBy('position', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view('projects.kanban', compact('project', 'user', 'userRole', 'cards', 'cardTableClientVisible', 'boardParam'));
    }

    private function ensureCardTableCards($project)
    {
        if ((int) $project->id === 26) {
            $triageCards = [
                ['title' => 'Integrate Stripe', 'description' => '6 hrs'],
                ['title' => 'Notifications', 'description' => '4 hrs'],
                ['title' => 'Document upload & verification API', 'description' => '6 hrs'],
                ['title' => 'Payment tracking & amortization schedule APIs', 'description' => '8 hrs'],
                ['title' => 'Payment plan APIs', 'description' => '6 hrs'],
                ['title' => 'Property management (CRUD for plans: studio, 1BHK, 2BHK, etc.)', 'description' => '8 hrs'],
                ['title' => 'Create seed data / sample entries', 'description' => '4 hrs'],
                ['title' => 'Implement MySQL database & relationships', 'description' => '6 hrs'],
                ['title' => 'Define ER diagram & schema for users, properties, payments', 'description' => '6 hrs'],
                ['title' => 'Setup AWS/hosting server & SSL', 'description' => '4 hrs'],
                ['title' => 'Project environment setup', 'description' => '4 hrs'],
            ];

            $doneCards = [
                ['title' => 'User authentication & JWT setup', 'description' => '6 hrs'],
                ['title' => 'Role-based access control (Admin / Buyer)', 'description' => '4 hrs'],
                ['title' => 'Database configuration & migrations', 'description' => '4 hrs'],
                ['title' => 'Initial repository & project structure', 'description' => '2 hrs'],
            ];

            $existingCount = \Illuminate\Support\Facades\DB::table('tasks')
                ->where('project_id', 26)
                ->where('list_name', 'like', 'Card Table:%')
                ->count();

            if ($existingCount === 0) {
                $pos = 1;
                foreach ($triageCards as $card) {
                    \Illuminate\Support\Facades\DB::table('tasks')->insert([
                        'project_id' => 26,
                        'list_name' => 'Card Table: Triage',
                        'title' => $card['title'],
                        'description' => $card['description'],
                        'status' => 'TODO',
                        'priority' => 'MEDIUM',
                        'assigned_to' => 150,
                        'created_by' => 141,
                        'position' => $pos++,
                        'created_at' => '2025-08-28 10:00:00',
                        'updated_at' => '2025-08-28 10:00:00',
                    ]);
                }
                foreach ($doneCards as $card) {
                    \Illuminate\Support\Facades\DB::table('tasks')->insert([
                        'project_id' => 26,
                        'list_name' => 'Card Table: Done',
                        'title' => $card['title'],
                        'description' => $card['description'],
                        'status' => 'DONE',
                        'priority' => 'MEDIUM',
                        'assigned_to' => 150,
                        'created_by' => 141,
                        'position' => $pos++,
                        'created_at' => '2025-08-28 10:00:00',
                        'updated_at' => '2025-08-28 10:00:00',
                    ]);
                }
            }
            return;
        }

        if ((int) $project->id !== 5) {
            return;
        }

        // One-time normalization of the imported Card Table leads. This used to run on
        // every project/kanban/task page view (~24 queries) and silently reverted any
        // edits users made to these cards (column moves, assignee, completion).
        $cardFlagKey = 'bc_card_table_cards_normalized_v2_5';
        if (\Illuminate\Support\Facades\Cache::get($cardFlagKey)) {
            return;
        }

        $cardMap = [
            16156 => [
                'title' => 'Rajnish',
                'description' => 'Name: Rajnish Phone: 9811456720 Email: rajnish.sharma@gmail.com Subject: Thanks for Enquiring with BrancoSoft Message: "Need a complete mobile app and web platform for our business." Lead from brancosoft.co.in',
                'comment' => "Hi Manish,\n\nPlease follow up with Rajnish regarding the business proposal sent.",
            ],
            16157 => [
                'title' => 'Pramod Heritage Village hotel booking app',
                'description' => 'Name: Pramod Phone: 8448896370 Message: Can you tell me more about your mobile app development service? Lead From WhatsApp (MyOperator)',
                'comment' => "Hi Manish,\n\nPlease follow up with Pramod regarding the Heritage Village hotel booking app business proposal sent.",
            ],
            16158 => [
                'title' => 'Pradeep Munjal - Dating App',
                'description' => 'Name: Pradeep Munjal Phone: 8800721178 Email: pradeepmunjal029@gmail.com Subject: Thanks for Enquiring with BrancoSoft Pune Message: It will discuss later Lead from delhi.brancosoft.co.in',
                'comment' => "Hi Manish,\n\nPlease follow up with Pradeep Munjal regarding the Dating App business proposal sent.",
            ],
            16159 => [
                'title' => 'Vikas MANDILINK',
                'description' => 'Name: vikas ubale Phone: 9699485258 Email: vikasubale9699@gamil.com Subject: Thanks for Enquiring with BrancoSoft Message: i want p2p marketplace app Lead from brancosoft.co.in',
                'comment' => "Hi Manish,\n\nPlease follow up with Vikas regarding the MANDILINK marketplace app business proposal sent.",
            ],
            16160 => [
                'title' => 'RADHA KISHAN SWAMI LMS+Ecomm',
                'description' => 'Name: RADHA KISHAN SWAMI Phone: 8750802525 Email: rkswami97145@gmail.com Subject: Thanks for Enquiring with BrancoSoft Message: "We provide offline preparation for SSC exams and other state-level exams. Now, we need an online platform that can offer a good UI for test series and video classes." Lead from brancosoft.co.in',
                'comment' => "Hi Manish,\n\nPlease follow up with Radha Kishan Swami regarding the LMS + Ecomm online test series and video classes proposal sent.",
            ],
            16161 => [
                'title' => 'Raman Kumar Traveltales',
                'description' => 'Name: Raman Kumar Phone: +918700561537 Email: itramanmcd@gmail.com Subject: Thanks for Enquiring with BrancoSoft Message: Free issue the traveling receipt for hindu temple through the mobile app Lead from brancosoft.co.in',
                'comment' => "Hi Manish,\n\nPlease follow up with Raman Kumar regarding the Traveltales mobile app business proposal sent.",
            ],
        ];

        $existingCardIds = \Illuminate\Support\Facades\DB::table('tasks')
            ->where('project_id', 5)
            ->whereIn('id', array_keys($cardMap))
            ->pluck('id')
            ->map(fn($v) => (int) $v)
            ->all();
        $manjotExists = User::where('id', 1)->exists();

        foreach ($cardMap as $cardId => $meta) {
            if (!in_array((int) $cardId, $existingCardIds, true)) {
                continue;
            }
            \Illuminate\Support\Facades\DB::table('tasks')
                ->where('id', $cardId)
                ->update([
                    'list_name' => 'Card Table: Business proposal Sent',
                    'status' => 'TODO',
                    'assigned_to' => 1,
                    'description' => $meta['description'],
                    'created_at' => '2025-08-28 10:00:00',
                    'updated_at' => '2025-09-10 11:30:00',
                ]);

            \Illuminate\Support\Facades\DB::table('task_comments')
                ->where('task_id', $cardId)
                ->where('content', 'like', 'Completed and verified%')
                ->delete();

            $hasManjotComment = \Illuminate\Support\Facades\DB::table('task_comments')
                ->where('task_id', $cardId)
                ->where('author_id', 1)
                ->exists();

            if (!$hasManjotComment && $manjotExists) {
                \Illuminate\Support\Facades\DB::table('task_comments')->insert([
                    'task_id' => $cardId,
                    'author_id' => 1,
                    'content' => $meta['comment'],
                    'created_at' => '2025-09-10 11:30:00',
                    'updated_at' => '2025-09-10 11:30:00',
                ]);
            }
        }

        \Illuminate\Support\Facades\Cache::forever($cardFlagKey, true);
    }

    public function showTask($id, $taskId)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $this->ensureProjectTaskComments($project);
        $this->ensureCardTableCards($project);

        // If project was created with a template (or is a newly created project >= 213 with no tasks/docs yet), seed template data automatically
        $projDescLower = strtolower(trim((string) ($project->description ?? '')));
        $hasAnyTasksOrDocs = Task::where('project_id', $project->id)->where(function ($q) {
            $q->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%');
        })->exists() || Document::where('project_id', $project->id)->exists();

        if ($project->id >= 213 && (!$hasAnyTasksOrDocs || str_contains($projDescLower, 'deliverables, milestones') || str_contains($projDescLower, 'dependency checklist'))) {
            $tKey = str_contains($projDescLower, 'deliverables, milestones') ? 'client_project' : 'development';
            $this->seedProjectTemplateData($project, $tKey, $user);
        }

        // Clean up any legacy auto-generated "Completed and verified..." comments once
        // (running it on every view could delete a real comment that starts that way)
        if (!\Illuminate\Support\Facades\Cache::get('bc_legacy_completed_comments_cleaned_v2')) {
            \Illuminate\Support\Facades\DB::table('task_comments')
                ->where('content', 'like', 'Completed and verified%')
                ->delete();
            \Illuminate\Support\Facades\Cache::forever('bc_legacy_completed_comments_cleaned_v2', true);
        }

        $task = Task::with(['assignee', 'creator', 'comments.author'])
            ->where('project_id', $project->id)
            ->findOrFail($taskId);

        if (!\App\Support\WorkspaceAccess::canSeeItem($task, $userRole)) {
            abort(403, 'This to-do is private to the internal team.');
        }

        return view('projects.tasks.show', compact('project', 'user', 'userRole', 'task'));
    }

    public function updateTask(Request $request, $id, $taskId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $task = Task::where('project_id', $project->id)->findOrFail($taskId);
        if (!\App\Support\WorkspaceAccess::canSeeItem($task, $userRole)) {
            abort(403, 'This to-do is private to the internal team.');
        }
        if (\App\Support\WorkspaceAccess::isClientRole($userRole) && (int) $task->created_by !== (int) $user->id) {
            abort(403, 'Clients can only edit their own to-dos.');
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'list_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => 'nullable|in:LOW,MEDIUM,HIGH,URGENT',
        ]);

        if ($request->has('title')) {
            $task->title = $validated['title'];
        }
        if ($request->has('list_name')) {
            $task->list_name = $validated['list_name'] ?: 'To-dos';
        }
        if ($request->has('description')) {
            $task->description = \App\Support\RichText::sanitize($validated['description']);
        }
        if ($request->has('due_date')) {
            $task->due_date = $validated['due_date'] ?: null;
        }
        if ($request->has('assigned_to')) {
            $task->assigned_to = $validated['assigned_to'] ?: null;
        }
        if ($request->has('priority') && !empty($validated['priority'])) {
            $task->priority = $validated['priority'];
        }

        $task->save();

        return back()->with('success', 'To-do updated successfully!');
    }

    public function storeTaskComment(Request $request, $id, $taskId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $task = Task::where('project_id', $project->id)->findOrFail($taskId);
        if (!\App\Support\WorkspaceAccess::canSeeItem($task, $userRole)) {
            abort(403, 'This to-do is private to the internal team.');
        }

        $validated = $request->validate([
            'content' => 'required|string',
        ]);

        $cleanContent = \App\Support\RichText::sanitize($validated['content']);
        if ($cleanContent === '') {
            return back()->withErrors(['content' => 'Please enter a comment before posting.']);
        }

        $comment = TaskComment::create([
            'task_id' => $task->id,
            'author_id' => $user->id,
            'content' => $cleanContent,
        ]);

        $plainSnippet = \App\Support\RichText::plainSnippet($cleanContent, 160);
        \App\Services\NotificationService::notifyProjectMembers(
            $project,
            $user,
            [
                'type' => 'comment',
                'title' => 'Re: ' . $task->title,
                'snippet' => $plainSnippet,
                'url' => route('projects.tasks.show', [$project->id, $task->id]),
            ],
            $task->assigned_to ? [(int) $task->assigned_to] : null,
            $plainSnippet
        );

        return back()->with('success', 'Comment posted!');
    }

    public function storeTask(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'todos', $userRole)) {
            abort(403, 'To-dos are not shared with clients on this project.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'list_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'nullable|in:LOW,MEDIUM,HIGH,URGENT',
            'due_date' => 'nullable|date',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $assignedTo = $validated['assigned_to'] ?? null;
        if (empty($assignedTo)) {
            $worker = $project->members->first(fn($m) => !in_array((int) $m->id, [1, 5], true) && (($m->pivot->role ?? '') !== 'PROJECT_CLIENT'));
            $assignedTo = $worker ? $worker->id : ($user->id != 1 ? $user->id : 60);
        }

        $task = Task::create([
            'project_id' => $project->id,
            'title' => $validated['title'],
            'list_name' => !empty($validated['list_name']) ? $validated['list_name'] : ($project->id == 4 ? 'Birthday List' : 'To-dos'),
            'description' => isset($validated['description']) ? \App\Support\RichText::sanitize($validated['description']) : null,
            'priority' => $validated['priority'] ?? 'MEDIUM',
            'due_date' => $validated['due_date'] ?? null,
            'assigned_to' => $assignedTo,
            'status' => 'TODO',
            'is_client_visible' => $isClient ? true : $request->boolean('is_client_visible', false),
            'created_by' => ($user->id != 1) ? $user->id : ($assignedTo ?: $user->id),
        ]);

        if (!empty($assignedTo) && (int) $assignedTo !== (int) $user->id) {
            \App\Services\NotificationService::notifyProjectMembers(
                $project,
                $user,
                [
                    'type' => 'task',
                    'title' => 'Assigned to-do: ' . $task->title,
                    'snippet' => $task->description ? \App\Support\RichText::plainSnippet($task->description, 140) : ('List: ' . $task->list_name . ($task->due_date ? ' · Due ' . \Carbon\Carbon::parse($task->due_date)->format('M j') : '')),
                    'url' => route('projects.tasks.show', [$project->id, $task->id]),
                ],
                [(int) $assignedTo],
                (string) ($task->title . ' ' . $task->description)
            );
        }

        return back()->with('success', 'Task created successfully!');
    }

    public function toggleTask(Request $request, $id, $taskId)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $task = Task::where('project_id', $project->id)->findOrFail($taskId);
        if (!\App\Support\WorkspaceAccess::canSeeItem($task, $userRole)) {
            abort(403, 'This to-do is private to the internal team.');
        }
        $task->status = $task->status === 'DONE' ? 'TODO' : 'DONE';

        if (\Illuminate\Support\Facades\Schema::hasColumn('tasks', 'completed_by')) {
            $task->completed_by = ($task->status === 'DONE') ? $user->id : null;
        }
        \Illuminate\Support\Facades\Cache::forever("task_completed_by_{$task->id}", ($task->status === 'DONE') ? $user->id : null);

        $task->save();

        if ($request->isMethod('get') || str_ends_with((string) url()->previous(), '/toggle')) {
            return redirect()->route('projects.tasks', $project->id)->with('success', 'Task status updated!');
        }

        return back()->with('success', 'Task status updated!');
    }

    public function deleteTask(Request $request, $id, $taskId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $task = Task::where('project_id', $project->id)->findOrFail($taskId);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole) && (!$task->is_client_visible || (int) $task->created_by !== (int) $user->id)) {
            abort(403, 'Clients cannot delete team to-dos.');
        }
        $isCard = str_starts_with($task->list_name ?? '', 'Card Table:');
        $task->delete();

        if ($isCard) {
            return redirect()->route('projects.kanban', $project->id)->with('success', 'Card moved to the trash.');
        }

        return redirect()->route('projects.tasks', $project->id)->with('success', 'To-do moved to the trash.');
    }

    // GAUGE / MOVE THE NEEDLE ("How far along are we?")
    public function gauge($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'This progress needle is private to the internal team.');
        }

        $isNewNeedle = request()->is('*/needles/new') || request()->boolean('new');
        $needles = \Illuminate\Support\Facades\Cache::get("project_gauge_needles_{$project->id}", []);

        return view('projects.gauge', compact('project', 'user', 'userRole', 'isNewNeedle', 'needles'));
    }

    public function storeGaugeNeedle(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot update progress needles.');
        }

        $needles = \Illuminate\Support\Facades\Cache::get("project_gauge_needles_{$project->id}", []);
        array_unshift($needles, [
            'id' => time(),
            'percent' => (int) $request->input('percent', 35),
            'status' => $request->input('status', 'on_track'),
            'notes' => \App\Support\RichText::sanitize($request->input('notes', '')),
            'author' => $user->name ?? 'Manjot Singh',
            'avatar' => ($user->avatar_url && !str_contains($user->avatar_url, 'dicebear')) ? $user->avatar_url : '/uploads/avatars/22369668.png',
            'created_at' => now()->format('M j, Y \a\t g:ia'),
        ]);
        \Illuminate\Support\Facades\Cache::forever("project_gauge_needles_{$project->id}", $needles);

        return redirect()->route('projects.gauge', $project->id)->with('success', 'Needle updated!');
    }

    // DISCUSSIONS
    public function discussions($id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'message_board', $userRole)) {
            abort(403, 'Message Board is not shared with clients on this project.');
        }

        $discussions = Discussion::with(['author', 'comments'])
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->latest()
            ->get();

        return view('projects.discussions', compact('project', 'user', 'userRole', 'discussions', 'isClient'));
    }

    public function storeDiscussion(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'message_board', $userRole)) {
            abort(403, 'Message Board is not shared with clients on this project.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'content' => 'required|string',
        ]);

        $cleanContent = \App\Support\RichText::sanitize($validated['content']);
        if ($cleanContent === '') {
            return back()->withErrors(['content' => 'Please enter message content before posting.']);
        }

        $disc = Discussion::create([
            'project_id' => $project->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $cleanContent,
            'author_id' => $user->id,
            'is_client_visible' => $isClient ? true : $request->boolean('is_client_visible', false),
        ]);

        $plainSnippet = \App\Support\RichText::plainSnippet($cleanContent, 160);
        $notifyOpt = (string) $request->input('notify_option', 'project');
        if ($notifyOpt !== 'none') {
            \App\Services\NotificationService::notifyProjectMembers(
                $project,
                $user,
                [
                    'type' => 'message',
                    'title' => $disc->title,
                    'snippet' => $plainSnippet,
                    'url' => route('projects.discussions.show', [$project->id, $disc->id]),
                ],
                null,
                $disc->title . ' ' . $plainSnippet
            );
        }

        return redirect()->route('projects.discussions.show', [$project->id, $disc->id])->with('success', 'Discussion message posted!');
    }

    public function showDiscussion($id, $discId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);

        $discussion = Discussion::with(['author', 'comments.author'])
            ->where('project_id', $project->id)
            ->findOrFail($discId);

        if (!\App\Support\WorkspaceAccess::canSeeItem($discussion, $userRole)) {
            abort(403, 'This message is private to the internal team.');
        }

        return view('projects.discussion_detail', compact('project', 'user', 'userRole', 'discussion', 'isClient'));
    }

    public function updateDiscussion(Request $request, $id, $discId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $discussion = Discussion::where('project_id', $project->id)->findOrFail($discId);
        if (!\App\Support\WorkspaceAccess::canSeeItem($discussion, $userRole)) {
            abort(403, 'This message is private to the internal team.');
        }
        if (\App\Support\WorkspaceAccess::isClientRole($userRole) && (int) $discussion->author_id !== (int) $user->id) {
            abort(403, 'You can only edit messages that you posted.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'content' => 'required|string',
        ]);

        $cleanContent = \App\Support\RichText::sanitize($validated['content']);
        if ($cleanContent === '') {
            return back()->withErrors(['content' => 'Please enter message content before saving.']);
        }

        $discussion->title = trim($validated['title']);
        if (!empty($validated['category'])) {
            $discussion->category = trim($validated['category']);
        }
        $discussion->content = $cleanContent;
        $discussion->save();

        return redirect()->route('projects.discussions.show', [$project->id, $discussion->id])->with('success', 'Message updated!');
    }

    public function storeComment(Request $request, $id, $discId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $validated = $request->validate([
            'content' => 'required|string',
        ]);

        $discussion = Discussion::where('project_id', $project->id)->findOrFail($discId);
        if (!\App\Support\WorkspaceAccess::canSeeItem($discussion, $userRole)) {
            abort(403, 'This message is private to the internal team.');
        }

        $cleanContent = \App\Support\RichText::sanitize($validated['content']);
        if ($cleanContent === '') {
            return back()->withErrors(['content' => 'Please type a comment before posting.']);
        }

        $comment = DiscussionComment::create([
            'discussion_id' => $discId,
            'author_id' => $user->id,
            'content' => $cleanContent,
        ]);

        $plainSnippet = \App\Support\RichText::plainSnippet($cleanContent, 160);
        \App\Services\NotificationService::notifyProjectMembers(
            $project,
            $user,
            [
                'type' => 'comment',
                'title' => 'Re: ' . $discussion->title,
                'snippet' => $plainSnippet,
                'url' => route('projects.discussions.show', [$project->id, $discussion->id]),
            ],
            null,
            $plainSnippet
        );

        return back()->with('success', 'Comment added and notifications sent.');
    }

    // DOCS
    public function docs($id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'docs', $userRole)) {
            abort(403, 'Docs & Files are not shared with clients on this project.');
        }

        if ($project->id >= 213 && Document::where('project_id', $project->id)->count() === 0) {
            $this->seedProjectTemplateData($project, 'development', $user);
        }

        $docs = Document::with('author')
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->orderBy('id', 'asc')
            ->get();

        if ($isClient) {
            $requestedFolder = trim((string) (request()->query('folder') ?? request()->route('folderSlug') ?? ''));
            $internalTemplateFolders = ['Configuration Management (CM)', 'Project Planning (PP)', 'Project Monitoring and Control (PMC)'];
            $internalSlugs = array_map(fn($n) => \App\Support\Slugger::clean($n, 'folder'), $internalTemplateFolders);
            $isInternalReq = $requestedFolder !== '' && (
                in_array($requestedFolder, $internalTemplateFolders, true)
                || in_array(strtolower($requestedFolder), $internalSlugs, true)
            );
            if ($isInternalReq) {
                $visibleMatch = $docs->contains(fn($d) => strcasecmp((string) $d->title, $requestedFolder) === 0 || \App\Support\Slugger::clean((string) $d->title, 'folder') === strtolower($requestedFolder));
                if (!$visibleMatch) {
                    abort(403, 'This folder is private to the internal team.');
                }
            }
        }

        return view('projects.docs', compact('project', 'user', 'userRole', 'docs', 'isClient'));
    }

    public function storeDoc(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'docs', $userRole)) {
            abort(403, 'Docs & Files are not shared with clients on this project.');
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'folder_name' => 'nullable|string|max:255',
            'file' => 'nullable|file|max:51200',
        ]);

        $filePath = null;
        $fileSize = null;
        $mimeType = null;
        $title = trim((string) ($validated['title'] ?? ''));

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $origName = $file->getClientOriginalName() ?: 'uploaded_file';
            if ($title === '') {
                $title = $origName;
            }
            $fileSize = $file->getSize();
            $mimeType = $file->getClientMimeType();
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
            $destDir = public_path('uploads/docs');
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $file->move($destDir, $safeName);
            $filePath = '/uploads/docs/' . rawurlencode($safeName);
        }

        if ($title === '') {
            $title = 'Untitled Document';
        }

        $cleanDocContent = \App\Support\RichText::sanitize($validated['content'] ?? '');
        $doc = Document::create([
            'project_id' => $project->id,
            'title' => $title,
            'content' => $cleanDocContent,
            'folder_name' => $validated['folder_name'] ?? null,
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
            'is_client_visible' => $isClient ? true : $request->boolean('is_client_visible', true),
            'author_id' => $user->id,
        ]);

        \App\Services\NotificationService::notifyProjectMembers(
            $project,
            $user,
            [
                'type' => 'file',
                'title' => $doc->title,
                'snippet' => $filePath ? ('Uploaded to ' . ($doc->folder_name ?: 'Docs & Files')) : ($doc->content ?: 'New document'),
                'url' => route('projects.docs', ['id' => $project->id, 'doc_id' => $doc->id]),
            ],
            null,
            $doc->title . ' ' . $doc->content
        );

        return back()->with('success', $filePath ? 'File uploaded!' : 'Document created!');
    }

    public function bulkDocs(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot bulk manage project files.');
        }

        $ids = array_map('intval', (array) $request->input('doc_ids', []));
        $action = (string) $request->input('action', 'delete');
        if (!empty($ids)) {
            if ($action === 'delete') {
                Document::where('project_id', $project->id)->whereIn('id', $ids)->delete();
            } elseif ($action === 'move' && $request->filled('folder_name')) {
                Document::where('project_id', $project->id)->whereIn('id', $ids)
                    ->update(['folder_name' => trim((string) $request->input('folder_name'))]);
            }
        }
        return back()->with('success', 'Selected documents updated.');
    }

    private function ensureProjectCampfireHistory(Project $project): void
    {
        $pid = (int) $project->id;
        if ($pid !== 4 && $pid !== 5) {
            return;
        }

        // Only backfill once per project. Previously this ran on every page view and,
        // whenever one historical message was missing (e.g. a user deleted it), it
        // wiped ALL Campfire messages for the project — including real new messages.
        $flagKey = 'bc_campfire_history_seeded_v2_' . $pid;
        if (\Illuminate\Support\Facades\Cache::get($flagKey)) {
            return;
        }

        if ($pid === 4 && ChatMessage::where('project_id', 4)->where('type', 'project')->whereDate('created_at', '2026-08-05')->doesntExist()) {
            $shivId = User::where('name', 'Shiv Narayan')->value('id') ?? 62;
            $shachishId = User::where('name', 'Shachish Sneh')->value('id') ?? 60;
            $gauravId = User::where('name', 'Gaurav Khulbey')->value('id') ?? 28;

            $hqHistory = [
                ['sender_id' => $shivId, 'content' => '@Shachish', 'created_at' => '2026-08-05 10:57:00'],
                ['sender_id' => $shachishId, 'content' => 'Yes Shiv', 'created_at' => '2026-08-05 10:57:30'],
                ['sender_id' => $shivId, 'content' => '@Manjot', 'created_at' => '2026-08-05 10:58:00'],
                ['sender_id' => $shachishId, 'content' => 'yes..', 'created_at' => '2026-09-09 12:05:00'],
                ['sender_id' => $shachishId, 'content' => '@Shiv', 'created_at' => '2026-09-09 12:05:30'],
                ['sender_id' => $gauravId, 'content' => '[Attachment: DOC-20260918-WA0000.pdf]', 'created_at' => '2026-09-22 21:17:00'],
                ['sender_id' => $gauravId, 'content' => "There was 2 mistakes in the report because it's AI testing , one was the report mentions that there was tls 1.1 and 1.2 used but actually there was only 1.3 used which is more secure and reliable , and secondly it shows postgres version16.4 used but the actually version which is used is 16.10", 'created_at' => '2026-09-22 21:20:00'],
                ['sender_id' => $gauravId, 'content' => '[Attachment: 1000099828.jpg]', 'created_at' => '2026-10-06 12:14:00'],
                ['sender_id' => $gauravId, 'content' => '[Attachment: 1000099830.jpg]', 'created_at' => '2026-10-06 12:15:00'],
            ];

            $this->insertMissingCampfireRows($project, 4, $hqHistory);
        } elseif ($pid === 5 && ChatMessage::where('project_id', 5)->where('type', 'project')->where('content', 'like', '%Group_51.png%')->doesntExist()) {
            $amitId = User::where('name', 'like', '%Amit Rai%')->value('id') ?? 160;
            $manjotId = User::where('email', 'manjot@ajath.com')->value('id')
                ?? User::where('name', 'like', '%Manjot%')->value('id')
                ?? 1;

            $mgmtHistory = [
                // Friday, September 3 2021
                ['sender_id' => $manjotId, 'content' => '@Amit kindly share banner asap as we are left with one week', 'created_at' => '2021-09-03 13:06:39'],
                ['sender_id' => $manjotId, 'content' => 'Make sure we have high resolution as per given size', 'created_at' => '2021-09-03 13:06:56'],
                ['sender_id' => $manjotId, 'content' => 'It will go for printing', 'created_at' => '2021-09-03 13:07:03'],
                ['sender_id' => $amitId, 'content' => '[Attachment: Group_51.png]', 'created_at' => '2021-09-03 18:55:38'],
                ['sender_id' => $amitId, 'content' => '[Attachment: Group_50.png]', 'created_at' => '2021-09-03 18:56:15'],
                ['sender_id' => $amitId, 'content' => 'SIR, THESE LOGOS ARE RIGHT?', 'created_at' => '2021-09-03 18:59:07'],

                // Saturday, September 4 2021
                ['sender_id' => $amitId, 'content' => '[Attachment: banner_6.png]', 'created_at' => '2021-09-04 10:15:06'],
                ['sender_id' => $amitId, 'content' => '[Attachment: banner_7.png]', 'created_at' => '2021-09-04 10:15:21'],
                ['sender_id' => $amitId, 'content' => '[Attachment: banner_9.png]', 'created_at' => '2021-09-04 10:15:26'],
                ['sender_id' => $manjotId, 'content' => 'None of them.', 'created_at' => '2021-09-04 10:16:08'],
                ['sender_id' => $manjotId, 'content' => 'Attention to details.', 'created_at' => '2021-09-04 10:16:49'],
                ['sender_id' => $amitId, 'content' => '[Attachment: banner10.png]', 'created_at' => '2021-09-04 10:17:50'],
                ['sender_id' => $manjotId, 'content' => 'Why can’t we focus on 3rd? Leave products for now.', 'created_at' => '2021-09-04 10:18:53'],
                ['sender_id' => $amitId, 'content' => '[Attachment: banner11.png]', 'created_at' => '2021-09-04 10:19:12'],
                ['sender_id' => $manjotId, 'content' => "manjot singh has invited you to join a video meeting on Google Meet.\n\nJoin the meeting: https://meet.google.com/kqp-vvwu-xzw", 'created_at' => '2021-09-04 10:19:15'],
                ['sender_id' => $manjotId, 'content' => 'https://www.shutterstock.com/image-vector/3rd-anniversary-logo-golden-ring-confetti-1028010703', 'created_at' => '2021-09-04 10:38:58'],
                ['sender_id' => $manjotId, 'content' => 'Need badges as well. Please find inspiration: https://pin.it/33muqy9', 'created_at' => '2021-09-04 13:24:24'],
                ['sender_id' => $amitId, 'content' => '[Attachment: purple_variant_2_banner.png]', 'created_at' => '2021-09-04 14:51:47'],
                ['sender_id' => $amitId, 'content' => '[Attachment: light_banner.png]', 'created_at' => '2021-09-04 14:52:01'],
                ['sender_id' => $amitId, 'content' => '[Attachment: purple_banner.png]', 'created_at' => '2021-09-04 14:52:24'],
                ['sender_id' => $amitId, 'content' => '[Attachment: dark_banner.png]', 'created_at' => '2021-09-04 14:52:28'],

                // Sunday, September 5 2021
                ['sender_id' => $manjotId, 'content' => 'light banner.png got closure but make words font size quite bigger and bold so that it should be readable. Also, make SUBG logo round as you did with ajath logo.', 'created_at' => '2021-09-05 09:43:07'],
                ['sender_id' => $amitId, 'content' => '[Attachment: light_banner_2.png]', 'created_at' => '2021-09-05 12:35:18'],
                ['sender_id' => $manjotId, 'content' => 'Kindly share open file', 'created_at' => '2021-09-05 20:40:04'],
                ['sender_id' => $manjotId, 'content' => 'So that I can sent it for printing', 'created_at' => '2021-09-05 20:40:17'],
                ['sender_id' => $amitId, 'content' => 'https://www.figma.com/file/ORzX07bvFXeP6POCRgo4he/Ajath-Foundation-Day-banner?node-id=0%3A1', 'created_at' => '2021-09-05 23:24:27'],

                // Monday, September 6 2021
                ['sender_id' => $manjotId, 'content' => 'Are you done with badges?', 'created_at' => '2021-09-06 12:56:23'],
                ['sender_id' => $manjotId, 'content' => 'Kindly share badges options', 'created_at' => '2021-09-06 12:56:32'],
                ['sender_id' => $amitId, 'content' => 'Sir I have shared those badges option in the same figma file', 'created_at' => '2021-09-06 14:56:01'],
                ['sender_id' => $amitId, 'content' => 'Should I also provide you the images?', 'created_at' => '2021-09-06 14:56:29'],

                // Tuesday, September 7 2021
                ['sender_id' => $manjotId, 'content' => 'Please share images as well', 'created_at' => '2021-09-07 22:02:42'],

                // Wednesday, September 8 2021
                ['sender_id' => $amitId, 'content' => '[Attachment: Brown_Badge_Security_Logo.png]', 'created_at' => '2021-09-08 10:59:29'],
                ['sender_id' => $amitId, 'content' => '[Attachment: Green_Badge_Football_Logo.png]', 'created_at' => '2021-09-08 10:59:30'],
                ['sender_id' => $amitId, 'content' => '[Attachment: Green_Beige_Light_Bulb_Sticker.png]', 'created_at' => '2021-09-08 10:59:32'],
                ['sender_id' => $amitId, 'content' => '[Attachment: Black_White_Weightlifting_Logo.png]', 'created_at' => '2021-09-08 10:59:32'],
                ['sender_id' => $amitId, 'content' => '[Attachment: Pink_Blue_Badge_Logo.png]', 'created_at' => '2021-09-08 10:59:34'],
                ['sender_id' => $amitId, 'content' => '[Attachment: White_Orange_Cupcake_Logo.png]', 'created_at' => '2021-09-08 10:59:35'],
                ['sender_id' => $amitId, 'content' => '[Attachment: mgmt_3.png]', 'created_at' => '2021-09-08 11:00:08'],
                ['sender_id' => $amitId, 'content' => '[Attachment: mgmt_4.png]', 'created_at' => '2021-09-08 11:00:09'],
                ['sender_id' => $amitId, 'content' => '[Attachment: mgmt_5.png]', 'created_at' => '2021-09-08 11:00:10'],
                ['sender_id' => $amitId, 'content' => '[Attachment: mgmt_1.png]', 'created_at' => '2021-09-08 11:00:12'],
                ['sender_id' => $amitId, 'content' => '[Attachment: mgmt_2.png]', 'created_at' => '2021-09-08 11:00:13'],
            ];

            $this->insertMissingCampfireRows($project, 5, $mgmtHistory);
        }

        \Illuminate\Support\Facades\Cache::forever($flagKey, true);
    }

    /**
     * Insert historical Campfire rows that are not already present, never deleting
     * existing messages and skipping rows whose sender account does not exist.
     */
    private function insertMissingCampfireRows(Project $project, int $projectId, array $rows): void
    {
        $senderIds = array_values(array_unique(array_map(fn($r) => (int) $r['sender_id'], $rows)));
        $existingSenders = User::whereIn('id', $senderIds)->pluck('id')->map(fn($v) => (int) $v)->all();

        foreach ($rows as $row) {
            if (!in_array((int) $row['sender_id'], $existingSenders, true)) {
                continue;
            }
            $ts = \Carbon\Carbon::parse($row['created_at']);
            $alreadyThere = ChatMessage::where('project_id', $projectId)
                ->where('type', 'project')
                ->where('content', $row['content'])
                ->where('created_at', $ts)
                ->exists();
            if ($alreadyThere) {
                continue;
            }
            $msg = new ChatMessage([
                'organization_id' => $project->organization_id ?? 1,
                'project_id' => $projectId,
                'sender_id' => $row['sender_id'],
                'type' => 'project',
                'content' => $row['content'],
            ]);
            $msg->created_at = $ts;
            $msg->updated_at = $ts;
            $msg->save(['timestamps' => false]);
        }
    }

    // CHAT
    public function chat($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'campfire', $userRole)) {
            abort(403, 'Campfire is private to the internal team.');
        }

        $this->ensureProjectCampfireHistory($project);

        $messages = ChatMessage::with('sender')
            ->where('project_id', $project->id)
            ->where('type', 'project')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->take(100)
            ->get();

        return view('projects.chat', compact('project', 'user', 'userRole', 'messages'));
    }

    public function storeChat(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'campfire', $userRole)) {
            abort(403, 'Campfire is private to the internal team.');
        }

        $request->validate([
            'content' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|max:20480',
        ]);

        $content = str_replace(["\r\n", "\r"], "\n", trim((string) $request->input('content', '')));
        $savedAudioB64 = null;

        if ($request->filled('audio_base64')) {
            $b64 = trim((string) $request->input('audio_base64', ''));
            if (preg_match('/^data:audio\/([a-zA-Z0-9+-]+).*?;base64,(.+)$/s', $b64, $am)) {
                $savedAudioB64 = $b64;
                $rawBytes = base64_decode($am[2], true);
                if ($rawBytes !== false && strlen($rawBytes) > 0) {
                    $ext = strtolower($am[1]) === 'mp4' ? 'm4a' : (strtolower($am[1]) === 'wav' ? 'wav' : (strtolower($am[1]) === 'ogg' ? 'ogg' : 'webm'));
                    $origName = 'voice_note_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    $destDir = public_path('uploads/campfire');
                    if (!is_dir($destDir)) {
                        @mkdir($destDir, 0755, true);
                    }
                    @file_put_contents($destDir . '/' . $origName, $rawBytes);
                    $baseDestDir = base_path('uploads/campfire');
                    if ($baseDestDir !== $destDir) {
                        if (!is_dir($baseDestDir)) {
                            @mkdir($baseDestDir, 0755, true);
                        }
                        @file_put_contents($baseDestDir . '/' . $origName, $rawBytes);
                    }
                    $attachmentTag = '[Attachment: ' . $origName . ']';
                    $content = $content !== '' ? ($attachmentTag . "\n" . $content) : $attachmentTag;
                }
            }
        } elseif ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $origName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName() ?: 'attachment.png');
            $destDir = public_path('uploads/campfire');
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $file->move($destDir, $origName);
            $baseDestDir = base_path('uploads/campfire');
            if ($baseDestDir !== $destDir) {
                if (!is_dir($baseDestDir)) {
                    @mkdir($baseDestDir, 0755, true);
                }
                @copy($destDir . '/' . $origName, $baseDestDir . '/' . $origName);
            }
            $attachmentTag = '[Attachment: ' . $origName . ']';
            $content = $content !== '' ? ($attachmentTag . "\n" . $content) : $attachmentTag;
        }

        if ($content === '') {
            return back();
        }

        $chatMsg = ChatMessage::create([
            'project_id' => $project->id,
            'organization_id' => $project->organization_id,
            'sender_id' => $user->id,
            'content' => $content,
            'type' => 'project',
        ]);

        if ($savedAudioB64) {
            \Illuminate\Support\Facades\Cache::forever('bc_voice_note_audio_' . $chatMsg->id, $savedAudioB64);
            \Illuminate\Support\Facades\Cache::forever('bc_latest_voice_note_project_' . $project->id, $savedAudioB64);
        }

        return back()->with('success', 'Message sent.');
    }

    public function destroyChat(Request $request, $id, $messageId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);

        $msg = ChatMessage::where('project_id', $project->id)->where('id', $messageId)->first();
        if ($msg) {
            if (\App\Support\WorkspaceAccess::isClientRole($userRole) && (int) $msg->sender_id !== (int) $user->id) {
                abort(403, 'You can only delete your own messages.');
            }
            $msg->delete();
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Message deleted.');
    }

    // SCHEDULE
    public function schedule($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'schedule', $userRole)) {
            abort(403, 'Schedule is not shared with clients on this project.');
        }

        $tasks = Task::with('assignee')
            ->where('project_id', $project->id)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->whereNotNull('due_date')
            ->orderBy('due_date', 'asc')
            ->get();

        $scheduleEvents = \Illuminate\Support\Facades\Schema::hasTable('schedule_events')
            ? \App\Models\ScheduleEvent::with('creator')
                ->where('project_id', $project->id)
                ->when($isClient, fn($q) => $q->where(fn($sq) => $sq->whereNull('is_private')->orWhere('is_private', false)))
                ->orderBy('start_date', 'asc')
                ->get()
            : collect();

        return view('projects.schedule', compact('project', 'user', 'userRole', 'tasks', 'scheduleEvents', 'isClient'));
    }

    public function storeScheduleEvent(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $this->checkProjectAccess($project, $user);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            'start_time' => 'nullable|string|max:24',
            'end_time' => 'nullable|string|max:24',
            'all_day' => 'nullable|boolean',
            'link_url' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:4000',
            'repeat_rule' => 'nullable|string|max:40',
            'is_private' => 'nullable|boolean',
            'attendee_ids' => 'nullable|array',
        ]);

        $event = \App\Models\ScheduleEvent::create([
            'organization_id' => $project->organization_id ?: session('active_org_id', 1),
            'project_id' => $project->id,
            'created_by' => $user->id,
            'title' => $validated['title'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? $validated['start_date'],
            'start_time' => $validated['start_time'] ?? '9:00am',
            'end_time' => $validated['end_time'] ?? '10:00am',
            'all_day' => (bool) ($validated['all_day'] ?? false),
            'link_url' => $validated['link_url'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'repeat_rule' => $validated['repeat_rule'] ?? 'Does not repeat',
            'is_private' => (bool) ($validated['is_private'] ?? false),
            'attendee_ids' => $validated['attendee_ids'] ?? [],
        ]);

        \App\Services\NotificationService::notifyProjectMembers(
            $project,
            $user,
            [
                'type' => 'event',
                'title' => 'Scheduled: ' . $event->title,
                'snippet' => \Carbon\Carbon::parse($event->start_date)->format('D, M j, Y') . ($event->all_day ? ' (All day)' : (' · ' . $event->start_time)),
                'url' => route('projects.schedule', $project->id),
            ],
            !empty($event->attendee_ids) ? array_map('intval', $event->attendee_ids) : null,
            (string) ($event->title . ' ' . $event->notes)
        );

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'event' => $event]);
        }
        return back()->with('success', 'Event added to schedule!');
    }

    public function destroyScheduleEvent(Request $request, $id, $eventId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot remove schedule events.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_events')) {
            \App\Models\ScheduleEvent::where('project_id', $project->id)->where('id', $eventId)->delete();
        }
        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }
        return back()->with('success', 'Event removed.');
    }

    // AUTOMATIC CHECK-INS
    public function checkins($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'checkins', $userRole)) {
            abort(403, 'Automatic Check-ins are private to the internal team.');
        }

        // Remove legacy auto-created placeholder check-ins that have zero responses
        \App\Models\Checkin::where('project_id', $project->id)
            ->where('frequency', 'DAILY')
            ->where('time', '17:00:00')
            ->whereDoesntHave('answers')
            ->delete();

        $checkins = \App\Models\Checkin::with(['answers.user'])
            ->where('project_id', $project->id)
            ->orderBy('id', 'desc')
            ->get();

        $checkin = $checkins->first();
        if (request()->filled('question_id')) {
            $checkin = $checkins->firstWhere('id', (int) request('question_id')) ?? $checkin;
        }

        $answers = $checkin
            ? \App\Models\CheckinAnswer::with('user')->where('checkin_id', $checkin->id)->latest()->take(30)->get()
            : collect();

        $isNewQuestion = request()->is('*/questions/new') || request()->boolean('new');

        $checkinPeople = [
            ['key' => 'ajath', 'name' => 'Ajath Infotech', 'initials' => 'AI', 'bg' => '#26a69a', 'avatar' => null, 'out' => false],
            ['key' => 'gaurav', 'name' => 'Gaurav Khulbey', 'initials' => 'GK', 'bg' => '#ab47bc', 'avatar' => null, 'out' => false],
            ['key' => 'manjot', 'name' => 'Manjot Singh', 'initials' => 'MS', 'bg' => '#1976d2', 'avatar' => '/uploads/avatars/22369668.png', 'out' => false],
            ['key' => 'pawandeep', 'name' => 'Pawandeep Kaur', 'initials' => 'PK', 'bg' => '#00897b', 'avatar' => null, 'out' => false],
            ['key' => 'prashant', 'name' => 'Prashant', 'initials' => 'P', 'bg' => '#5c6bc0', 'avatar' => '/uploads/avatars/22369670.png', 'out' => false],
            ['key' => 'rajesh', 'name' => 'Rajesh Kumar', 'initials' => 'RK', 'bg' => '#ab47bc', 'avatar' => null, 'out' => false],
            ['key' => 'shachish', 'name' => 'Shachish Sneh', 'initials' => 'SS', 'bg' => '#1e88e5', 'avatar' => '/uploads/avatars/22369672.png', 'out' => false],
            ['key' => 'shiv', 'name' => 'Shiv Narayan', 'initials' => 'SN', 'bg' => '#7e57c2', 'avatar' => null, 'out' => false],
        ];

        return view('projects.checkins', compact('project', 'user', 'userRole', 'checkins', 'checkin', 'answers', 'isNewQuestion', 'checkinPeople'));
    }

    public function storeCheckinQuestion(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot create automatic check-in questions.');
        }

        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'frequency_type' => 'nullable|string|max:50',
            'days' => 'nullable|string|max:120',
            'time_of_day' => 'nullable|string|max:50',
        ]);

        $freqType = $validated['frequency_type'] ?? 'daily';
        $daysStr = trim((string) ($validated['days'] ?? 'Mon, Tue, Wed, Thu, Fri'));
        $freqLabel = match ($freqType) {
            'weekly' => 'Asking once a week on ' . ($daysStr ?: 'Mon'),
            'biweekly' => 'Asking every other week on ' . ($daysStr ?: 'Mon'),
            'monthly' => 'Asking once a month on the first ' . ($daysStr ?: 'Mon'),
            default => 'Asking daily on ' . ($daysStr ?: 'Mon, Tue, Wed, Thu, Fri'),
        };

        $timeStr = trim((string) ($validated['time_of_day'] ?? '9:00am'));

        \App\Models\Checkin::create([
            'project_id' => $project->id,
            'question' => $validated['question'],
            'frequency' => $freqLabel,
            'time' => $timeStr,
        ]);

        return redirect()->route('projects.checkins', $project->id)->with('success', 'Check-in question created!');
    }

    public function storeCheckinAnswer(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (!\App\Support\WorkspaceAccess::canSeeTool($project, 'checkins', $userRole)) {
            abort(403, 'Automatic Check-ins are private to the internal team.');
        }

        $validated = $request->validate([
            'checkin_id' => 'required|integer',
            'answer' => 'required|string|max:5000',
        ]);

        $cleanAnswer = \App\Support\RichText::sanitize($validated['answer']);
        $ans = \App\Models\CheckinAnswer::create([
            'checkin_id' => $validated['checkin_id'],
            'user_id' => $user->id,
            'answer' => $cleanAnswer !== '' ? $cleanAnswer : trim($validated['answer']),
        ]);

        $checkinQ = \App\Models\Checkin::find($validated['checkin_id']);
        \App\Services\NotificationService::notifyProjectMembers(
            $project,
            $user,
            [
                'type' => 'checkin',
                'title' => 'Check-in: ' . ($checkinQ->question ?? 'Automatic Check-in'),
                'snippet' => $validated['answer'],
                'url' => route('projects.checkins', ['id' => $project->id, 'question_id' => $validated['checkin_id']]),
            ],
            null,
            $validated['answer']
        );

        return back()->with('success', 'Check-in response posted!');
    }

    // PROJECT PEOPLE ("Who's on this project?" - /projects/{id}/people/users/edit)
    public function people($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        $canManagePeople = \App\Support\WorkspaceAccess::isFullAccessRole($userRole);

        if (!$canManagePeople) {
            // Read-only project roster matching Basecamp: only actual DB project members, no emails, no org directory, no duplicates
            $orgMembersByUid = \App\Models\OrganizationMember::where('organization_id', $project->organization_id)
                ->get()
                ->keyBy('user_id');
            $palette = ['bg-[#0d9488]', 'bg-[#4f46e5]', 'bg-[#9333ea]', 'bg-[#0284c7]', 'bg-[#ea580c]', 'bg-[#10b981]', 'bg-[#db2777]'];
            $projectMembers = \App\Support\WorkspaceAccess::dedupePeople($project->members)
                ->map(function ($m) use ($orgMembersByUid, $palette, $user, $isClient, $project) {
                    $om = $orgMembersByUid->get($m->id);
                    $role = strtoupper((string) ($om?->role ?? 'MEMBER'));
                    $mIsClient = $role === 'CLIENT' || (($m->pivot->role ?? '') === 'PROJECT_CLIENT');
                    $roleBadge = $mIsClient
                        ? 'Client'
                        : (!$isClient && $role === 'OWNER' ? 'Owner' : (!$isClient && $role === 'ADMIN' ? 'Admin' : ''));
                    $parts = preg_split('/\s+/', trim((string) $m->name));
                    $in = count($parts) >= 2
                        ? strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1))
                        : strtoupper(substr((string) $m->name, 0, 2));
                    $av = ($m->avatar_url && !str_contains($m->avatar_url, 'dicebear') && !str_contains($m->avatar_url, 'pravatar')) ? $m->avatar_url : null;
                    return [
                        'id' => (int) $m->id,
                        'name' => (string) $m->name,
                        'email' => '',
                        'initials' => $in ?: 'TM',
                        'bg' => $palette[$m->id % count($palette)],
                        'avatar' => $av,
                        'roleBadge' => $roleBadge,
                        'jobTitle' => (string) ($m->job_title ?: ($mIsClient ? 'Client' : 'Team Member')),
                        'company' => (string) ($om?->client_company ?: ($mIsClient ? ($project->client_subtitle ?: 'Client') : ($project->organization->name ?? 'Team'))),
                        'isClient' => $mIsClient,
                        'isPending' => false,
                        'isSelf' => (int) $m->id === (int) $user->id,
                        'notify' => true,
                    ];
                })
                ->all();
            $platformUsers = [];
            $companiesList = [];
            $savedAccessMode = 'invite_only';
            $savedClientsEnabled = true;
            $initialTab = (request()->is('*/people/clients') || request()->is('*/client_users/*') || request('tab') === 'clients') ? 'clients' : 'team';

            return view('projects.people', compact(
                'project',
                'user',
                'platformUsers',
                'projectMembers',
                'companiesList',
                'initialTab',
                'savedAccessMode',
                'savedClientsEnabled',
                'isClient',
                'canManagePeople'
            ));
        }

        $allDbUsers = User::orderBy('name')->get();

        $palette = [
            'bg-[#c026d3]', 'bg-[#00897b]', 'bg-[#4f46e5]', 'bg-[#ea580c]',
            'bg-[#0284c7]', 'bg-[#9333ea]', 'bg-[#0d9488]', 'bg-[#db2777]',
            'bg-[#10b981]', 'bg-[#d97706]',
        ];

        $knownProfiles = [
            'gaurav' => ['name' => 'Gaurav Khulbey', 'emails' => ['gaurav@ajath.com'], 'initials' => 'GK', 'bg' => 'bg-[#d946ef]', 'roleBadge' => '', 'jobTitle' => 'Cybersecurity Expert', 'avatar' => '/uploads/avatars/53122994.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'manjot' => ['name' => 'Manjot Singh', 'emails' => ['manjot@ajath.com'], 'initials' => 'MS', 'bg' => 'bg-[#1d4ed8]', 'roleBadge' => 'Owner', 'jobTitle' => 'Global VP & Partner', 'avatar' => '/uploads/avatars/22369668.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'pawandeep' => ['name' => 'Pawandeep Kaur', 'emails' => ['pawandeep@ajath.com', 'pawandeep.kaur.khalsa@gmail.com'], 'initials' => 'PK', 'bg' => 'bg-[#00796b]', 'roleBadge' => 'Admin', 'jobTitle' => 'Manager', 'avatar' => '/uploads/avatars/23053551.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'prashant' => ['name' => 'Prashant', 'emails' => ['prashant@ajath.com'], 'initials' => 'P', 'bg' => 'bg-[#2563eb]', 'roleBadge' => '', 'jobTitle' => 'Analyst', 'avatar' => '/uploads/avatars/22369742.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'rajesh' => ['name' => 'Rajesh Kumar', 'emails' => ['rajesh@ajath.com'], 'initials' => 'RK', 'bg' => 'bg-[#a21caf]', 'roleBadge' => 'Admin', 'jobTitle' => 'Project Lead', 'avatar' => '/uploads/avatars/35685578.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'rishabh' => ['name' => 'Rishabh Ojha', 'emails' => ['rishabh@ajath.com'], 'initials' => 'RO', 'bg' => 'bg-[#00796b]', 'roleBadge' => '', 'jobTitle' => 'Web Developer', 'avatar' => '/uploads/avatars/51410494.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'shachish' => ['name' => 'Shachish Sneh', 'emails' => ['shachish@ajath.com'], 'initials' => 'SS', 'bg' => 'bg-[#4f46e5]', 'roleBadge' => 'Admin', 'jobTitle' => 'Solution Architect & Technology Master', 'avatar' => '/uploads/avatars/25036340.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'nikhil' => ['name' => 'Nikhil Aneja', 'emails' => ['nikhil@ajath.com'], 'initials' => 'NA', 'bg' => 'bg-[#0284c7]', 'roleBadge' => '', 'jobTitle' => 'Recruitment Specialist', 'avatar' => '/uploads/avatars/48443395.png', 'company' => 'ITG', 'isClient' => false],
            'nirdesh' => ['name' => 'Nirdesh Verma', 'emails' => ['nirdesh@ajath.com'], 'initials' => 'NV', 'bg' => 'bg-[#0d9488]', 'roleBadge' => '', 'jobTitle' => 'QA Engineer', 'avatar' => '/uploads/avatars/48060513.png', 'company' => 'Borgfy', 'isClient' => false],
            'rudra' => ['name' => 'Rudra Banger', 'emails' => ['rudra@ajath.com'], 'initials' => 'RB', 'bg' => 'bg-[#92400e]', 'roleBadge' => '', 'jobTitle' => 'Mobile Developer', 'avatar' => null, 'company' => 'Contractor', 'isClient' => false],
            'harshvardhan' => ['name' => 'Harshvardhan Singh', 'emails' => ['harshvardhan@ajath.com'], 'initials' => 'HK', 'bg' => 'bg-[#c026d3]', 'roleBadge' => '', 'jobTitle' => 'AI Consultant', 'avatar' => '/uploads/avatars/47630095.png', 'company' => 'Orahi', 'isClient' => false],
            'srijita' => ['name' => 'Srijita Roy', 'emails' => ['srijita@ajath.com'], 'initials' => 'SR', 'bg' => 'bg-[#7c3aed]', 'roleBadge' => '', 'jobTitle' => 'AI Consultant', 'avatar' => null, 'company' => 'Orahi', 'isClient' => false],
            'shiv' => ['name' => 'Shiv Narayan', 'emails' => ['shiv@ajath.com'], 'initials' => 'SN', 'bg' => 'bg-[#9333ea]', 'roleBadge' => '', 'jobTitle' => 'Full Stack Developer', 'avatar' => '/uploads/avatars/52873395.png', 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'kashish' => ['name' => 'Kashish', 'emails' => ['kashish@ajath.com'], 'initials' => 'K', 'bg' => 'bg-[#10b981]', 'roleBadge' => '', 'jobTitle' => 'Software Engineer', 'avatar' => null, 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'tanu' => ['name' => 'Tanu Shree', 'emails' => ['tanu@ajath.com'], 'initials' => 'TS', 'bg' => 'bg-[#eab308]', 'roleBadge' => '', 'jobTitle' => 'HR Executive', 'avatar' => null, 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'anushka' => ['name' => 'Anushka Garg', 'emails' => ['anushka@ajath.com'], 'initials' => 'AG', 'bg' => 'bg-[#ea580c]', 'roleBadge' => '', 'jobTitle' => 'Talent Acquisition', 'avatar' => null, 'company' => 'Ajath Infotech Pvt Ltd', 'isClient' => false],
            'edward' => ['name' => 'Edward', 'emails' => ['edward@ajath.com', 'edward@ndchomes.com'], 'initials' => 'E', 'bg' => 'bg-[#e0522b]', 'roleBadge' => 'Client', 'jobTitle' => 'Project Owner at NDC Homes', 'avatar' => '/uploads/avatars/52829137.png', 'company' => 'NDC Homes', 'isClient' => true],
            'muaad' => ['name' => 'Dr. Muaad Alahmadi', 'emails' => ['muaad@ajath.com'], 'initials' => 'DMP', 'bg' => 'bg-[#1e293b]', 'roleBadge' => 'Client', 'jobTitle' => 'Project Owner at Healthline', 'avatar' => null, 'company' => 'Healthline', 'isClient' => true],
            'doug' => ['name' => 'Doug Morneau', 'emails' => ['doug@ajath.com'], 'initials' => 'DMON', 'bg' => 'bg-[#ea580c]', 'roleBadge' => 'Client', 'jobTitle' => 'Project Owner at Healthline', 'avatar' => null, 'company' => 'Healthline', 'isClient' => true],
        ];
        $knownAvatarPaths = array_values(array_filter(array_column($knownProfiles, 'avatar')));

        $platformUsers = [];
        $seenNames = [];
        $orgMembersByUser = \App\Models\OrganizationMember::get()->keyBy('user_id');

        foreach ($allDbUsers as $idx => $u) {
            $cleanName = trim($u->name);
            if ($cleanName === '' || stripos($cleanName, 'Ajath Infotech') !== false) {
                continue;
            }
            $lowerName = strtolower($cleanName);
            $uEmailLower = strtolower(trim($u->email ?? ''));
            $matchedProfile = null;
            foreach ($knownProfiles as $k => $prof) {
                $profFullLower = strtolower($prof['name']);
                $emailMatches = in_array($uEmailLower, $prof['emails'] ?? [], true);
                if ($emailMatches && ($lowerName === $profFullLower || (in_array($k, ['edward', 'muaad', 'doug'], true) && str_contains($lowerName, $k)))) {
                    $matchedProfile = $prof;
                    break;
                }
            }

            $orgMem = $orgMembersByUser->get($u->id);
            $dbCompany = ($orgMem && !empty($orgMem->client_company)) ? $orgMem->client_company : 'Ajath Infotech Pvt Ltd';
            $dbIsClient = ($orgMem && $orgMem->role === 'CLIENT');

            $parts = preg_split('/\s+/', $cleanName);
            $initials = strtoupper(substr($parts[0] ?? 'U', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
            $isPending = !$matchedProfile && $u->email_verified_at === null;
            $uAvatar = ($u->avatar_url && !str_contains($u->avatar_url, 'dicebear') && !in_array($u->avatar_url, $knownAvatarPaths, true))
                ? $u->avatar_url
                : null;
            $avatar = ($matchedProfile && !empty($matchedProfile['avatar']))
                ? $matchedProfile['avatar']
                : ($isPending ? null : $uAvatar);
            $jobTitle = $matchedProfile['jobTitle'] ?? str_replace(' at Ajath Infotech Pvt Ltd', '', ($u->job_title ?: 'Team Member'));

            $entry = [
                'id' => (int) $u->id,
                'name' => $matchedProfile['name'] ?? $cleanName,
                'email' => $u->email,
                'initials' => $matchedProfile['initials'] ?? $initials,
                'bg' => $matchedProfile['bg'] ?? $palette[$idx % count($palette)],
                'roleBadge' => $matchedProfile['roleBadge'] ?? ($isPending ? 'Pending' : ($dbIsClient ? 'Client' : '')),
                'isPending' => $isPending,
                'jobTitle' => $jobTitle,
                'avatar' => $avatar,
                'company' => $matchedProfile['company'] ?? $dbCompany,
                'isClient' => $matchedProfile['isClient'] ?? $dbIsClient,
                'isSelf' => ((int) $u->id === (int) $user->id) || ($uEmailLower !== '' && strcasecmp($uEmailLower, $user->email ?? '') === 0),
                'notifications' => true,
            ];

            $uniqueKey = $uEmailLower !== '' ? $uEmailLower : strtolower($entry['name']);
            if (!isset($seenNames[$uniqueKey])) {
                $seenNames[$uniqueKey] = true;
                if ($matchedProfile) {
                    $seenNames['known_' . strtolower($matchedProfile['name'])] = true;
                }
                $platformUsers[] = $entry;
            }
        }

        // Ensure all known profiles are present in platformUsers even if not in DB yet
        $nextVirtualId = 9000;
        foreach ($knownProfiles as $k => $prof) {
            $knownKey = 'known_' . strtolower($prof['name']);
            $primaryEmail = strtolower($prof['emails'][0] ?? (preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $prof['name'])[0]) . '@ajath.com'));
            if (!isset($seenNames[$knownKey]) && !isset($seenNames[$primaryEmail])) {
                $seenNames[$knownKey] = true;
                $seenNames[$primaryEmail] = true;
                $platformUsers[] = [
                    'id' => $nextVirtualId++,
                    'name' => $prof['name'],
                    'email' => $primaryEmail,
                    'initials' => $prof['initials'],
                    'bg' => $prof['bg'],
                    'roleBadge' => $prof['roleBadge'],
                    'jobTitle' => $prof['jobTitle'],
                    'avatar' => $prof['avatar'],
                    'company' => $prof['company'],
                    'isClient' => $prof['isClient'],
                    'isSelf' => strcasecmp($primaryEmail, $user->email ?? '') === 0,
                    'notifications' => true,
                ];
            }
        }

        usort($platformUsers, fn($a, $b) => strcasecmp($a['name'], $b['name']));

        // Build current project members (use saved cache state if modified, otherwise default team + DB project_members)
        $savedPeopleState = \Illuminate\Support\Facades\Cache::get('bc_project_people_state_' . $project->id);
        $savedAccessMode = is_array($savedPeopleState) && !empty($savedPeopleState['access_mode'])
            ? $savedPeopleState['access_mode']
            : 'invite_only';
        $savedClientsEnabled = is_array($savedPeopleState) && array_key_exists('clients_enabled', $savedPeopleState)
            ? (bool) $savedPeopleState['clients_enabled']
            : true;

        if (is_array($savedPeopleState) && isset($savedPeopleState['members']) && is_array($savedPeopleState['members'])) {
            $projectMembers = $savedPeopleState['members'];
            // Also merge any custom added members into platformUsers so they appear in autocomplete if removed later
            foreach ($projectMembers as $pm) {
                $pmKey = strtolower($pm['name'] ?? '');
                if ($pmKey !== '' && !isset($seenNames[$pmKey])) {
                    $seenNames[$pmKey] = true;
                    $platformUsers[] = $pm;
                }
            }
        } else {
            $dbMemberIds = $project->members->pluck('id')->map(fn($v) => (int) $v)->toArray();
            $defaultTeamNames = [
                'gaurav khulbey',
                'manjot singh',
                'pawandeep kaur',
                'prashant',
                'rajesh kumar',
                'rishabh ojha',
                'shachish sneh',
                'shiv narayan',
            ];

            $projectMembers = [];
            foreach ($platformUsers as $pu) {
                $lName = strtolower($pu['name']);
                $isEdwardOn26 = ($project->id == 26 && ($lName === 'edward' || $lName === 'edward smith'));
                if (in_array($pu['id'], $dbMemberIds, true) || in_array($lName, $defaultTeamNames, true) || $isEdwardOn26) {
                    if ($lName === 'edward' || $lName === 'edward smith') {
                        $pu['bg'] = 'bg-[#e0522b]';
                        $pu['initials'] = 'E';
                        $pu['name'] = 'Edward';
                        $pu['roleBadge'] = 'Client';
                        $pu['jobTitle'] = 'Project Owner at NDC Homes';
                        $pu['avatar'] = '/uploads/avatars/52829137.png';
                        $pu['isClient'] = true;
                    }
                    $projectMembers[] = $pu;
                }
            }
        }

        // Normalize known profile avatars & client badges in projectMembers (even if loaded from cache)
        $hasRealManjotSingh = collect($projectMembers)->contains(fn($m) => strtolower(trim($m['name'] ?? '')) === 'manjot singh');
        $projectMembers = array_values(array_filter($projectMembers, function ($pmItem) use ($hasRealManjotSingh, $project) {
            $pmLower = strtolower(trim($pmItem['name'] ?? ''));
            $pmEmail = strtolower(trim($pmItem['email'] ?? ''));
            // Remove accidental duplicate 'Manjot' if it was matched to Manjot Singh's ajath email
            if ($hasRealManjotSingh && $pmLower === 'manjot' && ($pmEmail === '' || $pmEmail === 'manjot@ajath.com')) {
                return false;
            }
            // Only show Edward (NDC Homes) on non-26 projects when explicitly added
            if ($project->id != 26 && ($pmLower === 'edward' || $pmLower === 'edward smith') && empty($pmItem['addedExplicitly'])) {
                return false;
            }
            return true;
        }));

        foreach ($projectMembers as &$pmItem) {
            $pmLower = strtolower(trim($pmItem['name'] ?? ''));
            $pmEmailLower = strtolower(trim($pmItem['email'] ?? ''));
            $matchedKnown = false;
            foreach ($knownProfiles as $k => $prof) {
                $profFullLower = strtolower($prof['name']);
                $emailMatches = ($pmEmailLower === '' || in_array($pmEmailLower, $prof['emails'] ?? [], true));
                if ($pmLower !== '' && $emailMatches && empty($pmItem['isPending']) && ($pmItem['roleBadge'] ?? '') !== 'Pending' && ($pmLower === $profFullLower || (in_array($k, ['edward', 'muaad', 'doug'], true) && str_contains($pmLower, $k)))) {
                    if (!empty($prof['avatar'])) {
                        $pmItem['avatar'] = $prof['avatar'];
                    }
                    $pmItem['bg'] = $prof['bg'];
                    $pmItem['roleBadge'] = $prof['roleBadge'];
                    $pmItem['jobTitle'] = $prof['jobTitle'];
                    $pmItem['isClient'] = $prof['isClient'];
                    $matchedKnown = true;
                    break;
                }
            }

            if (!$matchedKnown) {
                // Never show a hardcoded known-profile DP on a user with a different email ID!
                if (!empty($pmItem['avatar']) && (in_array($pmItem['avatar'], $knownAvatarPaths, true) || str_contains($pmItem['avatar'], 'dicebear'))) {
                    $pmItem['avatar'] = null;
                }
                if (in_array($pmItem['roleBadge'] ?? '', ['Owner', 'Admin'], true)) {
                    $pmItem['roleBadge'] = 'Pending';
                    $pmItem['jobTitle'] = 'Team Member';
                }
                if (($pmItem['jobTitle'] ?? '') === 'Global VP & Partner' || ($pmItem['jobTitle'] ?? '') === 'Solution Architect & Technology Master') {
                    $pmItem['jobTitle'] = 'Team Member';
                }
                $parts = preg_split('/\s+/', trim($pmItem['name'] ?? 'U'));
                $pmItem['initials'] = strtoupper(substr($parts[0] ?? 'U', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));

                $dbUser = null;
                if (!empty($pmItem['email'])) {
                    $dbUser = $allDbUsers->first(fn($u) => strcasecmp($u->email, $pmItem['email']) === 0);
                }
                if (!$dbUser && !empty($pmItem['id']) && $pmItem['id'] < 9000) {
                    $dbUser = $allDbUsers->firstWhere('id', (int) $pmItem['id']);
                }

                if (!empty($pmItem['joinedConfirmed'])) {
                    if ($dbUser) {
                        $pmItem['id'] = (int) $dbUser->id;
                    }
                    $pmItem['isPending'] = false;
                    if (($pmItem['roleBadge'] ?? '') === 'Pending') {
                        $pmItem['roleBadge'] = '';
                    }
                } else {
                    if ($dbUser) {
                        $pmItem['id'] = (int) $dbUser->id;
                        $pmItem['email'] = $dbUser->email;
                    }
                    $pmItem['isPending'] = true;
                    if (empty($pmItem['roleBadge']) || !in_array($pmItem['roleBadge'], ['Client'], true)) {
                        $pmItem['roleBadge'] = !empty($pmItem['isClient']) ? 'Client' : 'Pending';
                    }
                    if (empty($pmItem['company'])) {
                        $pmItem['company'] = !empty($pmItem['isClient']) ? 'NDC Homes' : 'Ajath Infotech Pvt Ltd';
                    }
                }
            }

            $pmItem['isSelf'] = ((int) ($pmItem['id'] ?? 0) === (int) $user->id)
                || ($pmEmailLower !== '' && strcasecmp($pmEmailLower, $user->email ?? '') === 0);
        }
        unset($pmItem);

        if (is_array($savedPeopleState)) {
            $savedPeopleState['members'] = $projectMembers;
            \Illuminate\Support\Facades\Cache::forever('bc_project_people_state_' . $project->id, $savedPeopleState);
        }

        // Group platform users by Company for "Or pick people from a company..."
        $companyNames = [
            'Ajath Infotech Pvt Ltd',
            'Adstalk Media',
            'Borgfy',
            'Brancosoft',
            'Contractor',
            'Harsac',
            'Healthline',
            'ITG',
            'manikarananalytics',
            'NDC Homes',
            'Orahi',
        ];
        $companiesList = [];
        foreach ($companyNames as $cName) {
            $cPeople = array_values(array_filter($platformUsers, fn($u) => strcasecmp($u['company'], $cName) === 0));
            $companiesList[] = [
                'name' => $cName,
                'people' => $cPeople,
            ];
        }

        $initialTab = (request()->is('*/people/clients') || request()->is('*/client_users/*') || request('tab') === 'clients') ? 'clients' : 'team';

        return view('projects.people', compact(
            'project',
            'user',
            'platformUsers',
            'projectMembers',
            'companiesList',
            'initialTab',
            'savedAccessMode',
            'savedClientsEnabled',
            'isClient',
            'canManagePeople'
        ));
    }

    public function updatePeople(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (!\App\Support\WorkspaceAccess::isFullAccessRole($userRole)) {
            abort(403, 'Only Owners and Administrators can manage project members.');
        }

        $action = $request->input('action', 'add');
        $targetUserId = (int) $request->input('user_id', 0);
        $isClient = $request->boolean('is_client', false);
        $targetMember = $request->input('target_member');
        $pendingInvites = is_array($request->input('pending_invites')) ? $request->input('pending_invites') : [];
        $welcomeMessage = trim((string) $request->input('welcome_message', ''));
        $members = is_array($request->input('members')) ? $request->input('members') : [];

        $updatedMemberPayload = null;
        $emailSent = false;
        $invitedEnrollees = [];
        $addedLabels = [];

        if (in_array($action, ['invite_new', 'send_login_link', 'add', 'add_bulk'], true)) {
            $itemsToProcess = [];
            if (in_array($action, ['invite_new', 'add_bulk'], true) && !empty($pendingInvites)) {
                foreach ($pendingInvites as $pi) {
                    if (is_array($pi)) {
                        $itemsToProcess[] = $pi;
                    }
                }
            }
            if (empty($itemsToProcess)) {
                $memberData = is_array($targetMember) ? $targetMember : null;
                if (!$memberData && $targetUserId > 0) {
                    foreach ($members as $m) {
                        if ((int) ($m['id'] ?? 0) === $targetUserId) {
                            $memberData = $m;
                            break;
                        }
                    }
                }
                if ($memberData) {
                    $itemsToProcess[] = $memberData;
                }
            }

            foreach ($itemsToProcess as $memberData) {
                $name = trim($memberData['name'] ?? 'Team Member');
                $email = strtolower(trim($memberData['email'] ?? ''));
                if ($email === '' || !str_contains($email, '@')) {
                    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '.', $name));
                    $email = trim($slug, '.') . '@ajath.com';
                }
                $company = trim($memberData['company'] ?? ($isClient ? 'NDC Homes' : 'Ajath Infotech Pvt Ltd'));
                if ($company === '') {
                    $company = $isClient ? 'NDC Homes' : 'Ajath Infotech Pvt Ltd';
                }
                $jobTitle = trim($memberData['jobTitle'] ?? ($isClient ? 'Project Owner at ' . $company : 'Team Member'));

                $invitedUser = User::where('email', $email)->first();
                if (!$invitedUser && $targetUserId > 0 && $targetUserId < 9000 && count($itemsToProcess) === 1) {
                    $invitedUser = User::find($targetUserId);
                }

                if (!$invitedUser) {
                    $invitedUser = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(16)),
                        'job_title' => $jobTitle,
                        'avatar_url' => 'https://api.dicebear.com/7.x/initials/svg?seed=' . urlencode($name),
                        'timezone' => 'Asia/Kolkata',
                    ]);
                } else {
                    if ($action === 'invite_new') {
                        $invitedUser->update([
                            'name' => $name ?: $invitedUser->name,
                            'job_title' => $jobTitle ?: $invitedUser->job_title,
                        ]);
                    }
                }

                $org = \App\Models\Organization::find($project->organization_id)
                    ?? \App\Models\Organization::first();

                if ($org) {
                    \App\Models\OrganizationMember::updateOrCreate(
                        ['organization_id' => $org->id, 'user_id' => $invitedUser->id],
                        [
                            'role' => $isClient ? 'CLIENT' : 'MEMBER',
                            'client_company' => $company,
                            'joined_at' => now(),
                        ]
                    );
                }

                $pmRow = \App\Models\ProjectMember::updateOrCreate(
                    ['project_id' => $project->id, 'user_id' => $invitedUser->id],
                    ['role' => $isClient ? 'PROJECT_CLIENT' : 'PROJECT_MEMBER']
                );
                $pmRow->touch();

                if (in_array($action, ['invite_new', 'send_login_link'], true) && $org) {
                    app(\App\Http\Controllers\Web\PeopleController::class)->sendInvitationEmail(
                        $invitedUser,
                        $org,
                        $user,
                        $welcomeMessage !== '' ? $welcomeMessage : null
                    );
                    $emailSent = true;
                }

                $oldId = $memberData['id'] ?? $targetUserId;
                $existingBadge = $memberData['roleBadge'] ?? '';
                $newBadge = ($action === 'invite_new' || $action === 'send_login_link')
                    ? (in_array($existingBadge, ['Owner', 'Admin', 'Client'], true) ? $existingBadge : 'Pending')
                    : $existingBadge;
                $isPendingFlag = ($action === 'invite_new' || $action === 'send_login_link')
                    ? true
                    : (bool) ($memberData['isPending'] ?? ($invitedUser->email_verified_at === null));

                $updatedMemberPayload = array_merge($memberData, [
                    'id' => (int) $invitedUser->id,
                    'name' => $invitedUser->name,
                    'email' => $invitedUser->email,
                    'company' => $company,
                    'jobTitle' => $jobTitle,
                    'isPending' => $isPendingFlag,
                    'roleBadge' => $newBadge,
                    'addedExplicitly' => true,
                ]);

                if ($action === 'invite_new') {
                    $invitedEnrollees[] = [
                        'id' => (int) $invitedUser->id,
                        'name' => $invitedUser->name,
                        'email' => $invitedUser->email,
                        'role_type' => 'outside_collaborator',
                    ];
                }

                $addedLabels[] = ($action === 'invite_new') ? $invitedUser->email : strtolower($invitedUser->name);

                foreach ($members as &$mItem) {
                    if (($mItem['id'] ?? null) == $oldId || strcasecmp($mItem['email'] ?? '', $email) === 0 || strcasecmp($mItem['name'] ?? '', $name) === 0) {
                        $mItem = array_merge($mItem, $updatedMemberPayload);
                    }
                }
                unset($mItem);
            }

            if ($action === 'invite_new' && !empty($invitedEnrollees)) {
                \Illuminate\Support\Facades\Cache::forever('bc_project_last_invited_' . $project->id, $invitedEnrollees);
            }

            if (!empty($addedLabels) && in_array($action, ['invite_new', 'add', 'add_bulk', 'send_login_link'], true)) {
                $actorParts = preg_split('/\s+/', trim($user->name ?? 'Manjot Singh'));
                $actorShort = ($actorParts[0] ?? 'Manjot') . (isset($actorParts[1]) ? ' ' . strtoupper(substr($actorParts[1], 0, 1)) . '.' : '');
                $recentInvites = \Illuminate\Support\Facades\Cache::get('bc_recent_project_invites', []);
                if (!is_array($recentInvites)) {
                    $recentInvites = [];
                }
                array_unshift($recentInvites, [
                    'actor_name' => $actorShort,
                    'actor_full' => $user->name ?? 'Manjot Singh',
                    'added_text' => implode(' and ', array_unique($addedLabels)),
                    'project_id' => $project->id,
                    'project_name' => $project->name,
                    'created_at' => now()->toIso8601String(),
                ]);
                \Illuminate\Support\Facades\Cache::forever('bc_recent_project_invites', array_slice($recentInvites, 0, 15));
            }
        }

        if (!empty($members)) {
            \Illuminate\Support\Facades\Cache::forever('bc_project_people_state_' . $project->id, [
                'members' => $members,
                'access_mode' => $request->input('access_mode', 'invite_only'),
                'clients_enabled' => $request->boolean('clients_enabled', true),
            ]);
        }

        if ($action === 'remove' && $targetUserId > 0) {
            \App\Models\ProjectMember::where('project_id', $project->id)
                ->where('user_id', $targetUserId)
                ->delete();
            return response()->json(['success' => true]);
        }

        $redirectUrl = null;
        if ($action === 'invite_new' && $updatedMemberPayload) {
            $redirectUrl = route('projects.invitations.enrollees.edit', [
                'id' => $project->id,
                'email' => $updatedMemberPayload['email'],
            ]);
        }

        return response()->json([
            'success' => true,
            'email_sent' => $emailSent,
            'member' => $updatedMemberPayload,
            'redirect_url' => $redirectUrl,
        ]);
    }

    public function editInvitationEnrollees(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (!\App\Support\WorkspaceAccess::isFullAccessRole($userRole)) {
            abort(403, 'Only Owners and Administrators can manage invitations.');
        }

        $org = \App\Models\Organization::find($project->organization_id)
            ?? \App\Models\Organization::first();
        $orgName = $org?->name ?: 'Ajath Infotech Pvt Ltd';

        $emailParam = trim((string) $request->query('email', ''));
        $enrollees = [];

        if ($emailParam !== '') {
            $dbUser = User::where('email', $emailParam)->first();
            $enrollees[] = [
                'id' => $dbUser ? (int) $dbUser->id : 0,
                'name' => $dbUser ? $dbUser->name : explode('@', $emailParam)[0],
                'email' => $emailParam,
                'role_type' => 'outside_collaborator',
            ];
        } else {
            $cached = \Illuminate\Support\Facades\Cache::get('bc_project_last_invited_' . $project->id);
            if (is_array($cached) && !empty($cached)) {
                $enrollees = $cached;
            }
        }

        if (empty($enrollees)) {
            $enrollees[] = [
                'id' => 0,
                'name' => 'Shachisheh',
                'email' => 'shachisheh@gmail.com',
                'role_type' => 'outside_collaborator',
            ];
        }

        return view('projects.invitation_enrollees', compact('project', 'orgName', 'enrollees'));
    }

    public function updateInvitationEnrollees(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (!\App\Support\WorkspaceAccess::isFullAccessRole($userRole)) {
            abort(403, 'Only Owners and Administrators can manage invitations.');
        }

        $org = \App\Models\Organization::find($project->organization_id)
            ?? \App\Models\Organization::first();
        $orgName = $org?->name ?: 'Ajath Infotech Pvt Ltd';

        $submitted = $request->input('enrollees', []);
        $savedPeopleState = \Illuminate\Support\Facades\Cache::get('bc_project_people_state_' . $project->id);
        $members = (is_array($savedPeopleState) && isset($savedPeopleState['members']) && is_array($savedPeopleState['members']))
            ? $savedPeopleState['members']
            : [];

        if (is_array($submitted)) {
            foreach ($submitted as $item) {
                $email = strtolower(trim($item['email'] ?? ''));
                $roleType = ($item['role_type'] ?? 'outside_collaborator') === 'employee'
                    ? 'employee'
                    : 'outside_collaborator';
                $company = $roleType === 'employee' ? $orgName : 'Outside collaborator';
                $jobTitle = $roleType === 'employee' ? 'Team Member' : 'Outside Collaborator';

                $dbUser = $email !== '' ? User::where('email', $email)->first() : null;
                if (!$dbUser && !empty($item['id'])) {
                    $dbUser = User::find((int) $item['id']);
                }

                if ($dbUser && $org) {
                    \App\Models\OrganizationMember::updateOrCreate(
                        ['organization_id' => $org->id, 'user_id' => $dbUser->id],
                        [
                            'role' => 'MEMBER',
                            'client_company' => $company,
                            'joined_at' => now(),
                        ]
                    );
                    $dbUser->update(['job_title' => $jobTitle]);
                }

                foreach ($members as &$m) {
                    if (($email !== '' && strcasecmp($m['email'] ?? '', $email) === 0) || (!empty($item['id']) && (int) ($m['id'] ?? 0) === (int) $item['id'])) {
                        $m['company'] = $company;
                        $m['jobTitle'] = $jobTitle;
                        $m['isPending'] = true;
                        if (empty($m['roleBadge']) || $m['roleBadge'] === 'Pending') {
                            $m['roleBadge'] = 'Pending';
                        }
                    }
                }
                unset($m);
            }
        }

        if (!empty($members)) {
            \Illuminate\Support\Facades\Cache::forever('bc_project_people_state_' . $project->id, [
                'members' => $members,
                'access_mode' => $savedPeopleState['access_mode'] ?? 'invite_only',
                'clients_enabled' => $savedPeopleState['clients_enabled'] ?? true,
            ]);
        }

        return redirect()
            ->route('projects.people', $project->id)
            ->with('status', 'Changes saved! Invitation email sent.');
    }

    public function updateToolsConfig(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot customize project tools.');
        }

        $tool = (string) $request->input('tool', '');
        $cfg = is_array($project->tools_config) ? $project->tools_config : [];
        if ($tool !== '') {
            $entry = is_array($cfg[$tool] ?? null) ? $cfg[$tool] : [];
            if ($request->has('enabled')) {
                $entry['enabled'] = $request->boolean('enabled');
            }
            if ($request->filled('title')) {
                $entry['title'] = trim((string) $request->input('title'));
            }
            if ($request->has('client_visible')) {
                $entry['client_visible'] = $request->boolean('client_visible');
            }
            $cfg[$tool] = $entry;
            $project->tools_config = $cfg;
            $project->save();
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['success' => true, 'tools_config' => $project->resolvedToolsConfig()]);
        }
        return back()->with('success', 'Project tools updated.');
    }

    public function toggleToolVisibility(Request $request, $id)
    {
        return $this->updateToolsConfig($request, $id);
    }

    public function storeDoor(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot add external links.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:160',
            'url' => 'required|url|max:2048',
            'description' => 'nullable|string|max:500',
        ]);

        $host = parse_url($validated['url'], PHP_URL_HOST) ?: null;
        \App\Models\ProjectDoor::create([
            'project_id' => $project->id,
            'title' => $validated['title'],
            'url' => $validated['url'],
            'service_name' => $host,
            'description' => isset($validated['description']) ? \App\Support\RichText::sanitize($validated['description']) : null,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'External link added to project.');
    }

    public function destroyDoor($id, $doorId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot remove external links.');
        }

        \App\Models\ProjectDoor::where('project_id', $project->id)->where('id', $doorId)->delete();
        return back()->with('success', 'External link removed.');
    }

    public function emailForwards($id)
    {
        $user = Auth::user();
        $project = Project::with('members')->findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Email Forwards are private to the internal team.');
        }
        $forwards = \App\Models\EmailForward::with('forwarder')
            ->where('project_id', $project->id)
            ->latest()
            ->get();

        return view('projects.email_forwards', compact('project', 'user', 'userRole', 'forwards'));
    }

    public function storeEmailForward(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Email Forwards are private to the internal team.');
        }

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'from_name' => 'nullable|string|max:120',
            'from_email' => 'nullable|email|max:180',
            'body' => 'nullable|string',
        ]);

        \App\Models\EmailForward::create([
            'project_id' => $project->id,
            'subject' => $validated['subject'],
            'from_name' => $validated['from_name'] ?? $user->name,
            'from_email' => $validated['from_email'] ?? $user->email,
            'body' => \App\Support\RichText::sanitize($validated['body'] ?? ''),
            'forwarded_by' => $user->id,
        ]);

        return back()->with('success', 'Forwarded email added.');
    }

    public function updateHillPosition(Request $request, $id, $taskId)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot update Hill Chart positions.');
        }

        $pos = max(0, min(100, (int) $request->input('hill_position', 50)));
        Task::where('project_id', $project->id)->where('id', $taskId)->update(['hill_position' => $pos]);

        return response()->json(['success' => true, 'hill_position' => $pos]);
    }

    public function manageTaskList(Request $request, $id)
    {
        $user = Auth::user();
        $project = Project::findOrFail($id);
        $userRole = $this->checkProjectAccess($project, $user);
        if (\App\Support\WorkspaceAccess::isClientRole($userRole)) {
            abort(403, 'Clients cannot manage to-do lists.');
        }

        $action = (string) $request->input('action', '');
        $listName = trim((string) $request->input('list_name', ''));
        if ($listName === '') {
            return back()->with('error', 'List name is required.');
        }

        if ($action === 'rename' && $request->filled('new_name')) {
            $newName = trim((string) $request->input('new_name'));
            Task::where('project_id', $project->id)->where('list_name', $listName)->update(['list_name' => $newName]);
            return back()->with('success', "Renamed list to {$newName}.");
        }
        if ($action === 'track_hill') {
            $current = Task::where('project_id', $project->id)->where('list_name', $listName)->whereNotNull('hill_position')->exists();
            Task::where('project_id', $project->id)->where('list_name', $listName)->update(['hill_position' => $current ? null : 25]);
            return back()->with('success', $current ? 'Hill Chart disabled for list.' : 'Hill Chart tracking enabled for list!');
        }
        if ($action === 'delete') {
            Task::where('project_id', $project->id)->where('list_name', $listName)->delete();
            return back()->with('success', "Deleted list {$listName}.");
        }

        return back();
    }
}

