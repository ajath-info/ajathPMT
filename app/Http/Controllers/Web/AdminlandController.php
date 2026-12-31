<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\User;
use App\Services\BasecampImporterService;

class AdminlandController extends Controller
{
    protected BasecampImporterService $importer;

    public function __construct(BasecampImporterService $importer)
    {
        $this->importer = $importer;
    }

    /**
     * Only workspace Owners/Admins may change who is an administrator.
     * (Previously any signed-in member or client could POST here and make
     * themselves ADMIN.)
     */
    private function ensureOrgAdmin(Organization $org, $user): void
    {
        \App\Support\WorkspaceAccess::requireOrgAdmin(
            $user,
            $org->id,
            'Only Owners and Administrators can access Adminland.'
        );
    }

    public function index()
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $org = Organization::find($orgId) ?? Organization::first();
        $userRole = \App\Support\WorkspaceAccess::requireNotClient(
            $user,
            $org->id,
            'Clients cannot access Adminland.'
        );

        $admins = OrganizationMember::with('user')
            ->where('organization_id', $org->id)
            ->whereIn('role', ['OWNER', 'ADMIN'])
            ->get()
            ->filter(fn($m) => $m->user)
            ->sortBy(fn($m) => ($m->role === 'OWNER' ? '0_' : '1_') . strtolower((string) $m->user->name))
            ->unique(fn($m) => strtolower(trim((string) ($m->user->name ?? ''))))
            ->values();

        if (!\App\Support\WorkspaceAccess::isFullAccessRole($userRole)) {
            return view('adminland.member_info', compact('org', 'user', 'admins'));
        }

        $totalProjects = Project::where('organization_id', $org->id)->count();
        $activeProjects = Project::where('organization_id', $org->id)->where('status', 'ACTIVE')->count();
        $archivedProjects = Project::where('organization_id', $org->id)->where('status', 'ARCHIVED')->count();
        $trashedProjects = Project::where('organization_id', $org->id)->where('status', 'TRASHED')->count();
        $totalMembers = OrganizationMember::where('organization_id', $org->id)
            ->where(fn($q) => $q->whereNull('is_active')->orWhere('is_active', true))
            ->count();

        $owners = $admins->filter(fn($m) => $m->role === 'OWNER')->values();

        return view('adminland.index', compact(
            'org', 'user', 'userRole', 'totalProjects', 'activeProjects',
            'archivedProjects', 'trashedProjects', 'totalMembers', 'admins', 'owners'
        ));
    }

    public function administrators()
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $members = OrganizationMember::with('user')
            ->where('organization_id', $org->id)
            ->get();

        return view('adminland.administrators', compact('org', 'user', 'members'));
    }

    public function grantAdministrator(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $targetUserId = (int) $request->input('user_id');
        if ($targetUserId > 0) {
            OrganizationMember::updateOrCreate(
                ['organization_id' => $org->id, 'user_id' => $targetUserId],
                ['role' => 'ADMIN', 'joined_at' => now()]
            );
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('adminland.administrators');
    }

    public function revokeAdministrator(Request $request, $userId)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        OrganizationMember::where('organization_id', $org->id)
            ->where('user_id', (int) $userId)
            ->where('role', '!=', 'OWNER')
            ->update(['role' => 'MEMBER']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('adminland.administrators');
    }

    public function userGroups(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);
        $initialView = 'list';

        return view('adminland.groups', compact('org', 'user', 'initialView'));
    }

    public function createUserGroup(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);
        $initialView = 'new';

        return view('adminland.groups', compact('org', 'user', 'initialView'));
    }

    public function companies(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $members = OrganizationMember::with('user')
            ->where('organization_id', $org->id)
            ->where(fn($q) => $q->whereNull('is_active')->orWhere('is_active', true))
            ->get()
            ->filter(fn($m) => $m->user);

        $palette = ['bg-[#00897b]', 'bg-[#4f46e5]', 'bg-[#9333ea]', 'bg-[#0284c7]', 'bg-[#db2777]', 'bg-[#ea580c]', 'bg-[#059669]', 'bg-[#d946ef]'];
        $companyMap = [];

        $settings = is_array($org->settings) ? $org->settings : [];
        foreach ((array) ($settings['companies'] ?? []) as $savedComp) {
            $cName = trim((string) (is_array($savedComp) ? ($savedComp['name'] ?? '') : $savedComp));
            if ($cName === '' || strcasecmp($cName, $org->name) === 0) continue;
            $key = strtolower($cName);
            $companyMap[$key] = [
                'name' => $cName,
                'isClient' => (bool) (is_array($savedComp) ? ($savedComp['is_client'] ?? true) : true),
                'people' => [],
            ];
        }

        foreach ($members as $m) {
            $cName = trim((string) ($m->client_company ?? ''));
            if ($cName === '' || strcasecmp($cName, $org->name) === 0) continue;
            $key = strtolower($cName);
            if (!isset($companyMap[$key])) {
                $companyMap[$key] = [
                    'name' => $cName,
                    'isClient' => ($m->role === 'CLIENT'),
                    'people' => [],
                ];
            }
            if ($m->role === 'CLIENT') {
                $companyMap[$key]['isClient'] = true;
            }
            $u = $m->user;
            $parts = preg_split('/\s+/', trim($u->name));
            $in = count($parts) >= 2 ? strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1)) : strtoupper(substr($u->name, 0, 2));
            $companyMap[$key]['people'][] = [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'initials' => $in,
                'bg' => $palette[$u->id % count($palette)],
            ];
        }

        $projSubtitles = Project::where('organization_id', $org->id)
            ->whereNotNull('client_subtitle')
            ->where('client_subtitle', '!=', '')
            ->pluck('client_subtitle')
            ->unique();
        foreach ($projSubtitles as $sub) {
            $cName = trim((string) $sub);
            if ($cName === '' || strcasecmp($cName, $org->name) === 0 || strtolower($cName) === 'clients') continue;
            $key = strtolower($cName);
            if (!isset($companyMap[$key])) {
                $companyMap[$key] = ['name' => $cName, 'isClient' => true, 'people' => []];
            }
        }

        uasort($companyMap, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        $companies = array_values($companyMap);
        foreach ($companies as $idx => &$comp) {
            $comp['id'] = $idx + 1;
        }
        unset($comp);

        return view('adminland.companies', compact('org', 'user', 'companies'));
    }

    public function storeCompany(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return back()->with('error', 'Company name is required.');
        }

        $settings = is_array($org->settings) ? $org->settings : [];
        $list = (array) ($settings['companies'] ?? []);
        $exists = collect($list)->contains(fn($c) => strcasecmp(is_array($c) ? ($c['name'] ?? '') : (string) $c, $name) === 0);
        if (!$exists) {
            $list[] = ['name' => $name, 'is_client' => $request->boolean('is_client', true)];
            $settings['companies'] = array_values($list);
            $org->settings = $settings;
            $org->save();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'name' => $name]);
        }
        return back()->with('success', "Company '{$name}' added.");
    }

    public function updateCompany(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $oldName = trim((string) $request->input('old_name', ''));
        $newName = trim((string) $request->input('new_name', ''));
        if ($oldName === '' || $newName === '') {
            return back()->with('error', 'Both old and new company names are required.');
        }

        OrganizationMember::where('organization_id', $org->id)
            ->where('client_company', $oldName)
            ->update(['client_company' => $newName]);

        $settings = is_array($org->settings) ? $org->settings : [];
        $list = (array) ($settings['companies'] ?? []);
        $updated = false;
        foreach ($list as &$c) {
            $cur = is_array($c) ? ($c['name'] ?? '') : (string) $c;
            if (strcasecmp($cur, $oldName) === 0) {
                $c = ['name' => $newName, 'is_client' => is_array($c) ? (bool) ($c['is_client'] ?? true) : true];
                $updated = true;
            }
        }
        unset($c);
        if (!$updated) {
            $list[] = ['name' => $newName, 'is_client' => true];
        }
        $settings['companies'] = array_values($list);
        $org->settings = $settings;
        $org->save();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'name' => $newName]);
        }
        return back()->with('success', "Renamed company to '{$newName}'.");
    }

    public function destroyCompany(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $name = trim((string) $request->input('name', ''));
        if ($name !== '') {
            OrganizationMember::where('organization_id', $org->id)
                ->where('client_company', $name)
                ->update(['client_company' => null]);

            $settings = is_array($org->settings) ? $org->settings : [];
            $list = (array) ($settings['companies'] ?? []);
            $settings['companies'] = array_values(array_filter($list, function ($c) use ($name) {
                $cur = is_array($c) ? ($c['name'] ?? '') : (string) $c;
                return strcasecmp($cur, $name) !== 0;
            }));
            $org->settings = $settings;
            $org->save();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }
        return back()->with('success', "Removed company '{$name}'.");
    }

    public function renameAccount(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $validated = $request->validate(['name' => 'required|string|max:160']);
        $org->update(['name' => trim($validated['name'])]);

        return back()->with('success', 'Workspace renamed to ' . $org->name . '.');
    }

    public function trash(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $trashedProjects = Project::where('organization_id', $org->id)
            ->where('status', 'TRASHED')
            ->latest('trashed_at')
            ->get();

        $archivedProjects = Project::where('organization_id', $org->id)
            ->where('status', 'ARCHIVED')
            ->latest('archived_at')
            ->take(25)
            ->get();

        return view('adminland.trash', compact('org', 'user', 'trashedProjects', 'archivedProjects'));
    }

    public function restoreTrash(Request $request, $projectId)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $project = Project::where('organization_id', $org->id)->findOrFail($projectId);
        $project->update(['status' => 'ACTIVE', 'trashed_at' => null, 'archived_at' => null, 'archived_by' => null]);

        return back()->with('success', "Restored '{$project->name}' to active projects.");
    }

    public function storage(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $calcDirBytes = function (string $dir): array {
            $bytes = 0;
            $count = 0;
            if (!is_dir($dir)) return ['bytes' => 0, 'files' => 0];
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile()) {
                    $bytes += $file->getSize();
                    $count++;
                }
            }
            return ['bytes' => $bytes, 'files' => $count];
        };

        $publicUploads = $calcDirBytes(public_path('uploads'));
        $rootUploads = $calcDirBytes(base_path('uploads'));
        $dbDocBytes = (int) \App\Models\Document::whereHas('project', fn($q) => $q->where('organization_id', $org->id))->sum('file_size');

        $counts = [
            'projects' => Project::where('organization_id', $org->id)->count(),
            'documents' => \App\Models\Document::whereHas('project', fn($q) => $q->where('organization_id', $org->id))->count(),
            'discussions' => \App\Models\Discussion::whereHas('project', fn($q) => $q->where('organization_id', $org->id))->count(),
            'tasks' => \App\Models\Task::whereHas('project', fn($q) => $q->where('organization_id', $org->id))->count(),
            'messages' => \App\Models\ChatMessage::where('organization_id', $org->id)->count(),
        ];

        $topProjects = Project::where('organization_id', $org->id)
            ->withCount('documents')
            ->orderByDesc('documents_count')
            ->take(10)
            ->get();

        return view('adminland.storage', compact('org', 'user', 'publicUploads', 'rootUploads', 'dbDocBytes', 'counts', 'topProjects'));
    }

    public function publicItems(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $clientVisibleDocs = \App\Models\Document::with(['project', 'author'])
            ->whereHas('project', fn($q) => $q->where('organization_id', $org->id))
            ->where('is_client_visible', true)
            ->latest()
            ->take(50)
            ->get();

        $doors = \App\Models\ProjectDoor::with('project')
            ->whereHas('project', fn($q) => $q->where('organization_id', $org->id))
            ->latest()
            ->take(50)
            ->get();

        return view('adminland.public_items', compact('org', 'user', 'clientVisibleDocs', 'doors'));
    }

    public function twoFactor(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $settings = is_array($org->settings) ? $org->settings : [];
        $require2fa = (bool) ($settings['require_2fa'] ?? false);

        $members = OrganizationMember::with('user')
            ->where('organization_id', $org->id)
            ->where(fn($q) => $q->whereNull('is_active')->orWhere('is_active', true))
            ->get()
            ->filter(fn($m) => $m->user);

        return view('adminland.two_factor', compact('org', 'user', 'require2fa', 'members'));
    }

    public function updateTwoFactor(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $settings = is_array($org->settings) ? $org->settings : [];
        $settings['require_2fa'] = $request->boolean('require_2fa');
        $org->settings = $settings;
        $org->save();

        return back()->with('success', $settings['require_2fa']
            ? 'Two-factor authentication requirement enabled for ' . $org->name . '.'
            : 'Two-factor authentication requirement disabled.');
    }

    public function syncBasecampDelta(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        try {
            \Illuminate\Support\Facades\Artisan::call('basecamp:sync-delta', ['--org' => $org->id]);
            $output = trim(\Illuminate\Support\Facades\Artisan::output());
            return redirect()->route('adminland.import')->with('success', 'Basecamp 4135299 incremental delta sync complete! ' . $output);
        } catch (\Throwable $e) {
            return back()->with('error', 'Delta sync failed: ' . $e->getMessage());
        }
    }

    public function syncBasecampJson(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        try {
            $payload = null;
            if ($request->hasFile('sync_file')) {
                $file = $request->file('sync_file');
                $origName = strtolower((string) $file->getClientOriginalName());
                $bytes = (string) file_get_contents($file->getRealPath());
                if (str_ends_with($origName, '.gz')) {
                    $decoded = @gzdecode($bytes);
                    $bytes = is_string($decoded) ? $decoded : $bytes;
                }
                $payload = json_decode($bytes, true);
            } else {
                $rawBody = (string) $request->getContent();
                if ($rawBody !== '') {
                    $payload = json_decode($rawBody, true);
                }
            }

            if (!is_array($payload)) {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'error' => 'Invalid JSON payload.'], 422);
                }
                return back()->with('error', 'Invalid JSON payload. Please upload a valid .json or .json.gz export batch.');
            }

            $syncService = app(\App\Services\BasecampFullSyncService::class);
            $stats = $syncService->syncPayload($payload, (int) $org->id, (int) $user->id);

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'stats' => $stats]);
            }

            return redirect()->route('adminland.import')->with(
                'success',
                'Basecamp JSON batch synced! ' . json_encode($stats)
            );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }
            return back()->with('error', 'Basecamp JSON sync failed: ' . $e->getMessage());
        }
    }

    public function sendSmtpTest(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $validated = $request->validate([
            'test_email' => 'required|email',
        ]);

        $res = \App\Services\WorkspaceMailer::sendTestEmail($validated['test_email'], $user);
        if ($res['ok']) {
            return back()->with('success', 'Test email sent via ' . config('mail.default') . ' to ' . $validated['test_email'] . '.');
        }
        return back()->with('error', 'SMTP test failed: ' . ($res['error'] ?: 'Unknown mail error'));
    }

    public function customToolNames(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        return view('adminland.tools', compact('org', 'user'));
    }

    public function categories(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        return view('adminland.categories', compact('org', 'user'));
    }

    public function voiceNotes(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        return view('adminland.voice_notes', compact('org', 'user'));
    }

    public function personMerges(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);
        $people = User::whereHas('organizationMembers', fn($q) => $q->where('organization_id', $org->id))
            ->orderBy('name')->get();

        return view('adminland.person_merges', compact('org', 'user', 'people'));
    }

    public function retention(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        return view('adminland.retention', compact('org', 'user'));
    }

    public function templates(Request $request)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $org = Organization::findOrFail($orgId);
        \App\Support\WorkspaceAccess::requireNotClient($user, $org->id, 'Clients cannot access Templates.');
        $initialTab = $request->query('tab', 'project');
        $initialView = 'list';
        if ($request->is('template-library/todolists/new') || $request->is('template_library/todolists/new')) {
            $initialTab = 'todolists';
            $initialView = 'new_todolist';
        } elseif ($request->is('template-library/card-tables/new') || $request->is('template_library/card_tables/new')) {
            $initialTab = 'card_tables';
            $initialView = 'new_card_table';
        } elseif ($request->is('templates/new')) {
            $initialTab = 'project';
            $initialView = 'new_project';
        } elseif ($request->is('template-library/todolists') || $request->is('template_library/todolists')) {
            $initialTab = 'todolists';
        } elseif ($request->is('template-library/card-tables') || $request->is('template_library/card_tables')) {
            $initialTab = 'card_tables';
        }

        return view('adminland.templates', compact('org', 'user', 'initialTab', 'initialView'));
    }

    public function showTemplate(Request $request, $id)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $org = Organization::findOrFail($orgId);
        \App\Support\WorkspaceAccess::requireNotClient($user, $org->id, 'Clients cannot access Templates.');
        $initialTab = 'project';
        $initialView = 'detail';

        return view('adminland.templates', compact('org', 'user', 'initialTab', 'initialView'));
    }

    public function importView()
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);

        $currentMembership = OrganizationMember::where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (!in_array($currentMembership->role, ['OWNER', 'ADMIN'])) {
            abort(403, 'Only Owners and Administrators can import or export data.');
        }

        $rawOAuth = \App\Services\BasecampOAuthSyncService::getOAuthConfig($org);
        $oauthCfg = [
            'account_id' => $rawOAuth['account_id'] ?: '4135299',
            'client_id' => $rawOAuth['client_id'],
            'has_secret' => $rawOAuth['client_secret'] !== '',
            'is_connected' => $rawOAuth['access_token'] !== '',
            'connected_as' => $rawOAuth['connected_as'],
            'connected_at' => $rawOAuth['connected_at'],
            'redirect_uri' => route('adminland.basecamp.oauth.callback'),
        ];

        $userRole = $currentMembership->role;
        return view('adminland.import', compact('org', 'user', 'userRole', 'oauthCfg'));
    }

    public function saveBasecampOAuthApp(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $validated = $request->validate([
            'account_id' => 'required|string|max:40',
            'client_id' => 'required|string|max:255',
            'client_secret' => 'nullable|string|max:255',
        ]);

        $updates = [
            'account_id' => trim($validated['account_id']),
            'client_id' => trim($validated['client_id']),
        ];
        if (!empty($validated['client_secret'])) {
            $updates['client_secret'] = trim($validated['client_secret']);
        }

        \App\Services\BasecampOAuthSyncService::saveOAuthConfig($org, $updates);

        return redirect()->route('adminland.import', ['tab' => 'api'])
            ->with('success', 'Basecamp OAuth app credentials saved. Click "Connect with Basecamp" to authorize access.');
    }

    public function startBasecampOAuth(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $cfg = \App\Services\BasecampOAuthSyncService::getOAuthConfig($org);
        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            return redirect()->route('adminland.import', ['tab' => 'api'])
                ->with('error', 'Please save your Basecamp OAuth Client ID and Client Secret first.');
        }

        $state = \Illuminate\Support\Str::random(40);
        session(['basecamp_oauth_state' => $state, 'basecamp_oauth_org_id' => $org->id]);

        $authUrl = 'https://launchpad.37signals.com/authorization/new?' . http_build_query([
            'type' => 'web_server',
            'client_id' => $cfg['client_id'],
            'redirect_uri' => route('adminland.basecamp.oauth.callback'),
            'state' => $state,
        ]);

        return redirect()->away($authUrl);
    }

    public function callbackBasecampOAuth(Request $request)
    {
        $user = Auth::user();
        $orgId = session('basecamp_oauth_org_id') ?: (session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1));
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        if ($request->filled('error')) {
            return redirect()->route('adminland.import', ['tab' => 'api'])
                ->with('error', 'Basecamp authorization cancelled: ' . $request->query('error'));
        }

        $expectedState = (string) session()->pull('basecamp_oauth_state', '');
        $givenState = (string) $request->query('state', '');
        if ($expectedState !== '' && !hash_equals($expectedState, $givenState)) {
            return redirect()->route('adminland.import', ['tab' => 'api'])
                ->with('error', 'Invalid OAuth state parameter. Please click "Connect with Basecamp" again.');
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return redirect()->route('adminland.import', ['tab' => 'api'])
                ->with('error', 'Basecamp did not return an authorization code.');
        }

        try {
            $sync = app(\App\Services\BasecampOAuthSyncService::class);
            $res = $sync->exchangeAuthorizationCode($org, $code, route('adminland.basecamp.oauth.callback'));
            $who = $res['connected_as'] ?: 'Basecamp';
            return redirect()->route('adminland.import', ['tab' => 'api'])
                ->with('success', "Connected to Basecamp successfully as {$who}! You can now sync all projects.");
        } catch (\Throwable $e) {
            return redirect()->route('adminland.import', ['tab' => 'api'])
                ->with('error', 'Basecamp OAuth connection failed: ' . $e->getMessage());
        }
    }

    public function runBasecampOAuthSync(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $scope = in_array($request->input('scope'), ['active', 'archived', 'all'], true)
            ? (string) $request->input('scope')
            : 'active';
        $projectBcId = trim((string) $request->input('project_bc_id', '')) ?: null;

        try {
            $sync = app(\App\Services\BasecampOAuthSyncService::class);
            $stats = $sync->syncAccount($org, (int) $user->id, null, null, $scope, $projectBcId);
            return redirect()->route('adminland.import', ['tab' => 'api'])->with(
                'success',
                sprintf(
                    'Basecamp sync complete! %d projects, %d discussions updated, %d created, %d comments, %d tasks, %d docs, %d chats.',
                    $stats['projects_synced'],
                    $stats['discussions_updated'],
                    $stats['discussions_created'],
                    $stats['discussion_comments_synced'],
                    $stats['tasks_synced'],
                    $stats['documents_synced'],
                    $stats['chat_messages_synced']
                )
            );
        } catch (\Throwable $e) {
            return redirect()->route('adminland.import', ['tab' => 'api'])
                ->with('error', 'Basecamp OAuth sync failed: ' . $e->getMessage());
        }
    }

    public function importZip(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        $request->validate([
            'zip_file' => 'required|file|mimes:zip|max:102400', // up to 100MB
        ]);

        try {
            $file = $request->file('zip_file');
            $stats = $this->importer->importFromZip($file->getRealPath(), $org->id, $user->id);

            return redirect()->route('adminland.import')->with('success', "Import complete! Imported {$stats['projects_imported']} projects, {$stats['tasks_imported']} to-dos, {$stats['discussions_imported']} discussions, {$stats['docs_imported']} docs, and {$stats['people_imported']} people.");
        } catch (\Exception $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function importApi(Request $request)
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::findOrFail($orgId);
        $this->ensureOrgAdmin($org, $user);

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $validated = $request->validate([
            'account_id' => 'required|string|max:40',
            'api_token' => 'required|string',
        ]);

        try {
            $sync = app(\App\Services\BasecampOAuthSyncService::class);
            $stats = $sync->syncAccount($org, (int) $user->id, trim($validated['api_token']), trim($validated['account_id']), 'active');

            return redirect()->route('adminland.import', ['tab' => 'api'])->with(
                'success',
                sprintf(
                    'Basecamp API sync complete! %d projects, %d discussions updated, %d created, %d comments, %d tasks, %d docs, %d chats.',
                    $stats['projects_synced'],
                    $stats['discussions_updated'],
                    $stats['discussions_created'],
                    $stats['discussion_comments_synced'],
                    $stats['tasks_synced'],
                    $stats['documents_synced'],
                    $stats['chat_messages_synced']
                )
            );
        } catch (\Throwable $e) {
            return redirect()->route('adminland.import', ['tab' => 'api'])->with('error', 'API Sync failed: ' . $e->getMessage());
        }
    }

    public function export()
    {
        $user = Auth::user();
        $orgId = session('active_org_id');
        $org = Organization::findOrFail($orgId);

        $currentMembership = OrganizationMember::where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (!in_array($currentMembership->role, ['OWNER', 'ADMIN'])) {
            abort(403, 'Unauthorized.');
        }

        try {
            $zipPath = $this->importer->exportWorkspaceZip($org->id);
            return response()->download($zipPath)->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }
}

