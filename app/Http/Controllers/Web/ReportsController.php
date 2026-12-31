<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\WorkspaceAccess;
use Carbon\Carbon;

class ReportsController extends Controller
{
    private function context(): array
    {
        $user = Auth::user();
        $orgId = WorkspaceAccess::activeOrgId($user);
        $org = Organization::find($orgId) ?? Organization::first();
        $role = WorkspaceAccess::orgRole($user, $org?->id);
        $isFullAccess = WorkspaceAccess::isFullAccessRole($role);
        $isClient = WorkspaceAccess::isClientRole($role);

        return [$user, $org, $isFullAccess, $isClient, $role];
    }

    private function accessibleProjectsQuery($org, $user, bool $isFullAccess, bool $activeOnly = true)
    {
        $q = Project::where('organization_id', $org->id)
            ->where('status', '!=', 'TRASHED')
            ->whereNotIn('id', WorkspaceAccess::EXCLUDED_SEED_PROJECT_IDS);
        if ($activeOnly) {
            $q->where('status', 'ACTIVE');
        }
        if (!$isFullAccess) {
            $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
        }
        return $q;
    }

    private function activeOrgPeople($org, $user, bool $isFullAccess)
    {
        $ids = WorkspaceAccess::visibleUserIds($org->id, $user, true);
        $columns = $isFullAccess ? ['*'] : ['id', 'name', 'avatar_url', 'job_title', 'timezone', 'email_verified_at'];

        $people = User::whereIn('id', $ids ?: [0])
            ->orderBy('name')
            ->get($columns);

        return $isFullAccess ? $people : WorkspaceAccess::dedupePeople($people);
    }

    public function index()
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');
        $today = Carbon::today('Asia/Kolkata')->toDateString();

        $taskScope = fn($q) => $q->whereIn('project_id', $projectIds)->when($isClient, fn($sq) => $sq->where('is_client_visible', true));

        $stats = [
            'active_projects' => $projectIds->count(),
            'overdue' => $taskScope(Task::query())->where('status', '!=', 'DONE')->whereNotNull('due_date')->whereDate('due_date', '<', $today)->count(),
            'upcoming' => $taskScope(Task::query())->where('status', '!=', 'DONE')->whereNotNull('due_date')->whereDate('due_date', '>=', $today)->count(),
            'unassigned' => $taskScope(Task::query())->where('status', '!=', 'DONE')->whereNull('assigned_to')->count(),
            'completed_30d' => $taskScope(Task::query())->where('status', 'DONE')->where('updated_at', '>=', now()->subDays(30))->count(),
            'hill_lists' => $isClient ? 0 : $taskScope(Task::query())->whereNotNull('hill_position')->distinct('list_name')->count('list_name'),
        ];

        $people = $this->activeOrgPeople($org, $user, $isFullAccess);

        return view('reports.index', compact('user', 'org', 'stats', 'people', 'isClient', 'isFullAccess'));
    }

    public function lineup()
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $projects = $this->accessibleProjectsQuery($org, $user, $isFullAccess)
            ->withCount([
                'tasks' => fn($q) => $q->when($isClient, fn($sq) => $sq->where('is_client_visible', true)),
                'tasks as completed_tasks_count' => fn($q) => $q->where('status', 'DONE')->when($isClient, fn($sq) => $sq->where('is_client_visible', true)),
            ])
            ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END, start_date ASC, name ASC')
            ->get();

        $windowStart = Carbon::today('Asia/Kolkata')->subDays(21);
        $windowEnd = Carbon::today('Asia/Kolkata')->addDays(69);
        $totalDays = max(1, $windowStart->diffInDays($windowEnd));
        $todayPercent = round(($windowStart->diffInDays(Carbon::today('Asia/Kolkata')) / $totalDays) * 100, 2);

        return view('reports.lineup', compact('user', 'org', 'projects', 'windowStart', 'windowEnd', 'totalDays', 'todayPercent', 'isClient'));
    }

    public function updateLineupDates(Request $request, $projectId)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        if ($isClient) {
            abort(403, 'Clients cannot edit project Lineup dates.');
        }
        $project = $this->accessibleProjectsQuery($org, $user, $isFullAccess, false)->findOrFail($projectId);

        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);
        $project->update([
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ]);

        return back()->with('success', "Updated Lineup dates for {$project->name}.");
    }

    public function gauges()
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        if ($isClient) {
            abort(403, 'Project gauges are private to the internal team.');
        }
        $projects = $this->accessibleProjectsQuery($org, $user, $isFullAccess)
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn($q) => $q->where('status', 'DONE'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function ($p) {
                $needles = Cache::get("project_gauge_needles_{$p->id}", []);
                $latestNeedle = is_array($needles) && !empty($needles) ? $needles[0] : null;
                $taskPct = $p->tasks_count > 0 ? (int) round(($p->completed_tasks_count / $p->tasks_count) * 100) : 0;
                $p->gauge_percent = $latestNeedle ? (int) ($latestNeedle['percent'] ?? $taskPct) : $taskPct;
                $p->gauge_status = $latestNeedle['status'] ?? ($taskPct >= 75 ? 'on_track' : ($taskPct > 0 ? 'on_track' : 'not_started'));
                $p->gauge_note = $latestNeedle['notes'] ?? '';
                $p->gauge_author = $latestNeedle['author'] ?? null;
                $p->gauge_updated = $latestNeedle['created_at'] ?? ($p->updated_at ? $p->updated_at->diffForHumans() : null);
                return $p;
            });

        return view('reports.gauges', compact('user', 'org', 'projects'));
    }

    public function hillChart()
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        if ($isClient) {
            abort(403, 'Hill Charts are private to the internal team.');
        }
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');

        $hillTasks = Task::with('project')
            ->whereIn('project_id', $projectIds)
            ->whereNotNull('hill_position')
            ->orderBy('project_id')
            ->orderBy('list_name')
            ->get();

        $byProject = $hillTasks->groupBy('project_id')->map(function ($tasks) {
            $project = $tasks->first()->project;
            $lists = $tasks->groupBy(fn($t) => $t->list_name ?: 'To-dos')->map(function ($group, $listName) {
                return (object)[
                    'list_name' => $listName,
                    'position' => (int) round($group->avg('hill_position')),
                    'first_task_id' => $group->first()->id,
                    'open_count' => $group->where('status', '!=', 'DONE')->count(),
                    'done_count' => $group->where('status', 'DONE')->count(),
                ];
            })->values();
            return (object)['project' => $project, 'lists' => $lists];
        })->values();

        return view('reports.hill_chart', compact('user', 'org', 'byProject'));
    }

    public function upcoming(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');
        $allowedPeopleIds = WorkspaceAccess::visibleUserIds($org->id, $user, true);
        $today = Carbon::today('Asia/Kolkata');

        $personFilter = $request->filled('person_id') ? (int) $request->person_id : null;
        if ($personFilter && !$isFullAccess && !in_array($personFilter, $allowedPeopleIds, true)) {
            $personFilter = -1;
        }

        $tasks = Task::with(['project', 'assignee'])
            ->whereIn('project_id', $projectIds)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('status', '!=', 'DONE')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $today->toDateString())
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', (int) $request->project_id))
            ->when($personFilter !== null, fn($q) => $q->where('assigned_to', $personFilter))
            ->orderBy('due_date')
            ->limit(250)
            ->get();

        $buckets = [
            'Today' => collect(),
            'Tomorrow' => collect(),
            'This Week' => collect(),
            'Next Week' => collect(),
            'Later' => collect(),
        ];

        $endOfWeek = $today->copy()->endOfWeek();
        $endOfNextWeek = $today->copy()->addWeek()->endOfWeek();

        foreach ($tasks as $t) {
            $d = Carbon::parse($t->due_date, 'Asia/Kolkata')->startOfDay();
            if ($d->isSameDay($today)) {
                $buckets['Today']->push($t);
            } elseif ($d->isSameDay($today->copy()->addDay())) {
                $buckets['Tomorrow']->push($t);
            } elseif ($d->lte($endOfWeek)) {
                $buckets['This Week']->push($t);
            } elseif ($d->lte($endOfNextWeek)) {
                $buckets['Next Week']->push($t);
            } else {
                $buckets['Later']->push($t);
            }
        }

        $projects = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->orderBy('name')->get(['id', 'name']);
        $people = $this->activeOrgPeople($org, $user, $isFullAccess);

        return view('reports.upcoming', compact('user', 'org', 'buckets', 'projects', 'people', 'isClient', 'isFullAccess'));
    }

    public function overdue(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');
        $allowedPeopleIds = WorkspaceAccess::visibleUserIds($org->id, $user, true);
        $today = Carbon::today('Asia/Kolkata')->toDateString();

        $personFilter = $request->filled('person_id') ? (int) $request->person_id : null;
        if ($personFilter && !$isFullAccess && !in_array($personFilter, $allowedPeopleIds, true)) {
            $personFilter = -1;
        }

        $tasks = Task::with(['project', 'assignee'])
            ->whereIn('project_id', $projectIds)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('status', '!=', 'DONE')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', (int) $request->project_id))
            ->when($personFilter !== null, fn($q) => $q->where('assigned_to', $personFilter))
            ->orderBy('due_date')
            ->limit(250)
            ->get();

        $projects = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->orderBy('name')->get(['id', 'name']);
        $people = $this->activeOrgPeople($org, $user, $isFullAccess);

        return view('reports.overdue', compact('user', 'org', 'tasks', 'projects', 'people', 'isClient', 'isFullAccess'));
    }

    public function unassigned(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');

        $tasks = Task::with('project')
            ->whereIn('project_id', $projectIds)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('status', '!=', 'DONE')
            ->whereNull('assigned_to')
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', (int) $request->project_id))
            ->orderByDesc('created_at')
            ->limit(250)
            ->get();

        $projects = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->orderBy('name')->get(['id', 'name']);
        $people = $this->activeOrgPeople($org, $user, $isFullAccess);

        return view('reports.unassigned', compact('user', 'org', 'tasks', 'projects', 'people', 'isClient', 'isFullAccess'));
    }

    public function assignUnassigned(Request $request, $taskId)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        if ($isClient) {
            abort(403, 'Clients cannot reassign tasks.');
        }
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');
        $task = Task::whereIn('project_id', $projectIds)->findOrFail($taskId);

        $validated = $request->validate(['assigned_to' => 'required|exists:users,id']);
        $task->update(['assigned_to' => (int) $validated['assigned_to']]);

        return back()->with('success', "Assigned '{$task->title}'.");
    }

    public function todosProgress(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $days = in_array((int) $request->query('days', 30), [7, 30, 90, 365], true) ? (int) $request->query('days', 30) : 30;
        $since = now()->subDays($days);
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');

        $addedTasks = Task::with(['project', 'creator'])
            ->whereIn('project_id', $projectIds)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('created_at', '>=', $since)
            ->latest('created_at')
            ->limit(150)
            ->get();

        $completedTasks = Task::with(['project', 'completer', 'assignee'])
            ->whereIn('project_id', $projectIds)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('status', 'DONE')
            ->where('updated_at', '>=', $since)
            ->latest('updated_at')
            ->limit(150)
            ->get();

        $addedCount = Task::whereIn('project_id', $projectIds)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('created_at', '>=', $since)->count();
        $completedCount = Task::whereIn('project_id', $projectIds)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('status', 'DONE')->where('updated_at', '>=', $since)->count();

        return view('reports.todos_progress', compact('user', 'org', 'days', 'addedTasks', 'completedTasks', 'addedCount', 'completedCount', 'isClient'));
    }

    public function assignments(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $people = $this->activeOrgPeople($org, $user, $isFullAccess);
        $allowedIds = $people->pluck('id')->map(fn($v) => (int) $v)->all();

        $selectedPersonId = $request->query('person_id') ? (int) $request->query('person_id') : null;
        if ($selectedPersonId && !$isFullAccess && !in_array($selectedPersonId, $allowedIds, true)) {
            abort(403, 'You can only view assignments for people on your shared projects.');
        }

        $selectedPerson = $selectedPersonId ? User::find($selectedPersonId, $isFullAccess ? ['*'] : ['id', 'name', 'avatar_url', 'job_title']) : null;
        $projectIds = $this->accessibleProjectsQuery($org, $user, $isFullAccess)->pluck('id');

        $tasks = collect();
        if ($selectedPerson) {
            $tasks = Task::with('project')
                ->whereIn('project_id', $projectIds)
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))
                ->where('assigned_to', $selectedPerson->id)
                ->where('status', '!=', 'DONE')
                ->orderBy('due_date')
                ->get();
        }

        return view('reports.assignments', compact('user', 'org', 'people', 'selectedPerson', 'tasks', 'isClient', 'isFullAccess'));
    }

    public function activity(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $people = $this->activeOrgPeople($org, $user, $isFullAccess);
        if ($request->filled('person_id')) {
            $pid = (int) $request->query('person_id');
            if (!$isFullAccess && !in_array($pid, $people->pluck('id')->map(fn($v) => (int) $v)->all(), true)) {
                abort(403, 'You can only view activity for people on your shared projects.');
            }
            return redirect()->route('my.activity', ['user_id' => $pid]);
        }
        return view('reports.activity', compact('user', 'org', 'people', 'isClient', 'isFullAccess'));
    }

    public function daylight()
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        if ($isClient) {
            abort(403, 'Team timezone directory is restricted to internal team members.');
        }
        $visibleIds = $isFullAccess ? null : WorkspaceAccess::visibleUserIds($org->id, $user, true);
        $membersQuery = OrganizationMember::with('user')
            ->where('organization_id', $org->id)
            ->where(fn($q) => $q->whereNull('is_active')->orWhere('is_active', true));

        if (!$isFullAccess) {
            $membersQuery->whereIn('user_id', $visibleIds ?: [0])
                ->whereIn('role', ['OWNER', 'ADMIN', 'MEMBER'])
                ->where(fn($q) => $q->whereNull('is_outside_collaborator')->orWhere('is_outside_collaborator', false));
        }

        $memberRows = $membersQuery->get()->filter(fn($m) => $m->user);
        if (!$isFullAccess) {
            $memberRows = $memberRows
                ->sortBy(fn($m) => (int) $m->user_id)
                ->unique(fn($m) => strtolower(trim((string) ($m->user->name ?? ''))))
                ->values();
        }

        $members = $memberRows
            ->map(function ($m) use ($isFullAccess) {
                $u = $m->user;
                $tz = $u->timezone ?: 'Asia/Kolkata';
                try {
                    $localNow = Carbon::now($tz);
                } catch (\Throwable $e) {
                    $tz = 'Asia/Kolkata';
                    $localNow = Carbon::now($tz);
                }
                $hour = (int) $localNow->format('G');
                $isWorkHours = $hour >= 9 && $hour < 18;
                return (object)[
                    'user' => $u,
                    'company' => $isFullAccess ? ($m->client_company ?: 'Team') : 'Team',
                    'role' => $m->role,
                    'timezone' => $tz,
                    'local_time' => $localNow->format('g:ia T'),
                    'hour' => $hour,
                    'minute' => (int) $localNow->format('i'),
                    'is_work_hours' => $isWorkHours,
                ];
            })
            ->sortBy(fn($r) => strtolower($r->user->name))
            ->values();

        return view('reports.daylight', compact('user', 'org', 'members'));
    }
}
