<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\Document;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Checkin;
use App\Models\EmailForward;
use App\Models\ChatMessage;
use App\Models\User;
use App\Support\WorkspaceAccess;

class EverythingController extends Controller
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

    private function accessibleProjectIds($org, $user, bool $isFullAccess, bool $includeArchived = false)
    {
        $q = Project::where('organization_id', $org->id)
            ->where('status', '!=', 'TRASHED')
            ->whereNotIn('id', WorkspaceAccess::EXCLUDED_SEED_PROJECT_IDS);
        if (!$includeArchived) {
            $q->where('status', 'ACTIVE');
        }
        if (!$isFullAccess) {
            $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
        }
        return $q->pluck('id');
    }

    private function toolProjectIds($ids, string $toolKey, string $role)
    {
        if (!WorkspaceAccess::isClientRole($role)) {
            return $ids;
        }
        return Project::whereIn('id', $ids)
            ->get()
            ->filter(fn($p) => WorkspaceAccess::canSeeTool($p, $toolKey, $role))
            ->pluck('id');
    }

    public function index()
    {
        [$user, $org, $isFullAccess, $isClient, $role] = $this->context();
        $allIds = $this->accessibleProjectIds($org, $user, $isFullAccess, true);
        $checkinIds = $this->toolProjectIds($allIds, 'checkins', $role);
        $forwardIds = $this->toolProjectIds($allIds, 'email_forwards', $role);
        $cardIds = $this->toolProjectIds($allIds, 'card_table', $role);

        $counts = [
            'messages' => Discussion::whereIn('project_id', $allIds)
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))->count(),
            'files' => Document::whereIn('project_id', $allIds)
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))->count(),
            'tasks' => Task::whereIn('project_id', $allIds)
                ->when($isClient, function ($q) use ($cardIds) {
                    $q->where('is_client_visible', true)->where(function ($sub) use ($cardIds) {
                        $sub->whereNull('list_name')
                            ->orWhere('list_name', 'not like', 'Card Table:%');
                        if ($cardIds->isNotEmpty()) {
                            $sub->orWhereIn('project_id', $cardIds);
                        }
                    });
                })->count(),
            'comments' => DiscussionComment::whereHas('discussion', fn($q) => $q->whereIn('project_id', $allIds)->when($isClient, fn($sq) => $sq->where('is_client_visible', true)))->count()
                + TaskComment::whereHas('task', fn($q) => $q->whereIn('project_id', $allIds)->when($isClient, fn($sq) => $sq->where('is_client_visible', true)))->count(),
            'checkins' => $checkinIds->isEmpty() ? 0 : Checkin::whereIn('project_id', $checkinIds)->count(),
            'forwards' => $forwardIds->isEmpty() ? 0 : EmailForward::whereIn('project_id', $forwardIds)->count(),
        ];

        return view('everything.index', compact('user', 'org', 'counts', 'isClient'));
    }

    public function messages(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $includeArchived = $request->boolean('archived');
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);

        $messages = Discussion::with(['project', 'author'])
            ->withCount('comments')
            ->whereIn('project_id', $ids)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', (int) $request->project_id))
            ->when($request->filled('category'), fn($q) => $q->where('category', $request->category))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . trim((string) $request->q) . '%';
                $q->where(fn($s) => $s->where('title', 'like', $term)->orWhere('content', 'like', $term));
            })
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        $projects = Project::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);

        return view('everything.messages', compact('user', 'org', 'messages', 'projects', 'includeArchived', 'isClient'));
    }

    public function files(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $includeArchived = $request->boolean('archived');
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);
        $typeFilter = strtolower((string) $request->query('type', 'all'));

        $query = Document::with(['project', 'author'])
            ->whereIn('project_id', $ids)
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', (int) $request->project_id))
            ->when($request->filled('q'), fn($q) => $q->where('title', 'like', '%' . trim((string) $request->q) . '%'));

        if ($typeFilter === 'pdf') {
            $query->where('title', 'like', '%.pdf');
        } elseif ($typeFilter === 'image') {
            $query->where(fn($s) => $s->where('title', 'like', '%.jpg')->orWhere('title', 'like', '%.jpeg')->orWhere('title', 'like', '%.png')->orWhere('title', 'like', '%.webp')->orWhere('title', 'like', '%.gif'));
        } elseif ($typeFilter === 'doc') {
            $query->where(fn($s) => $s->where('title', 'like', '%.doc%')->orWhere('title', 'like', '%.txt'));
        } elseif ($typeFilter === 'sheet') {
            $query->where(fn($s) => $s->where('title', 'like', '%.xls%')->orWhere('title', 'like', '%.csv'));
        } elseif ($typeFilter === 'media') {
            $query->where(fn($s) => $s->where('title', 'like', '%.mp4')->orWhere('title', 'like', '%.mov')->orWhere('title', 'like', '%.mp3')->orWhere('title', 'like', '%.m4a')->orWhere('title', 'like', '%.amr'));
        }

        $files = $query->latest('created_at')->paginate(36)->withQueryString();
        $projects = Project::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);

        return view('everything.files', compact('user', 'org', 'files', 'projects', 'typeFilter', 'includeArchived', 'isClient'));
    }

    public function tasks(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient, $role] = $this->context();
        $includeArchived = $request->boolean('archived');
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);
        $cardIds = $this->toolProjectIds($ids, 'card_table', $role);
        $kind = (string) $request->query('kind', 'all');
        $status = (string) $request->query('status', 'open');

        $tasks = Task::with(['project', 'assignee'])
            ->whereIn('project_id', $ids)
            ->when($isClient, function ($q) use ($cardIds) {
                $q->where('is_client_visible', true)->where(function ($sub) use ($cardIds) {
                    $sub->whereNull('list_name')
                        ->orWhere('list_name', 'not like', 'Card Table:%');
                    if ($cardIds->isNotEmpty()) {
                        $sub->orWhereIn('project_id', $cardIds);
                    }
                });
            })
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', (int) $request->project_id))
            ->when($status === 'open', fn($q) => $q->where('status', '!=', 'DONE'))
            ->when($status === 'done', fn($q) => $q->where('status', 'DONE'))
            ->when($kind === 'cards', fn($q) => $q->where('list_name', 'like', 'Card Table:%'))
            ->when($kind === 'todos', fn($q) => $q->where(fn($s) => $s->whereNull('list_name')->orWhere('list_name', 'not like', 'Card Table:%')))
            ->when($request->filled('q'), fn($q) => $q->where('title', 'like', '%' . trim((string) $request->q) . '%'))
            ->orderByDesc('updated_at')
            ->paginate(40)
            ->withQueryString();

        $projects = Project::whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);

        return view('everything.tasks', compact('user', 'org', 'tasks', 'projects', 'kind', 'status', 'includeArchived', 'isClient'));
    }

    public function comments(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient] = $this->context();
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, true);
        $qTerm = trim((string) $request->query('q', ''));

        $discComments = DiscussionComment::with(['author', 'discussion.project'])
            ->whereHas('discussion', fn($q) => $q->whereIn('project_id', $ids)->when($isClient, fn($sq) => $sq->where('is_client_visible', true)))
            ->when($qTerm !== '', fn($q) => $q->where('content', 'like', "%{$qTerm}%"))
            ->latest('created_at')
            ->limit(60)
            ->get()
            ->map(fn($c) => (object)[
                'kind' => 'Message comment',
                'author' => $c->author->name ?? 'Team Member',
                'project_name' => $c->discussion->project->name ?? 'Project',
                'title' => $c->discussion->title ?? 'Discussion',
                'content' => $c->content,
                'url' => $c->discussion ? route('projects.discussions.show', [$c->discussion->project_id, $c->discussion->id]) : '#',
                'created_at' => $c->created_at,
            ]);

        $taskComments = TaskComment::with(['author', 'task.project'])
            ->whereHas('task', fn($q) => $q->whereIn('project_id', $ids)->when($isClient, fn($sq) => $sq->where('is_client_visible', true)))
            ->when($qTerm !== '', fn($q) => $q->where('content', 'like', "%{$qTerm}%"))
            ->latest('created_at')
            ->limit(60)
            ->get()
            ->map(fn($c) => (object)[
                'kind' => 'To-do comment',
                'author' => $c->author->name ?? 'Team Member',
                'project_name' => $c->task->project->name ?? 'Project',
                'title' => $c->task->title ?? 'Task',
                'content' => $c->content,
                'url' => $c->task ? route('projects.tasks.show', [$c->task->project_id, $c->task->id]) : '#',
                'created_at' => $c->created_at,
            ]);

        $comments = $discComments->concat($taskComments)->sortByDesc('created_at')->values();

        return view('everything.comments', compact('user', 'org', 'comments', 'qTerm', 'isClient'));
    }

    public function checkins(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient, $role] = $this->context();
        $ids = $this->toolProjectIds($this->accessibleProjectIds($org, $user, $isFullAccess, true), 'checkins', $role);
        if ($isClient && $ids->isEmpty()) {
            abort(403, 'Automatic Check-ins are not shared with clients.');
        }

        $checkins = Checkin::with(['project', 'answers.user'])
            ->whereIn('project_id', $ids)
            ->latest('created_at')
            ->paginate(40)
            ->withQueryString();

        return view('everything.checkins', compact('user', 'org', 'checkins', 'isClient'));
    }

    public function forwards(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient, $role] = $this->context();
        if ($isClient) {
            abort(403, 'Email Forwards are internal to the team.');
        }
        $ids = $this->toolProjectIds($this->accessibleProjectIds($org, $user, $isFullAccess, true), 'email_forwards', $role);

        $forwards = EmailForward::with(['project', 'forwarder'])
            ->whereIn('project_id', $ids)
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('everything.forwards', compact('user', 'org', 'forwards', 'isClient'));
    }

    public function search(Request $request)
    {
        [$user, $org, $isFullAccess, $isClient, $role] = $this->context();
        $q = trim((string) $request->query('q', ''));
        $includeArchived = $request->boolean('archived', true);
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);
        $campfireIds = $this->toolProjectIds($ids, 'campfire', $role);

        $results = [
            'projects' => collect(),
            'people' => collect(),
            'messages' => collect(),
            'tasks' => collect(),
            'files' => collect(),
            'chats' => collect(),
            'comments' => collect(),
        ];

        if ($q !== '') {
            $like = '%' . $q . '%';
            $results['projects'] = Project::whereIn('id', $ids)
                ->where(fn($s) => $s->where('name', 'like', $like)->orWhere('description', 'like', $like)->orWhere('client_subtitle', 'like', $like))
                ->orderBy('name')->limit(15)->get();

            $visiblePeopleIds = WorkspaceAccess::visibleUserIds($org->id, $user, true);
            $results['people'] = User::whereIn('id', $visiblePeopleIds ?: [0])
                ->where(function ($s) use ($like, $isFullAccess) {
                    $s->where('name', 'like', $like)->orWhere('job_title', 'like', $like);
                    if ($isFullAccess) {
                        $s->orWhere('email', 'like', $like);
                    }
                })
                ->orderBy('name')->limit(15)
                ->get($isFullAccess ? ['*'] : ['id', 'name', 'slug', 'avatar_url', 'job_title', 'email_verified_at']);
            if (!$isFullAccess) {
                $results['people'] = WorkspaceAccess::dedupePeople($results['people']);
            }

            $results['messages'] = Discussion::with(['project', 'author'])
                ->whereIn('project_id', $ids)
                ->when($isClient, fn($s) => $s->where('is_client_visible', true))
                ->where(fn($s) => $s->where('title', 'like', $like)->orWhere('content', 'like', $like))
                ->latest('created_at')->limit(20)->get();

            $results['tasks'] = Task::with(['project', 'assignee'])
                ->whereIn('project_id', $ids)
                ->when($isClient, fn($s) => $s->where('is_client_visible', true))
                ->where(fn($s) => $s->where('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('list_name', 'like', $like))
                ->latest('updated_at')->limit(20)->get();

            $results['files'] = Document::with(['project', 'author'])
                ->whereIn('project_id', $ids)
                ->when($isClient, fn($s) => $s->where('is_client_visible', true))
                ->where(fn($s) => $s->where('title', 'like', $like)->orWhere('content', 'like', $like)->orWhere('folder_name', 'like', $like))
                ->latest('created_at')->limit(20)->get();

            $results['chats'] = $campfireIds->isEmpty()
                ? collect()
                : ChatMessage::with(['project', 'sender'])
                    ->where('type', 'project')
                    ->whereIn('project_id', $campfireIds)
                    ->where('content', 'like', $like)
                    ->latest('created_at')->limit(15)->get();

            $results['comments'] = DiscussionComment::with(['author', 'discussion.project'])
                ->whereHas('discussion', fn($d) => $d->whereIn('project_id', $ids)->when($isClient, fn($s) => $s->where('is_client_visible', true)))
                ->where('content', 'like', $like)
                ->latest('created_at')->limit(15)->get();
        }

        if ($request->wantsJson()) {
            return response()->json(['query' => $q, 'results' => $results]);
        }

        return view('search.index', compact('user', 'org', 'q', 'includeArchived', 'results', 'isClient', 'isFullAccess'));
    }
}
