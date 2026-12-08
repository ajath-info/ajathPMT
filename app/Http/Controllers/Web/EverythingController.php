<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Organization;
use App\Models\OrganizationMember;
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

class EverythingController extends Controller
{
    private function context(): array
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::find($orgId) ?? Organization::first();
        $membership = OrganizationMember::where('organization_id', $org?->id)
            ->where('user_id', $user->id)
            ->first();
        $isFullAccess = $membership && in_array($membership->role, ['OWNER', 'ADMIN'], true);

        return [$user, $org, $isFullAccess];
    }

    private function accessibleProjectIds($org, $user, bool $isFullAccess, bool $includeArchived = false)
    {
        $q = Project::where('organization_id', $org->id)->where('status', '!=', 'TRASHED');
        if (!$includeArchived) {
            $q->where('status', 'ACTIVE');
        }
        if (!$isFullAccess) {
            $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
        }
        return $q->pluck('id');
    }

    public function index()
    {
        [$user, $org, $isFullAccess] = $this->context();
        $allIds = $this->accessibleProjectIds($org, $user, $isFullAccess, true);

        $counts = [
            'messages' => Discussion::whereIn('project_id', $allIds)->count(),
            'files' => Document::whereIn('project_id', $allIds)->count(),
            'tasks' => Task::whereIn('project_id', $allIds)->count(),
            'comments' => DiscussionComment::whereHas('discussion', fn($q) => $q->whereIn('project_id', $allIds))->count()
                + TaskComment::whereHas('task', fn($q) => $q->whereIn('project_id', $allIds))->count(),
            'checkins' => Checkin::whereIn('project_id', $allIds)->count(),
            'forwards' => EmailForward::whereIn('project_id', $allIds)->count(),
        ];

        return view('everything.index', compact('user', 'org', 'counts'));
    }

    public function messages(Request $request)
    {
        [$user, $org, $isFullAccess] = $this->context();
        $includeArchived = $request->boolean('archived');
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);

        $messages = Discussion::with(['project', 'author'])
            ->withCount('comments')
            ->whereIn('project_id', $ids)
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

        return view('everything.messages', compact('user', 'org', 'messages', 'projects', 'includeArchived'));
    }

    public function files(Request $request)
    {
        [$user, $org, $isFullAccess] = $this->context();
        $includeArchived = $request->boolean('archived');
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);
        $typeFilter = strtolower((string) $request->query('type', 'all'));

        $query = Document::with(['project', 'author'])
            ->whereIn('project_id', $ids)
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

        return view('everything.files', compact('user', 'org', 'files', 'projects', 'typeFilter', 'includeArchived'));
    }

    public function tasks(Request $request)
    {
        [$user, $org, $isFullAccess] = $this->context();
        $includeArchived = $request->boolean('archived');
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);
        $kind = (string) $request->query('kind', 'all');
        $status = (string) $request->query('status', 'open');

        $tasks = Task::with(['project', 'assignee'])
            ->whereIn('project_id', $ids)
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

        return view('everything.tasks', compact('user', 'org', 'tasks', 'projects', 'kind', 'status', 'includeArchived'));
    }

    public function comments(Request $request)
    {
        [$user, $org, $isFullAccess] = $this->context();
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, true);
        $qTerm = trim((string) $request->query('q', ''));

        $discComments = DiscussionComment::with(['author', 'discussion.project'])
            ->whereHas('discussion', fn($q) => $q->whereIn('project_id', $ids))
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
            ->whereHas('task', fn($q) => $q->whereIn('project_id', $ids))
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

        return view('everything.comments', compact('user', 'org', 'comments', 'qTerm'));
    }

    public function checkins(Request $request)
    {
        [$user, $org, $isFullAccess] = $this->context();
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, true);

        $checkins = Checkin::with(['project', 'answers.user'])
            ->whereIn('project_id', $ids)
            ->latest('created_at')
            ->paginate(40)
            ->withQueryString();

        return view('everything.checkins', compact('user', 'org', 'checkins'));
    }

    public function forwards(Request $request)
    {
        [$user, $org, $isFullAccess] = $this->context();
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, true);

        $forwards = EmailForward::with(['project', 'forwarder'])
            ->whereIn('project_id', $ids)
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('everything.forwards', compact('user', 'org', 'forwards'));
    }

    public function search(Request $request)
    {
        [$user, $org, $isFullAccess] = $this->context();
        $q = trim((string) $request->query('q', ''));
        $includeArchived = $request->boolean('archived', true);
        $ids = $this->accessibleProjectIds($org, $user, $isFullAccess, $includeArchived);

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

            $results['people'] = User::whereHas('organizationMembers', fn($m) => $m->where('organization_id', $org->id))
                ->where(fn($s) => $s->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('job_title', 'like', $like))
                ->orderBy('name')->limit(15)->get();

            $results['messages'] = Discussion::with(['project', 'author'])
                ->whereIn('project_id', $ids)
                ->where(fn($s) => $s->where('title', 'like', $like)->orWhere('content', 'like', $like))
                ->latest('created_at')->limit(20)->get();

            $results['tasks'] = Task::with(['project', 'assignee'])
                ->whereIn('project_id', $ids)
                ->where(fn($s) => $s->where('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('list_name', 'like', $like))
                ->latest('updated_at')->limit(20)->get();

            $results['files'] = Document::with(['project', 'author'])
                ->whereIn('project_id', $ids)
                ->where(fn($s) => $s->where('title', 'like', $like)->orWhere('content', 'like', $like)->orWhere('folder_name', 'like', $like))
                ->latest('created_at')->limit(20)->get();

            $results['chats'] = ChatMessage::with(['project', 'sender'])
                ->where('type', 'project')
                ->whereIn('project_id', $ids)
                ->where('content', 'like', $like)
                ->latest('created_at')->limit(15)->get();

            $results['comments'] = DiscussionComment::with(['author', 'discussion.project'])
                ->whereHas('discussion', fn($d) => $d->whereIn('project_id', $ids))
                ->where('content', 'like', $like)
                ->latest('created_at')->limit(15)->get();
        }

        if ($request->wantsJson()) {
            return response()->json(['query' => $q, 'results' => $results]);
        }

        return view('search.index', compact('user', 'org', 'q', 'includeArchived', 'results'));
    }
}
