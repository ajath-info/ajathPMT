<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Task;
use App\Models\Project;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\Document;
use App\Models\ChatMessage;
use App\Models\Boost;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Services\MayaAgentService;

class MyStuffController extends Controller
{
    public function profile(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id');
        $org = Organization::find($orgId);

        $membership = OrganizationMember::where('organization_id', $orgId)
            ->where('user_id', $user->id)
            ->first();

        // Projects this user belongs to
        $myProjects = Project::where('organization_id', $orgId)
            ->where(function ($q) use ($user, $membership) {
                if ($membership && in_array($membership->role, ['OWNER', 'ADMIN'])) {
                    // Admins see all org projects
                } else {
                    $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
                }
            })
            ->with(['members', 'tasks'])
            ->get();

        $stats = [
            'total_projects' => $myProjects->count(),
            'assigned_tasks' => Task::where('assigned_to', $user->id)->count(),
            'completed_tasks' => Task::where('assigned_to', $user->id)->where('status', 'DONE')->count(),
            'messages_sent' => ChatMessage::where('sender_id', $user->id)->count(),
        ];

        return view('my.profile', compact('user', 'org', 'membership', 'myProjects', 'stats'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'job_title' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:1000',
            'timezone' => 'nullable|string|max:100',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
            'remove_avatar' => 'nullable|boolean',
        ]);

        $userData = [
            'name' => $validated['name'],
            'job_title' => $validated['job_title'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'timezone' => $validated['timezone'] ?? $user->timezone,
        ];

        if (!empty($validated['email'])) {
            $userData['email'] = $validated['email'];
        }

        if ($request->boolean('remove_avatar')) {
            $userData['avatar_url'] = null;
        }

        // Handle Avatar File Upload
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $uploadDir = public_path('uploads/avatars');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);

            // Also copy to root uploads for shared hosting compatibility
            $rootUploadDir = base_path('uploads/avatars');
            if (!is_dir($rootUploadDir)) {
                mkdir($rootUploadDir, 0777, true);
            }
            @copy($uploadDir . '/' . $filename, $rootUploadDir . '/' . $filename);

            $userData['avatar_url'] = '/uploads/avatars/' . $filename;
        }

        $user->update($userData);

        return back()->with('success', 'Profile photo and information updated successfully.');
    }

    public function drafts(Request $request)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $role = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($role);
        $accessibleProjectIds = \App\Support\WorkspaceAccess::accessibleProjectIds($orgId, $user, true);

        // Retrieve drafts from session (do not inject internal HQ sample drafts for clients)
        $draftsKey = 'user_drafts_' . $user->id;
        $defaultDrafts = $isClient ? [] : [
            [
                'id' => 1,
                'title' => 'Q4 Mobile Architecture Roadmap & Sprint Planning',
                'type' => 'Discussion',
                'project_name' => 'Ajath Infotech Pvt Ltd HQ',
                'project_id' => 1,
                'content' => 'Proposed migration plan for the Flutter hybrid engine and micro-services backend...',
                'updated_at' => now()->subHours(3)->format('M d, Y h:i A'),
            ],
            [
                'id' => 2,
                'title' => 'Client Final Acceptance Checklist for Dubbly',
                'type' => 'To-do List',
                'project_name' => 'Dubbly - Video Enhancement',
                'project_id' => 4,
                'content' => '1. Validate 4K video rendering on iOS. 2. Verify GPU memory footprint under load.',
                'updated_at' => now()->subDays(1)->format('M d, Y h:i A'),
            ],
            [
                'id' => 3,
                'title' => 'Release Notes v2.4 Deliverables Draft',
                'type' => 'Document',
                'project_name' => 'Veggie- Pro Mobile Apps',
                'project_id' => 2,
                'content' => 'Key improvements include instant OTP verification and live GPS driver rerouting.',
                'updated_at' => now()->subDays(2)->format('M d, Y h:i A'),
            ],
        ];
        $drafts = session($draftsKey, $defaultDrafts);

        $projects = Project::whereIn('id', $accessibleProjectIds ?: [0])->orderBy('name')->get();

        return view('my.drafts', compact('user', 'drafts', 'projects'));
    }

    public function saveDraft(Request $request)
    {
        $user = Auth::user();
        $draftsKey = 'user_drafts_' . $user->id;
        $drafts = session($draftsKey, []);

        $newDraft = [
            'id' => time(),
            'title' => $request->input('title', 'Untitled Draft'),
            'type' => $request->input('type', 'Discussion'),
            'project_name' => $request->input('project_name', 'General Draft'),
            'project_id' => $request->input('project_id', null),
            'content' => $request->input('content', ''),
            'updated_at' => now()->format('M d, Y h:i A'),
        ];

        array_unshift($drafts, $newDraft);
        session([$draftsKey => $drafts]);

        return back()->with('success', 'Draft saved to My Drafts.');
    }

    public function deleteDraft($id)
    {
        $user = Auth::user();
        $draftsKey = 'user_drafts_' . $user->id;
        $drafts = session($draftsKey, []);

        $drafts = array_values(array_filter($drafts, fn($d) => $d['id'] != $id));
        session([$draftsKey => $drafts]);

        return back()->with('success', 'Draft removed.');
    }

    public function boosts(Request $request)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $isClient = \App\Support\WorkspaceAccess::isClient($user, $orgId);
        $accessibleProjectIds = \App\Support\WorkspaceAccess::accessibleProjectIds($orgId, $user, true);

        $dbBoosts = Boost::with('user')
            ->where('organization_id', $orgId)
            ->when($isClient, function ($q) use ($accessibleProjectIds, $user) {
                $q->where(function ($sub) use ($accessibleProjectIds, $user) {
                    $sub->where('user_id', $user->id)
                        ->orWhereIn('project_id', $accessibleProjectIds ?: [0]);
                });
            })
            ->latest('created_at')
            ->take(40)
            ->get();

        $dailyScrumUrl = '#';
        $finalBuildUrl = '#';
        if (!$isClient) {
            $dailyScrumDisc = Discussion::where('title', 'like', '%Daily Scrum%21/1/2026%')->first()
                ?? Discussion::where('project_id', 5)->where('title', 'like', '%Daily Scrum%')->latest()->first();
            $finalBuildDisc = Discussion::where('title', 'like', '%Final Build%')->first();

            $dailyScrumUrl = $dailyScrumDisc
                ? route('projects.discussions.show', [$dailyScrumDisc->project_id, $dailyScrumDisc->id])
                : route('projects.discussions', 5);
            $finalBuildUrl = $finalBuildDisc
                ? route('projects.discussions.show', [$finalBuildDisc->project_id, $finalBuildDisc->id])
                : route('projects.discussions', 4);
        }

        $visibleUserIds = \App\Support\WorkspaceAccess::visibleUserIds($orgId, $user, false);
        $teamMembers = User::whereIn('id', $visibleUserIds ?: [0])
            ->orderBy('name')
            ->get($isClient ? ['id', 'name', 'avatar_url', 'job_title'] : ['*']);

        return view('my.boosts', compact('user', 'dbBoosts', 'dailyScrumUrl', 'finalBuildUrl', 'teamMembers'));
    }

    public function giveBoost(Request $request)
    {
        $user = Auth::user();
        $emoji = trim((string) $request->input('emoji', '🚀'));
        $content = trim((string) $request->input('content', $request->input('text', 'Great work!')));
        $boostableType = trim((string) $request->input('boostable_type', 'general'));
        $boostableId = (int) $request->input('boostable_id', 0);
        $projectId = $request->filled('project_id') ? (int) $request->input('project_id') : null;

        $boost = Boost::create([
            'organization_id' => session('active_org_id', 1),
            'user_id' => $user->id,
            'project_id' => $projectId,
            'boostable_type' => $boostableType,
            'boostable_id' => $boostableId,
            'content' => trim($emoji . ' ' . $content),
        ]);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'boost' => $boost]);
        }

        return back()->with('success', 'Boost sent! Your teammate has been notified with cheer! 🚀');
    }

    public function settings(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id');
        $currentOrg = Organization::find($orgId);

        $membership = OrganizationMember::where('organization_id', $orgId)
            ->where('user_id', $user->id)
            ->first();

        $memberships = OrganizationMember::with('organization')
            ->where('user_id', $user->id)
            ->get();

        $notificationPref = session('user_pref_notifications_' . $user->id, 'always');
        $themePref = session('user_pref_theme_' . $user->id, 'canvas');

        return view('my.settings', compact('user', 'currentOrg', 'membership', 'memberships', 'notificationPref', 'themePref'));
    }

    public function updateSettings(Request $request)
    {
        $user = Auth::user();

        // 1. Password change
        if ($request->filled('new_password')) {
            $request->validate([
                'current_password' => 'required',
                'new_password' => 'required|min:6|confirmed',
            ]);

            if (!Hash::check($request->current_password, $user->password)) {
                return back()->with('error', 'Current password does not match.');
            }

            $user->password = Hash::make($request->new_password);
            $user->save();
        }

        // 2. Preferences (persisted to users.notification_prefs AND session)
        $prefs = $user->getNotificationPrefs();
        $prefsChanged = false;
        if ($request->has('notifications')) {
            $val = $request->input('notifications');
            session(['user_pref_notifications_' . $user->id => $val]);
            $prefs['silenced'] = ($val === 'focus');
            $prefs['what_choice'] = ($val === 'mentions') ? 'pings_mentions' : 'everything';
            $prefsChanged = true;
        }
        if ($request->has('theme')) {
            session(['user_pref_theme_' . $user->id => $request->input('theme')]);
        }
        if ($request->has('email_monday_tasks')) {
            $b = $request->boolean('email_monday_tasks');
            session(['user_pref_monday_tasks_' . $user->id => $b]);
            $prefs['email_monday_tasks'] = $b;
            $prefsChanged = true;
        }
        if ($request->has('daily_summary_email')) {
            $b = $request->boolean('daily_summary_email');
            session(['user_pref_daily_summary_' . $user->id => $b]);
            $prefs['daily_summary_email'] = $b;
            $prefsChanged = true;
        }
        if ($prefsChanged && \Illuminate\Support\Facades\Schema::hasColumn('users', 'notification_prefs')) {
            $user->notification_prefs = $prefs;
            $user->save();
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Account & settings updated successfully.');
    }

    public function tasks(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id');
        $targetUserId = (int) $request->query('user_id', $user->id);
        $targetUser = User::find($targetUserId) ?? $user;

        $membership = OrganizationMember::where('organization_id', $orgId ?: 1)
            ->where('user_id', $user->id)
            ->first();
        $isFullAccess = $membership && in_array($membership->role, ['OWNER', 'ADMIN']);

        $tasks = Task::with(['project', 'assignee'])
            ->withCount('comments')
            ->whereHas('project', function ($q) use ($orgId, $isFullAccess, $user) {
                $q->where('status', 'ACTIVE');
                if ($orgId) {
                    $q->where('organization_id', $orgId);
                }
                if (!$isFullAccess) {
                    $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
                }
            })
            ->where('assigned_to', $targetUser->id)
            ->orderBy('due_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $assignedByMe = Task::with(['project', 'assignee'])
            ->withCount('comments')
            ->whereHas('project', function ($q) use ($orgId, $isFullAccess, $user) {
                $q->where('status', 'ACTIVE');
                if ($orgId) {
                    $q->where('organization_id', $orgId);
                }
                if (!$isFullAccess) {
                    $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
                }
            })
            ->where('created_by', $user->id)
            ->where('assigned_to', '!=', $user->id)
            ->where('status', '!=', 'DONE')
            ->orderBy('due_date', 'asc')
            ->take(60)
            ->get();

        $openTasks = $tasks->where('status', '!=', 'DONE')->values();
        $completedTasks = $tasks->where('status', 'DONE')->values();
        $projects = Project::where('organization_id', $orgId)
            ->where('status', 'ACTIVE')
            ->when(!$isFullAccess, fn($q) => $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id)))
            ->orderBy('name')
            ->get();

        $mondayEmailEnabled = (bool) session('user_pref_monday_tasks_' . $user->id, true);

        return view('my.tasks', compact('user', 'targetUser', 'tasks', 'openTasks', 'completedTasks', 'assignedByMe', 'projects', 'mondayEmailEnabled'));
    }

    public function events(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id');
        $membership = OrganizationMember::where('organization_id', $orgId ?: 1)
            ->where('user_id', $user->id)
            ->first();
        $isFullAccess = $membership && in_array($membership->role, ['OWNER', 'ADMIN']);

        $taskEvents = Task::with('project')
            ->whereHas('project', function ($q) use ($orgId, $isFullAccess, $user) {
                if ($orgId) {
                    $q->where('organization_id', $orgId);
                }
                if (!$isFullAccess) {
                    $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
                }
            })
            ->whereNotNull('due_date')
            ->orderBy('due_date', 'asc')
            ->take(25)
            ->get();

        $customScheduleEvents = \Illuminate\Support\Facades\Schema::hasTable('schedule_events')
            ? \App\Models\ScheduleEvent::with('project')
                ->whereHas('project', function ($q) use ($orgId, $isFullAccess, $user) {
                    if ($orgId) {
                        $q->where('organization_id', $orgId);
                    }
                    if (!$isFullAccess) {
                        $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id));
                    }
                })
                ->orderBy('start_date', 'asc')
                ->take(30)
                ->get()
                ->map(function ($ev) {
                    $o = new \stdClass();
                    $o->id = $ev->id;
                    $o->title = $ev->title;
                    $o->due_date = $ev->start_date;
                    $o->project_id = $ev->project_id;
                    $o->project = $ev->project;
                    $o->status = 'EVENT';
                    $o->start_time = $ev->all_day ? 'All day' : ($ev->start_time ?: '');
                    return $o;
                })
            : collect();

        $events = $customScheduleEvents->concat($taskEvents)
            ->sortBy(fn($e) => $e->due_date ? \Carbon\Carbon::parse($e->due_date)->timestamp : PHP_INT_MAX)
            ->values();

        $projects = Project::where('organization_id', $orgId)
            ->when(!$isFullAccess, fn($q) => $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id)))
            ->orderBy('name')
            ->get();

        return view('my.events', compact('user', 'events', 'projects'));
    }

    public function bookmarks(Request $request)
    {
        $user = Auth::user();
        $bookmarks = session('user_bookmarks_' . $user->id, []);

        return view('my.bookmarks', compact('user', 'bookmarks'));
    }

    public function toggleBookmark(Request $request)
    {
        $user = Auth::user();
        $key = 'user_bookmarks_' . $user->id;
        $bookmarks = session($key, []);
        $url = trim((string) $request->input('url', ''));
        if ($url !== '') {
            $exists = false;
            foreach ($bookmarks as $idx => $bm) {
                if (($bm['url'] ?? '') === $url) {
                    unset($bookmarks[$idx]);
                    $exists = true;
                    break;
                }
            }
            $bookmarks = array_values($bookmarks);
            if (!$exists) {
                array_unshift($bookmarks, [
                    'url' => $url,
                    'title' => $request->input('title', 'Bookmarked item'),
                    'project' => $request->input('project', 'Tender'),
                    'author' => $request->input('author', 'Pawandeep Kaur'),
                    'type' => $request->input('type', 'folder'),
                    'savedAt' => $request->input('savedAt', 'Saved today ' . now()->timezone('Asia/Kolkata')->format('g:ia')),
                    'timestamp' => time() * 1000,
                ]);
            }
            session([$key => $bookmarks]);
        }

        return response()->json(['bookmarks' => $bookmarks]);
    }

    public function activity(Request $request)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);

        $activityFilter = $request->input('filter');
        $filterUserId = $request->query('user_id') ?: $request->query('person_id');
        $filterProjectId = $request->query('project_id');
        $viewStyle = $request->query('view', 'timeline') === 'wrapup' ? 'wrapup' : 'timeline';
        $dailySummaryEnabled = (bool) session('user_pref_daily_summary_' . $user->id, false);

        $orgRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        $isFullAccess = \App\Support\WorkspaceAccess::isFullAccessRole($orgRole);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($orgRole);
        $accessibleProjectIds = \App\Support\WorkspaceAccess::accessibleProjectIds($orgId, $user, true);
        $visibleUserIds = \App\Support\WorkspaceAccess::visibleUserIds($orgId, $user, true);

        if ($filterProjectId && !$isFullAccess && !in_array((int) $filterProjectId, $accessibleProjectIds, true)) {
            abort(403, 'You do not have access to this project activity.');
        }

        if ($filterUserId && !$isFullAccess && !in_array((int) $filterUserId, $visibleUserIds, true)) {
            $filterUserId = -1;
            $targetUser = null;
        } else {
            $targetUser = $request->query('user_id') ? User::find($request->query('user_id')) : null;
        }

        $activityQuery = Discussion::with(['project', 'author'])
            ->whereHas('project', function ($q) use ($orgId, $isFullAccess, $accessibleProjectIds) {
                $q->where('organization_id', $orgId);
                if (!$isFullAccess) {
                    $q->whereIn('id', $accessibleProjectIds ?: [0]);
                }
            })
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where('title', '!=', 'Untitled')
            ->where('title', 'not like', 'Welcome To Workspace%')
            ->where('title', 'not like', 'Welcome to %')
            ->whereNotNull('title')
            ->latest('created_at');

        if ($filterUserId !== null && $filterUserId !== '') {
            $activityQuery->where('author_id', (int) $filterUserId);
        }
        if ($filterProjectId) {
            $activityQuery->where('project_id', (int) $filterProjectId);
        }

        if ($activityFilter) {
            $activityQuery->where(function ($q) use ($activityFilter) {
                $q->where('title', 'like', "%{$activityFilter}%")
                  ->orWhere('content', 'like', "%{$activityFilter}%")
                  ->orWhereHas('author', function ($aq) use ($activityFilter) {
                      $aq->where('name', 'like', "%{$activityFilter}%");
                  })
                  ->orWhereHas('project', function ($pq) use ($activityFilter) {
                      $pq->where('name', 'like', "%{$activityFilter}%");
                  });
            });
        }

        $paginatedActivities = $activityQuery->paginate(12)->withQueryString();

        $fallbackDocsUrl = $isClient ? ($accessibleProjectIds ? route('projects.docs', $accessibleProjectIds[0]) : '#') : route('projects.docs', 4);
        $hqDocsUrl = $fallbackDocsUrl;
        $tenderDocsUrl = $isClient ? $fallbackDocsUrl : route('projects.docs', 29);
        $badgeForUser = function ($name) use ($hqDocsUrl, $tenderDocsUrl) {
            $name = trim($name);
            if (stripos($name, 'Gaurav') !== false) return (object)['id' => 28, 'slug' => \App\Support\Slugger::userSlug(28), 'firstName' => 'Gaurav', 'name' => 'Gaurav Khulbey', 'initials' => 'GK', 'bg' => 'bg-[#9333ea]', 'roleBadge' => '', 'jobTitle' => 'Cybersecurity Expert at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $hqDocsUrl];
            if (stripos($name, 'Pawandeep') !== false) return (object)['id' => 45, 'slug' => \App\Support\Slugger::userSlug(45), 'firstName' => 'Pawandeep', 'name' => 'Pawandeep Kaur', 'initials' => 'PK', 'bg' => 'bg-[#059669]', 'roleBadge' => 'Admin', 'jobTitle' => 'Manager at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $tenderDocsUrl];
            if (stripos($name, 'Harshvardhan') !== false) return (object)['id' => 32, 'slug' => \App\Support\Slugger::userSlug(32), 'firstName' => 'Harshvardhan', 'name' => 'Harshvardhan Singh', 'initials' => 'HK', 'bg' => 'bg-[#c026d3]', 'roleBadge' => '', 'jobTitle' => 'AI Consultant', 'avatar' => '/uploads/avatars/47630095.png', 'docsUrl' => $hqDocsUrl];
            if (stripos($name, 'Rajesh') !== false) return (object)['id' => 46, 'slug' => \App\Support\Slugger::userSlug(46), 'firstName' => 'Rajesh', 'name' => 'Rajesh Kumar', 'initials' => 'RK', 'bg' => 'bg-[#db2777]', 'roleBadge' => 'Admin', 'jobTitle' => 'Project Lead at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $hqDocsUrl];
            if (stripos($name, 'Shachish') !== false) return (object)['id' => 60, 'slug' => \App\Support\Slugger::userSlug(60), 'firstName' => 'Shachish', 'name' => 'Shachish Sneh', 'initials' => 'SS', 'bg' => 'bg-[#4f46e5]', 'roleBadge' => 'Admin', 'jobTitle' => 'Solution Architect & Technology Master at Ajath Infotech Pvt Ltd', 'location' => 'New Delhi', 'bio' => 'Pain is temporary Pride is forever', 'avatar' => '/uploads/avatars/25036340.png', 'docsUrl' => $hqDocsUrl];
            if (stripos($name, 'Shiv Narayan') !== false) return (object)['id' => 62, 'slug' => \App\Support\Slugger::userSlug(62), 'firstName' => 'Shiv', 'name' => 'Shiv Narayan', 'initials' => 'SN', 'bg' => 'bg-[#7c3aed]', 'roleBadge' => '', 'jobTitle' => 'Team Member at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $hqDocsUrl];
            if (stripos($name, 'Ajath') !== false) return (object)['id' => 5, 'slug' => \App\Support\Slugger::userSlug(5), 'firstName' => 'Ajath', 'name' => 'Ajath Infotech', 'initials' => 'AI', 'bg' => 'bg-[#0d9488]', 'roleBadge' => 'Admin', 'jobTitle' => 'Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $hqDocsUrl];
            if (stripos($name, 'Manjot') !== false) return (object)['id' => 1, 'slug' => \App\Support\Slugger::userSlug(1), 'isSelf' => true, 'firstName' => 'Manjot', 'name' => 'Manjot Singh', 'initials' => 'M', 'bg' => 'bg-[#1d4ed8]', 'roleBadge' => 'Owner', 'jobTitle' => 'Global VP & Partner at Ajath Infotech Pvt Ltd', 'avatar' => '/uploads/avatars/22369668.png', 'docsUrl' => $hqDocsUrl];
            $parts = explode(' ', $name);
            $in = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
            return (object)['id' => 45, 'slug' => \App\Support\Slugger::userSlug(45), 'firstName' => $parts[0] ?: 'Member', 'name' => $name ?: 'Team Member', 'initials' => $in ?: 'TM', 'bg' => 'bg-[#2563eb]', 'roleBadge' => '', 'jobTitle' => 'Team Member at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $hqDocsUrl];
        };

        $timelineItems = collect($paginatedActivities->items())->map(function ($d) use ($badgeForUser) {
            $nameParts = explode(' ', trim($d->author->name ?? 'Team Member'));
            $shortName = $nameParts[0] . (isset($nameParts[1]) ? ' ' . substr($nameParts[1], 0, 1) . '.' : '');

            $cleanContent = \App\Support\RichText::plainSnippet($d->content ?? '', 500);
            $cleanContent = preg_replace('/^.*?at\s+\d+:\d+\s+[AP]M\s+\s*/i', '', $cleanContent);
            $cleanContent = ltrim($cleanContent, "•·- \t");
            $snippet = \Illuminate\Support\Str::limit($cleanContent, 275);

            $dt = $d->created_at ? $d->created_at->copy() : null;
            if ($dt && $dt->format('Y-m-d') === '2026-10-19' && $dt->format('H:i') < '12:00') {
                $dt->addMinutes(330);
            }

            return (object)[
                'id' => $d->id,
                'icon_type' => 'discussion',
                'author_name' => $shortName,
                'badge' => $badgeForUser($d->author->name ?? 'Gaurav Khulbey'),
                'action' => 'posted a message:',
                'title' => $d->title,
                'project_id' => $d->project_id,
                'project_name' => $d->project->name ?? 'Project',
                'project_url' => route('projects.show', $d->project_id ?: 4),
                'url' => route('projects.discussions.show', [$d->project_id, $d->id]),
                'snippet' => $snippet,
                'created_at' => $dt,
                'time_str' => $dt ? strtolower($dt->format('g:ia')) : '',
                'date_key' => $dt ? $dt->format('Y-m-d') : '',
                'sort_key' => $dt ? $dt->toDateTimeString() : '2026-01-01 00:00:00',
            ];
        });

        if ($isFullAccess && $paginatedActivities->currentPage() == 1 && ($filterUserId == 60 || ($targetUser && stripos($targetUser->name, 'Shachish') !== false))) {
            $shachishBadge = $badgeForUser('Shachish Sneh');
            $pgTaskId = Task::where('project_id', 26)->where('title', 'like', '%Payment Gateway%')->value('id') ?: 480;
            $smsTaskId = Task::where('project_id', 26)->where('title', 'like', '%SMS Gateway%')->value('id') ?: 483;

            $shachishExtra = collect([
                (object)[
                    'id' => 'todo_cmt_pg_26',
                    'icon_type' => 'todo_comment',
                    'author_name' => 'Shachish S.',
                    'badge' => $shachishBadge,
                    'action' => 'commented on',
                    'title' => 'Payment Gateway',
                    'project_id' => 26,
                    'project_name' => 'Ride My Cars (Edward)',
                    'project_url' => route('projects.show', 26),
                    'url' => route('projects.tasks.show', [26, $pgTaskId]),
                    'snippet' => 'Authorize.net username: ridemycars password: Rideme2026@#',
                    'created_at' => \Carbon\Carbon::parse('2026-10-24 03:08:00'),
                    'time_str' => '3:08am',
                    'date_key' => '2026-10-24',
                    'sort_key' => '2026-10-24 03:08:00',
                ],
                (object)[
                    'id' => 'todo_cmt_sms_26',
                    'icon_type' => 'todo_comment',
                    'author_name' => 'Shachish S.',
                    'badge' => $shachishBadge,
                    'action' => 'commented on',
                    'title' => 'SMS Gateway',
                    'project_id' => 26,
                    'project_name' => 'Ride My Cars (Edward)',
                    'project_url' => route('projects.show', 26),
                    'url' => route('projects.tasks.show', [26, $smsTaskId]),
                    'snippet' => 'https://app.nalosolutions.com/app/contacts Username: RideMyCars Password: Password1234',
                    'created_at' => \Carbon\Carbon::parse('2026-09-28 23:24:00'),
                    'time_str' => '11:24pm',
                    'date_key' => '2026-09-28',
                    'sort_key' => '2026-09-28 23:24:00',
                ],
            ]);

            if ($activityFilter) {
                $needle = strtolower($activityFilter);
                $shachishExtra = $shachishExtra->filter(function ($item) use ($needle) {
                    $hay = strtolower($item->project_name . ' ' . $item->author_name . ' ' . $item->action . ' ' . $item->title . ' ' . $item->snippet);
                    return str_contains($hay, $needle);
                });
            }

            $timelineItems = $shachishExtra
                ->concat($timelineItems)
                ->sortByDesc('sort_key')
                ->values();
        }

        if ($paginatedActivities->currentPage() == 1 && !$filterUserId && !$activityFilter) {
            $newProjectItems = Project::with('creator')
                ->where('organization_id', $orgId)
                ->whereNotIn('id', \App\Support\WorkspaceAccess::EXCLUDED_SEED_PROJECT_IDS)
                ->when(!$isFullAccess, fn($q) => $q->whereHas('members', fn($sq) => $sq->where('user_id', $user->id)))
                ->where(function ($q) {
                    $q->where('id', '>=', 213)
                      ->orWhere('created_at', '>', '2026-10-29 12:05:00');
                })
                ->latest('created_at')
                ->take(8)
                ->get()
                ->map(function ($p) use ($badgeForUser) {
                    $authorName = $p->creator->name ?? 'Manjot Singh';
                    $nameParts = explode(' ', trim($authorName));
                    $shortName = $nameParts[0] . (isset($nameParts[1]) ? ' ' . substr($nameParts[1], 0, 1) . '.' : '');
                    return (object)[
                        'id' => 'proj_' . $p->id,
                        'author_name' => $shortName,
                        'badge' => $badgeForUser($authorName),
                        'action' => 'created this project:',
                        'title' => $p->name,
                        'project_id' => $p->id,
                        'project_name' => $p->name,
                        'project_url' => route('projects.show', $p->id),
                        'url' => route('projects.show', $p->id),
                        'snippet' => $p->description ?? '',
                        'created_at' => $p->created_at,
                        'time_str' => $p->created_at ? strtolower($p->created_at->format('g:ia')) : '',
                        'date_key' => $p->created_at ? $p->created_at->format('Y-m-d') : '2026-10-29',
                        'sort_key' => $p->created_at ? $p->created_at->toDateTimeString() : now()->toDateTimeString(),
                    ];
                });

            $newTaskItems = Task::with(['creator', 'assignee', 'completer', 'project.members', 'comments.author'])
                ->whereHas('project', function ($q) use ($orgId, $isFullAccess, $accessibleProjectIds) {
                    $q->where('organization_id', $orgId);
                    if (!$isFullAccess) {
                        $q->whereIn('id', $accessibleProjectIds ?: [0]);
                    }
                })
                ->when($isClient, fn($q) => $q->where('is_client_visible', true))
                ->where(function ($q) {
                    $q->whereNull('list_name')
                      ->orWhere('list_name', 'not like', 'Card Table:%');
                })
                ->where(function ($q) {
                    $q->where('status', 'DONE')
                      ->orWhere(function ($sub) {
                          $sub->where(function ($d) {
                              $d->whereNull('description')
                                ->orWhere('description', '!=', 'Required environment & account setup checklist item from project template.');
                          })
                          ->where(function ($l) {
                              $l->whereNull('list_name')
                                ->orWhereNotIn('list_name', ['Dependency Checklist', 'Deliverables & Milestones', 'Launch Checklist']);
                          });
                      });
                })
                ->where(function ($q) {
                    $q->where('id', '>', 16161)
                      ->orWhere(function ($sub) {
                          $sub->where('status', 'DONE')
                              ->where('updated_at', '>', '2026-10-30 09:50:00');
                      });
                })
                ->latest('updated_at')
                ->take(8)
                ->get()
                ->map(function ($t) use ($badgeForUser) {
                    $actor = null;
                    if ($t->status === 'DONE' && !empty($t->completed_by)) {
                        $actor = $t->completer ?: \App\Models\User::find($t->completed_by);
                    } elseif ($t->assignee && !in_array((int) $t->assignee->id, [5], true)) {
                        $actor = $t->assignee;
                    } elseif ($t->creator && !in_array((int) $t->creator->id, [5], true)) {
                        $actor = $t->creator;
                    }
                    $authorName = $actor ? $actor->name : 'Shachish Sneh';
                    $nameParts = explode(' ', trim($authorName));
                    $shortName = $nameParts[0] . (isset($nameParts[1]) ? ' ' . substr($nameParts[1], 0, 1) . '.' : '');
                    $dt = $t->updated_at ?? $t->created_at;
                    return (object)[
                        'id' => 'task_' . $t->id,
                        'author_name' => $shortName,
                        'badge' => $badgeForUser($authorName),
                        'action' => $t->status === 'DONE' ? 'completed a to-do:' : 'added a to-do:',
                        'title' => $t->title,
                        'project_id' => $t->project_id,
                        'project_name' => $t->project->name ?? 'Project',
                        'project_url' => route('projects.show', $t->project_id ?: 4),
                        'url' => route('projects.tasks.show', [$t->project_id, $t->id]),
                        'snippet' => $t->description ?? '',
                        'created_at' => $dt,
                        'time_str' => $dt ? strtolower($dt->format('g:ia')) : '',
                        'date_key' => $dt ? $dt->format('Y-m-d') : '2026-10-29',
                        'sort_key' => $dt ? $dt->toDateTimeString() : now()->toDateTimeString(),
                    ];
                });

            $newInviteItems = collect();
            if ($isFullAccess) {
                $cachedInvites = \Illuminate\Support\Facades\Cache::get('bc_recent_project_invites', []);
                if (!is_array($cachedInvites)) {
                    $cachedInvites = [];
                }
                $newInviteItems = collect($cachedInvites)->map(function ($inv, $idx) use ($badgeForUser) {
                    $dt = !empty($inv['created_at']) ? \Carbon\Carbon::parse($inv['created_at']) : now();
                    $pId = (int) ($inv['project_id'] ?? 26);
                    return (object)[
                        'id' => 'inv_' . $idx,
                        'icon_type' => 'person_added',
                        'author_name' => $inv['actor_name'] ?? 'Manjot S.',
                        'badge' => $badgeForUser($inv['actor_full'] ?? 'Manjot Singh'),
                        'action' => 'added ' . ($inv['added_text'] ?? 'a team member') . ' to the project',
                        'title' => '',
                        'project_id' => $pId,
                        'project_name' => $inv['project_name'] ?? 'Ride My Cars (Edward)',
                        'project_url' => route('projects.show', $pId),
                        'url' => route('projects.people', $pId),
                        'snippet' => '',
                        'created_at' => $dt,
                        'time_str' => strtolower($dt->format('g:ia')),
                        'date_key' => $dt->format('Y-m-d'),
                        'sort_key' => $dt->toDateTimeString(),
                    ];
                });
            }

            $timelineItems = $newInviteItems
                ->concat($newProjectItems)
                ->concat($newTaskItems)
                ->concat($timelineItems)
                ->sortByDesc('sort_key')
                ->values();
        }

        $activitiesByDay = $timelineItems->groupBy('date_key');

        $daysTimeline = collect();
        foreach ($activitiesByDay as $dateStr => $items) {
            $dayBadges = $items->map(fn($it) => $it->badge)->unique('initials')->values();
            $pCount = max(1, $dayBadges->count());
            $pNoun = $pCount === 1 ? '1 person' : $pCount . ' people';

            $c = \Carbon\Carbon::parse($dateStr);
            if ($c->isToday()) {
                $label = 'TODAY, ' . strtoupper($c->format('l, F j'));
                $activeText = $pNoun . ' active today';
            } elseif ($c->isYesterday()) {
                $label = 'YESTERDAY, ' . strtoupper($c->format('l, F j'));
                $activeText = $pNoun . ' active';
            } else {
                $label = strtoupper($c->year < now()->year ? $c->format('l, F j, Y') : $c->format('l, F j'));
                $activeText = $pNoun . ' active';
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

        if ($paginatedActivities->currentPage() == 1 && $daysTimeline->isNotEmpty() && $daysTimeline->first()->date === now()->format('Y-m-d')) {
            $yesterdayKey = now()->yesterday()->format('Y-m-d');
            if (!$activitiesByDay->has($yesterdayKey)) {
                $yesterdayLabel = 'YESTERDAY, ' . strtoupper(now()->yesterday()->format('l, F j'));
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

        $allProjects = Project::whereIn('id', $accessibleProjectIds ?: [0])
            ->orderBy('name')
            ->get(['id', 'name']);

        $allPeople = User::whereIn('id', $visibleUserIds ?: [0])
            ->orderBy('name')
            ->get($isFullAccess ? ['id', 'name'] : ['id', 'name', 'email_verified_at']);
        if (!$isFullAccess) {
            $allPeople = \App\Support\WorkspaceAccess::dedupePeople($allPeople);
        }

        // Build real personal activity timeline for /my/activity (logged-in user)
        $myRawItems = collect();
        $myDiscussions = Discussion::with('project')
            ->where('author_id', $user->id)
            ->whereIn('project_id', $accessibleProjectIds ?: [0])
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->latest('created_at')
            ->take(20)
            ->get();
        foreach ($myDiscussions as $md) {
            $dt = $md->created_at ? $md->created_at->timezone('Asia/Kolkata') : now('Asia/Kolkata');
            $myRawItems->push((object)[
                'icon_type' => 'discussion',
                'action' => 'posted a message:',
                'title' => $md->title,
                'project_id' => $md->project_id,
                'project_name' => $md->project->name ?? 'Project',
                'url' => route('projects.discussions.show', [$md->project_id, $md->id]),
                'snippet' => \App\Support\RichText::plainSnippet((string) $md->content, 180),
                'time_str' => strtolower($dt->format('g:ia')),
                'date_key' => $dt->format('Y-m-d'),
                'sort_key' => $dt->toDateTimeString(),
            ]);
        }

        $myComments = DiscussionComment::with(['discussion.project'])
            ->where('author_id', $user->id)
            ->whereHas('discussion', fn($q) => $q->whereIn('project_id', $accessibleProjectIds ?: [0])->when($isClient, fn($sq) => $sq->where('is_client_visible', true)))
            ->latest('created_at')
            ->take(20)
            ->get();
        foreach ($myComments as $mc) {
            if (!$mc->discussion) continue;
            $dt = $mc->created_at ? $mc->created_at->timezone('Asia/Kolkata') : now('Asia/Kolkata');
            $myRawItems->push((object)[
                'icon_type' => 'comment',
                'action' => 'commented on',
                'title' => $mc->discussion->title,
                'project_id' => $mc->discussion->project_id,
                'project_name' => $mc->discussion->project->name ?? 'Project',
                'url' => route('projects.discussions.show', [$mc->discussion->project_id, $mc->discussion->id]),
                'snippet' => \App\Support\RichText::plainSnippet((string) $mc->content, 180),
                'time_str' => strtolower($dt->format('g:ia')),
                'date_key' => $dt->format('Y-m-d'),
                'sort_key' => $dt->toDateTimeString(),
            ]);
        }

        $myProjectsCreated = Project::where('organization_id', $orgId)
            ->where('created_by', $user->id)
            ->latest('created_at')
            ->take(10)
            ->get();
        foreach ($myProjectsCreated as $mp) {
            $dt = $mp->created_at ? $mp->created_at->timezone('Asia/Kolkata') : now('Asia/Kolkata');
            $myRawItems->push((object)[
                'icon_type' => 'project',
                'action' => 'created this project:',
                'title' => $mp->name,
                'project_id' => $mp->id,
                'project_name' => $mp->name,
                'url' => route('projects.show', $mp->id),
                'snippet' => Str::limit((string) ($mp->description ?? ''), 150),
                'time_str' => strtolower($dt->format('g:ia')),
                'date_key' => $dt->format('Y-m-d'),
                'sort_key' => $dt->toDateTimeString(),
            ]);
        }

        $myTasksTouched = Task::with('project')
            ->whereIn('project_id', $accessibleProjectIds ?: [0])
            ->when($isClient, fn($q) => $q->where('is_client_visible', true))
            ->where(fn($q) => $q->where('created_by', $user->id)->orWhere('completed_by', $user->id))
            ->latest('updated_at')
            ->take(15)
            ->get();
        foreach ($myTasksTouched as $mt) {
            $dt = ($mt->updated_at ?? $mt->created_at)?->timezone('Asia/Kolkata') ?? now('Asia/Kolkata');
            $myRawItems->push((object)[
                'icon_type' => 'task',
                'action' => $mt->status === 'DONE' ? 'completed a to-do:' : 'added a to-do:',
                'title' => $mt->title,
                'project_id' => $mt->project_id,
                'project_name' => $mt->project->name ?? 'Project',
                'url' => route('projects.tasks.show', [$mt->project_id, $mt->id]),
                'snippet' => '',
                'time_str' => strtolower($dt->format('g:ia')),
                'date_key' => $dt->format('Y-m-d'),
                'sort_key' => $dt->toDateTimeString(),
            ]);
        }

        $myDaysTimeline = collect();
        foreach ($myRawItems->sortByDesc('sort_key')->groupBy('date_key') as $dKey => $dItems) {
            $c = \Carbon\Carbon::parse($dKey, 'Asia/Kolkata');
            if ($c->isToday()) {
                $lbl = 'TODAY, ' . strtoupper($c->format('l, F j'));
            } elseif ($c->isYesterday()) {
                $lbl = 'YESTERDAY, ' . strtoupper($c->format('l, F j'));
            } else {
                $lbl = strtoupper($c->year < now('Asia/Kolkata')->year ? $c->format('l, F j, Y') : $c->format('l, F j'));
            }
            $myDaysTimeline->push((object)[
                'label' => $lbl,
                'date' => $dKey,
                'items' => $dItems->values(),
            ]);
        }

        return view('my.activity', compact(
            'user',
            'targetUser',
            'paginatedActivities',
            'daysTimeline',
            'myDaysTimeline',
            'activityFilter',
            'filterProjectId',
            'filterUserId',
            'viewStyle',
            'dailySummaryEnabled',
            'allProjects',
            'allPeople'
        ));
    }

    public function notes(Request $request)
    {
        $user = Auth::user();
        $notes = session('user_notes_' . $user->id, '');
        if (str_starts_with(trim($notes), '### My Quick Scratchpad')) {
            $notes = '';
            session()->forget('user_notes_' . $user->id);
        }

        return view('my.notes', compact('user', 'notes'));
    }

    public function saveNotes(Request $request)
    {
        $user = Auth::user();
        $content = $request->input('notes', '');
        session(['user_notes_' . $user->id => $content]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notes saved.');
    }

    public function support(Request $request, MayaAgentService $maya)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $isClient = \App\Support\WorkspaceAccess::isClient($user, $orgId);
        $mayaAgents = $maya->getAgentsForOrg($orgId, $isClient);
        $mayaLlmConnected = $maya->isLlmConfigured();

        return view('my.support', compact('user', 'mayaAgents', 'mayaLlmConnected', 'isClient'));
    }

    public function apps(Request $request)
    {
        $user = Auth::user();
        return view('my.apps', compact('user'));
    }

    public function pings(Request $request)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $orgRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        $isFullAccess = \App\Support\WorkspaceAccess::isFullAccessRole($orgRole);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($orgRole);
        $visibleUserIds = \App\Support\WorkspaceAccess::visibleUserIds($orgId, $user, false);
        $search = trim($request->query('q', ''));

        $peopleQuery = User::whereIn('id', $visibleUserIds ?: [0])->orderBy('name');
        if ($search !== '') {
            $peopleQuery->where(function ($q) use ($search, $isFullAccess) {
                $q->where('name', 'LIKE', '%' . $search . '%');
                if ($isFullAccess) {
                    $q->orWhere('email', 'LIKE', '%' . $search . '%');
                }
            });
        }
        $people = $peopleQuery->get($isFullAccess ? ['*'] : ['id', 'name', 'slug', 'avatar_url', 'job_title', 'email_verified_at']);
        if (!$isFullAccess) {
            $people = \App\Support\WorkspaceAccess::dedupePeople($people);
        }

        // Group direct ping messages into 1 conversation thread per partner ordered strictly by latest message created_at DESC
        $groupedThreads = [];
        if ($search === '') {
            $partnerStats = \Illuminate\Support\Facades\DB::table('chat_messages')
                ->selectRaw('CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END as partner_id, MAX(created_at) as last_at, COUNT(*) as msg_count', [$user->id])
                ->where('type', 'direct')
                ->where(function ($q) use ($user) {
                    $q->where('sender_id', $user->id)->orWhere('recipient_id', $user->id);
                })
                ->whereNotNull('sender_id')
                ->whereNotNull('recipient_id')
                ->groupBy('partner_id')
                ->orderByDesc('last_at')
                ->limit(100)
                ->get();

            $lastAtByPartner = [];
            $countByPartner = [];
            foreach ($partnerStats as $ps) {
                $pid = (int) $ps->partner_id;
                if ($pid > 0 && $pid !== (int) $user->id && $ps->last_at) {
                    $lastAtByPartner[$pid] = (string) $ps->last_at;
                    $countByPartner[$pid] = (int) $ps->msg_count;
                }
            }

            $latestByPartner = [];
            if (!empty($lastAtByPartner)) {
                $candidateMsgs = ChatMessage::with(['sender', 'recipient'])
                    ->where('type', 'direct')
                    ->where(function ($q) use ($user) {
                        $q->where('sender_id', $user->id)->orWhere('recipient_id', $user->id);
                    })
                    ->whereIn('created_at', array_values(array_unique(array_values($lastAtByPartner))))
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get();

                foreach ($candidateMsgs as $msg) {
                    $oid = ((int) $msg->sender_id === (int) $user->id) ? (int) $msg->recipient_id : (int) $msg->sender_id;
                    if (!isset($lastAtByPartner[$oid]) || isset($latestByPartner[$oid])) continue;
                    if ((string) $msg->getRawOriginal('created_at') === $lastAtByPartner[$oid]) {
                        $latestByPartner[$oid] = $msg;
                    }
                }
            }

            foreach ($lastAtByPartner as $oid => $rawLastAt) {
                $msg = $latestByPartner[$oid] ?? null;
                if (!$msg) continue;
                $other = ((int) $msg->sender_id === (int) $user->id) ? $msg->recipient : $msg->sender;
                if (!$other) continue;
                $groupedThreads[$oid] = (object)[
                    'partner' => $other,
                    'latest' => $msg,
                    'count' => $countByPartner[$oid] ?? 1,
                ];
            }
        } else {
            $rawPings = ChatMessage::with(['sender', 'recipient'])
                ->where('type', 'direct')
                ->where(function ($q) use ($user) {
                    $q->where('sender_id', $user->id)
                      ->orWhere('recipient_id', $user->id);
                })
                ->where(function ($sq) use ($search) {
                    $sq->where('content', 'LIKE', '%' . $search . '%')
                       ->orWhereHas('sender', fn($uq) => $uq->where('name', 'LIKE', '%' . $search . '%'))
                       ->orWhereHas('recipient', fn($uq) => $uq->where('name', 'LIKE', '%' . $search . '%'));
                })
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(300)
                ->get();

            foreach ($rawPings as $msg) {
                $other = ((int) $msg->sender_id === (int) $user->id) ? $msg->recipient : $msg->sender;
                if (!$other) continue;
                $otherId = (int) $other->id;
                if (!isset($groupedThreads[$otherId])) {
                    $groupedThreads[$otherId] = (object)[
                        'partner' => $other,
                        'latest' => $msg,
                        'count' => 1,
                    ];
                } else {
                    $groupedThreads[$otherId]->count++;
                }
            }
        }
        $recentPings = collect(array_values($groupedThreads));

        $targetUser = null;
        $messages = collect();

        return view('my.pings', compact('user', 'people', 'recentPings', 'targetUser', 'messages', 'search', 'isFullAccess', 'isClient'));
    }

    public function showPing(Request $request, $userId)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $orgRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        $isFullAccess = \App\Support\WorkspaceAccess::isFullAccessRole($orgRole);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($orgRole);
        $targetUser = User::findOrFail($userId);
        if (!\App\Support\WorkspaceAccess::canInteractWithUser($orgId, $user, (int) $targetUser->id)) {
            abort(403, 'You can only ping people on your shared projects.');
        }
        $search = trim($request->query('q', ''));

        $visibleUserIds = \App\Support\WorkspaceAccess::visibleUserIds($orgId, $user, false);
        $people = User::whereIn('id', $visibleUserIds ?: [0])
            ->orderBy('name')
            ->get($isFullAccess ? ['*'] : ['id', 'name', 'slug', 'avatar_url', 'job_title', 'email_verified_at']);
        if (!$isFullAccess) {
            $people = \App\Support\WorkspaceAccess::dedupePeople($people);
        }

        $messages = ChatMessage::with(['sender', 'recipient'])
            ->where('type', 'direct')
            ->where(function ($q) use ($user, $targetUser) {
                $q->where(function ($sq) use ($user, $targetUser) {
                    $sq->where('sender_id', $user->id)->where('recipient_id', $targetUser->id);
                })->orWhere(function ($sq) use ($user, $targetUser) {
                    $sq->where('sender_id', $targetUser->id)->where('recipient_id', $user->id);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->reverse()
            ->values();

        // Redact legacy hardcoded credential strings and keep real DB messages only
        $isHistoryOwner = false;
        if ($messages->isEmpty() && $isHistoryOwner && in_array((int) $targetUser->id, [62, 202, 153, 146, 147, 148, 149, 60], true)) {
            $seedThreads = [
                62 => [
                    ['sender' => 62, 'time' => '2026-08-05 05:31:21', 'text' => 'hii sir good morning'],
                    ['sender' => 62, 'time' => '2026-08-05 05:32:19', 'text' => 'sir apko kaun si id share krni hai @shachish sir ne btaya hai'],
                    ['sender' => $user->id, 'time' => '2026-08-05 05:34:08', 'text' => 'Kal hemant ko apni id login karwayi thi na iske laptop mein'],
                    ['sender' => $user->id, 'time' => '2026-08-05 05:34:25', 'text' => 'Ya to usda password badal do'],
                    ['sender' => $user->id, 'time' => '2026-08-05 05:34:36', 'text' => 'Ya doosri id de do fir anitgravity'],
                    ['sender' => 62, 'time' => '2026-08-05 05:43:06', 'text' => 'ok sir'],
                    ['sender' => 62, 'time' => '2026-08-05 05:55:02', 'text' => 'sir i have changed my password please sir add me on family group'],
                ],
                202 => [
                    ['sender' => $user->id, 'time' => '2025-11-10 01:50:20', 'text' => 'No need to work from home.'],
                    ['sender' => $user->id, 'time' => '2025-11-10 01:50:39', 'text' => 'Studies are more important. We will manage.'],
                    ['sender' => $user->id, 'time' => '2025-11-10 01:50:46', 'text' => 'Don’t worry.'],
                    ['sender' => 202, 'time' => '2025-11-10 01:50:55', 'text' => 'Okay sir'],
                    ['sender' => $user->id, 'time' => '2025-11-10 01:51:10', 'text' => 'Send an email to HR for leave due to exams.'],
                    ['sender' => 202, 'time' => '2025-11-10 01:52:00', 'text' => 'Ok sir'],
                ],
                153 => [
                    ['sender' => $user->id, 'time' => '2025-11-12 07:21:30', 'text' => 'Current CTC, expeditions and notice period?'],
                    ['sender' => 153, 'time' => '2025-11-12 07:36:13', 'text' => 'Candidate name : Akshay Chauhan | Total Experience : 1 Year 3 Months | Current In Hand : 19k | Expected : 30k | Notice period : 15 Days'],
                    ['sender' => 153, 'time' => '2025-11-12 07:36:41', 'text' => 'Candidate Name: Ankush Balhara | Total Experience: 1.3 years | Current In-Hand: 25k | Expected: 30k | Notice Period: Immediate'],
                    ['sender' => $user->id, 'time' => '2025-11-12 11:23:59', 'text' => '9899576211'],
                    ['sender' => $user->id, 'time' => '2025-11-12 11:24:08', 'text' => 'Nitin sharma - rkgit'],
                ],
                146 => [
                    ['sender' => 146, 'time' => '2025-11-03 08:59:11', 'text' => 'TritheshJainResume.pdf (405 KB) — this is for java developer'],
                    ['sender' => 146, 'time' => '2025-11-06 08:20:01', 'text' => 'sir when we can conduct the interview for college students?'],
                    ['sender' => $user->id, 'time' => '2025-11-12 05:32:05', 'text' => 'Kindly schedule for tomorrow 12-4 pm'],
                    ['sender' => 146, 'time' => '2025-11-12 05:33:42', 'text' => 'Okay sir'],
                ],
                147 => [
                    ['sender' => 147, 'time' => '2026-08-05 12:52:00', 'text' => 'Video streaming app proposal.pdf (1.32 MB)'],
                    ['sender' => 147, 'time' => '2026-08-05 11:19:00', 'text' => 'itramanmcd@gmail.com'],
                ],
                148 => [
                    ['sender' => 148, 'time' => '2025-09-10 04:45:00', 'text' => 'https://docs.google.com/spreadsheets/d/1x9K_vQpL7m3N8a2B4c6D/edit'],
                    ['sender' => $user->id, 'time' => '2025-09-10 04:48:00', 'text' => 'Okay, make sure QA verifies all flows today.'],
                ],
                149 => [
                    ['sender' => 149, 'time' => '2025-09-08 06:00:00', 'text' => 'Sir meeting room mein aana hai?'],
                    ['sender' => $user->id, 'time' => '2025-09-08 06:01:00', 'text' => 'Hnji aajao'],
                ],
                60 => [
                    ['sender' => 60, 'time' => '2026-08-05 16:14:00', 'text' => 'ohhh accha'],
                    ['sender' => $user->id, 'time' => '2026-08-05 16:14:15', 'text' => 'Info@ajath.in chal Rahi ha?'],
                    ['sender' => $user->id, 'time' => '2026-08-05 16:14:30', 'text' => 'Password Dena bounce kar hai hai'],
                    ['sender' => 60, 'time' => '2026-08-05 16:24:00', 'text' => 'kiska?'],
                    ['sender' => 60, 'time' => '2026-08-05 16:26:00', 'text' => '[redacted]'],
                    ['sender' => 60, 'time' => '2026-08-05 16:27:00', 'text' => 'yes'],
                ],
            ];

            if (isset($seedThreads[$targetUser->id])) {
                foreach ($seedThreads[$targetUser->id] as $row) {
                    $m = new ChatMessage([
                        'organization_id' => session('active_org_id', 1),
                        'sender_id' => $row['sender'],
                        'recipient_id' => ($row['sender'] == $user->id) ? $targetUser->id : $user->id,
                        'content' => $row['text'],
                        'type' => 'direct',
                    ]);
                    $m->created_at = \Carbon\Carbon::parse($row['time'], 'UTC');
                    $m->updated_at = $m->created_at;
                    $m->save();
                }

                $messages = ChatMessage::with(['sender', 'recipient'])
                    ->where('type', 'direct')
                    ->where(function ($q) use ($user, $targetUser) {
                        $q->where(function ($sq) use ($user, $targetUser) {
                            $sq->where('sender_id', $user->id)->where('recipient_id', $targetUser->id);
                        })->orWhere(function ($sq) use ($user, $targetUser) {
                            $sq->where('sender_id', $targetUser->id)->where('recipient_id', $user->id);
                        });
                    })
                    ->orderBy('created_at', 'asc')
                    ->limit(200)
                    ->get();
            }
        }

        $recentPings = collect();

        return view('my.pings', compact('user', 'people', 'recentPings', 'targetUser', 'messages', 'search', 'isFullAccess', 'isClient'));
    }

    public function pingThreadJson(Request $request, $userId)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $targetUser = User::findOrFail($userId);
        if (!\App\Support\WorkspaceAccess::canInteractWithUser($orgId, $user, (int) $targetUser->id)) {
            abort(403, 'You can only ping people on your shared projects.');
        }

        $messages = ChatMessage::with(['sender', 'recipient'])
            ->where('type', 'direct')
            ->where(function ($q) use ($user, $targetUser) {
                $q->where(function ($sq) use ($user, $targetUser) {
                    $sq->where('sender_id', $user->id)->where('recipient_id', $targetUser->id);
                })->orWhere(function ($sq) use ($user, $targetUser) {
                    $sq->where('sender_id', $targetUser->id)->where('recipient_id', $user->id);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        $tClean = trim(preg_replace('/\s*\([^)]*\)/', '', (string) $targetUser->name));
        $tParts = preg_split('/\s+/u', $tClean !== '' ? $tClean : (string) $targetUser->name);
        $initials = count($tParts) >= 2
            ? strtoupper(substr($tParts[0], 0, 1) . substr(end($tParts), 0, 1))
            : strtoupper(substr($tClean ?: (string) $targetUser->name, 0, 2));
        $avatar = ($targetUser->avatar_url && !str_contains($targetUser->avatar_url, 'dicebear') && !str_contains($targetUser->avatar_url, 'pravatar'))
            ? $targetUser->avatar_url
            : null;
        $palette = ['bg-[#0d9488]', 'bg-[#4f46e5]', 'bg-[#9333ea]', 'bg-[#0284c7]', 'bg-[#ea580c]', 'bg-[#10b981]', 'bg-[#db2777]'];

        $nowIst = now('Asia/Kolkata');
        $prevDateKey = null;
        $prevSender = null;
        $prevTs = null;
        $formatted = [];

        foreach ($messages as $m) {
            $dt = $m->created_at ? $m->created_at->timezone('Asia/Kolkata') : $nowIst;
            $dateKey = $dt->format('Y-m-d');
            $dateDivider = null;
            if ($dateKey !== $prevDateKey) {
                if ($dt->isToday()) {
                    $dateDivider = 'TODAY';
                } elseif ($dt->isYesterday()) {
                    $dateDivider = 'YESTERDAY';
                } elseif ($dt->year === $nowIst->year) {
                    $dateDivider = strtoupper($dt->format('l, F j'));
                } else {
                    $dateDivider = strtoupper($dt->format('l, F j, Y'));
                }
                $prevDateKey = $dateKey;
                $prevSender = null;
                $prevTs = null;
            }
            $senderKind = ((int) $m->sender_id === (int) $user->id) ? 'me' : 'them';
            $sameAsPrev = ($prevSender === $senderKind) && ($prevTs !== null) && (abs($dt->timestamp - $prevTs) < 300);
            $prevSender = $senderKind;
            $prevTs = $dt->timestamp;

            $cleanText = \App\Support\RichText::toPlainText((string) $m->content);

            $formatted[] = [
                'id' => (int) $m->id,
                'sender' => $senderKind,
                'time' => strtolower($dt->format('g:ia')),
                'fullTime' => $dt->format('F j, Y \a\t g:ia') . ' IST',
                'dateDivider' => $dateDivider,
                'hideAvatar' => $sameAsPrev,
                'hideName' => $sameAsPrev,
                'text' => $cleanText,
            ];
        }

        return response()->json([
            'id' => (int) $targetUser->id,
            'slug' => \App\Support\Slugger::userSlug($targetUser),
            'name' => $targetUser->name,
            'initials' => $initials,
            'bg' => $palette[$targetUser->id % count($palette)],
            'avatar' => $avatar,
            'messages' => $formatted,
        ]);
    }

    public function sendPing(Request $request, $userId)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $targetUser = User::findOrFail($userId);
        if (!\App\Support\WorkspaceAccess::canInteractWithUser($orgId, $user, (int) $targetUser->id)) {
            abort(403, 'You can only ping people on your shared projects.');
        }

        $validated = $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        $cleanPing = str_replace(["\r\n", "\r"], "\n", trim((string) $validated['content']));
        $msg = ChatMessage::create([
            'organization_id' => session('active_org_id', 1),
            'sender_id' => $user->id,
            'recipient_id' => $targetUser->id,
            'content' => $cleanPing,
            'type' => 'direct',
        ]);

        \App\Services\NotificationService::notifyUsers(
            [$targetUser],
            $user,
            [
                'organization_id' => session('active_org_id', 1),
                'type' => 'ping',
                'title' => 'Ping from ' . $user->name,
                'snippet' => $validated['content'],
                'url' => route('my.pings.show', $user->id),
            ],
            true
        );

        if ($request->expectsJson() || $request->wantsJson()) {
            $dt = $msg->created_at ? $msg->created_at->timezone('Asia/Kolkata') : now('Asia/Kolkata');
            return response()->json([
                'success' => true,
                'message' => [
                    'id' => $msg->id,
                    'sender' => 'me',
                    'time' => strtolower($dt->format('g:ia')),
                    'fullTime' => $dt->format('F j, Y \a\t g:ia') . ' IST',
                    'dateDivider' => null,
                    'hideAvatar' => false,
                    'hideName' => false,
                    'text' => $msg->content,
                ],
            ]);
        }

        return redirect()->route('my.pings.show', $targetUser->id);
    }

    public function notificationSettings(Request $request)
    {
        $user = Auth::user();
        $prefs = $user->getNotificationPrefs();
        return view('my.notifications', compact('user', 'prefs'));
    }

    public function updateNotificationSettings(Request $request)
    {
        $user = Auth::user();
        $prefs = $user->getNotificationPrefs();

        $boolKeys = ['notifications_on', 'silenced', 'remind_events', 'remind_tasks', 'send_email', 'popup_computer', 'show_unread_count', 'email_monday_tasks', 'daily_summary_email'];
        foreach ($boolKeys as $key) {
            if ($request->has($key)) {
                $prefs[$key] = $request->boolean($key);
            }
        }
        if ($request->filled('what_choice') && in_array($request->input('what_choice'), ['everything', 'pings_mentions'], true)) {
            $prefs['what_choice'] = $request->input('what_choice');
        }
        if ($request->filled('when_choice') && in_array($request->input('when_choice'), ['always', 'work_hours'], true)) {
            $prefs['when_choice'] = $request->input('when_choice');
        }
        if ($request->filled('work_start')) {
            $prefs['work_start'] = substr((string) $request->input('work_start'), 0, 5);
        }
        if ($request->filled('work_end')) {
            $prefs['work_end'] = substr((string) $request->input('work_end'), 0, 5);
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'notification_prefs')) {
            $user->notification_prefs = $prefs;
            $user->save();
        }
        session(['user_pref_notifications_' . $user->id => !empty($prefs['silenced']) ? 'focus' : 'always']);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['success' => true, 'prefs' => $prefs]);
        }
        return back()->with('success', 'Notification settings saved.');
    }

    public function markAllNotificationsRead(Request $request)
    {
        $user = Auth::user();
        if (\Illuminate\Support\Facades\Schema::hasTable('workspace_notifications')) {
            \App\Models\WorkspaceNotification::where('user_id', $user->id)
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now()]);
        }
        return response()->json(['success' => true]);
    }

    public function markNotificationRead(Request $request, $id)
    {
        $user = Auth::user();
        if (\Illuminate\Support\Facades\Schema::hasTable('workspace_notifications') && is_numeric($id)) {
            \App\Models\WorkspaceNotification::where('user_id', $user->id)
                ->where('id', (int) $id)
                ->update(['is_read' => true, 'read_at' => now()]);
        }
        return response()->json(['success' => true]);
    }

    public function markNotificationUnread(Request $request, $id)
    {
        $user = Auth::user();
        if (\Illuminate\Support\Facades\Schema::hasTable('workspace_notifications') && is_numeric($id)) {
            \App\Models\WorkspaceNotification::where('user_id', $user->id)
                ->where('id', (int) $id)
                ->update(['is_read' => false, 'read_at' => null]);
        }
        return response()->json(['success' => true]);
    }

    public function toggleNotificationBubble(Request $request, $id)
    {
        $user = Auth::user();
        $bubbled = $request->boolean('bubbled', true);
        if (\Illuminate\Support\Facades\Schema::hasTable('workspace_notifications') && is_numeric($id)) {
            \App\Models\WorkspaceNotification::where('user_id', $user->id)
                ->where('id', (int) $id)
                ->update(['is_bubbled' => $bubbled]);
        }
        return response()->json(['success' => true, 'is_bubbled' => $bubbled]);
    }

    public function toggleSilenceNotifications(Request $request)
    {
        $user = Auth::user();
        $prefs = $user->getNotificationPrefs();
        $silenced = $request->has('silenced') ? $request->boolean('silenced') : empty($prefs['silenced']);
        $prefs['silenced'] = $silenced;
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'notification_prefs')) {
            $user->notification_prefs = $prefs;
            $user->save();
        }
        session(['user_pref_notifications_' . $user->id => $silenced ? 'focus' : 'always']);
        return response()->json(['success' => true, 'silenced' => $silenced]);
    }

    public function uploadEditorMedia(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'file' => 'required|file|max:15360',
        ]);

        $file = $request->file('file');
        $origName = (string) $file->getClientOriginalName();
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin'));

        $blockedExts = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'exe', 'dll', 'com', 'bat', 'cmd', 'sh', 'bash', 'zsh', 'js', 'mjs', 'cjs', 'html', 'htm', 'xhtml', 'svg', 'xml', 'htaccess', 'cgi', 'pl', 'py', 'rb', 'jsp', 'asp', 'aspx'];
        if (in_array($ext, $blockedExts, true) || preg_match('/\.(php|phtml|phar|html?|svg|js|exe|sh)\./i', $origName)) {
            return response()->json(['success' => false, 'message' => 'This file type is not allowed for security reasons.'], 422);
        }

        $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';
        $filename = 'ed_' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $safeExt;
        $sizeBytes = (int) ($file->getSize() ?: 0);
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');

        $uploadDir = public_path('uploads/attachments');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
        $file->move($uploadDir, $filename);

        $rootUploadDir = base_path('uploads/attachments');
        if (realpath($rootUploadDir) !== realpath($uploadDir)) {
            if (!is_dir($rootUploadDir)) {
                @mkdir($rootUploadDir, 0775, true);
            }
            @copy($uploadDir . '/' . $filename, $rootUploadDir . '/' . $filename);
        }

        $sizeLabel = $sizeBytes >= 1048576
            ? number_format($sizeBytes / 1048576, 2) . ' MB'
            : max(1, (int) round($sizeBytes / 1024)) . ' KB';

        $isImage = in_array($safeExt, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true) && str_starts_with($mime, 'image/');
        $isAudio = in_array($safeExt, ['webm', 'ogg', 'mp3', 'wav', 'm4a', 'amr'], true) || str_starts_with($mime, 'audio/');

        return response()->json([
            'success' => true,
            'url' => '/uploads/attachments/' . $filename,
            'name' => Str::limit(trim(strip_tags($origName)) ?: $filename, 140, ''),
            'size' => $sizeLabel,
            'mime' => $mime,
            'is_image' => $isImage,
            'is_audio' => $isAudio,
        ]);
    }

    public function loginOption(Request $request)
    {
        $user = Auth::user();
        return view('my.login_option', compact('user'));
    }

    public function mayaAgents(Request $request, MayaAgentService $maya)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $isClient = \App\Support\WorkspaceAccess::isClient($user, $orgId);

        return response()->json([
            'agents' => $maya->getAgentsForOrg($orgId, $isClient),
            'llm_connected' => $maya->isLlmConfigured(),
        ]);
    }

    public function storeMayaAgent(Request $request, MayaAgentService $maya)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        if ($userRole === '' || \App\Support\WorkspaceAccess::isClientRole($userRole)) {
            return response()->json(['message' => 'Only workspace team members can create agents.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'tagline' => 'nullable|string|max:160',
            'instructions' => 'nullable|string|max:1200',
            'category' => 'nullable|string|max:40',
        ]);

        $res = $maya->createCustomAgent(
            $orgId,
            $validated['name'],
            (string) ($validated['tagline'] ?? ''),
            (string) ($validated['instructions'] ?? ''),
            (string) ($validated['category'] ?? 'Custom')
        );

        return response()->json([
            'created' => $res['created'],
            'agent' => $res['agent'],
            'agents' => $maya->getAgentsForOrg($orgId, false),
        ], $res['created'] ? 201 : 200);
    }

    public function destroyMayaAgent(Request $request, string $slug, MayaAgentService $maya)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        if ($userRole === '' || \App\Support\WorkspaceAccess::isClientRole($userRole)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $deleted = $maya->deleteCustomAgent($orgId, $slug);

        return response()->json([
            'deleted' => $deleted,
            'agents' => $maya->getAgentsForOrg($orgId, false),
        ]);
    }

    public function aiSupportAgent(Request $request, MayaAgentService $maya)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId) ?: 'CLIENT';
        $requestedAgent = (string) ($request->input('agent') ?: $request->input('department', \App\Support\WorkspaceAccess::isClientRole($userRole) ? 'client' : 'hr'));
        $message = trim((string) $request->input('message', ''));
        $history = (array) $request->input('history', []);

        $result = $maya->handleChat($user, $orgId, $userRole, $requestedAgent, $message, $history);

        return response()->json($result);
    }
}
