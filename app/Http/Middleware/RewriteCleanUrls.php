<?php

namespace App\Http\Middleware;

use App\Support\Slugger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RewriteCleanUrls
{
    /**
     * Legacy underscore/dirty static paths -> clean canonical hyphenated paths (301 redirect on GET).
     */
    private const LEGACY_STATIC_MAP = [
        'forgot_password' => 'forgot-password',
        'identity/login_option' => 'identity/login-option',
        'reports/hill_chart' => 'reports/hill-chart',
        'reports/todos_progress' => 'reports/todos-progress',
        'account/user_groups' => 'account/user-groups',
        'account/user_groups/new' => 'account/user-groups/new',
        'account/public_items' => 'account/public-items',
        'account/two_factor' => 'account/two-factor',
        'account/custom_tool_names' => 'account/custom-tool-names',
        'account/voice_notes' => 'account/voice-notes',
        'account/person_merges' => 'account/person-merges',
        'account/todos/mass_reassignments/new' => 'account/todos/mass-reassignments/new',
        'template_library/todolists' => 'template-library/todolists',
        'template_library/todolists/new' => 'template-library/todolists/new',
        'template_library/card_tables' => 'template-library/card-tables',
        'template_library/card_tables/new' => 'template-library/card-tables/new',
    ];

    /**
     * Known Docs & Files folder names for slug -> display-name resolution.
     */
    private const KNOWN_DOC_FOLDERS = [
        'Diwali Celebration 2023',
        'Inauguration Day 2023 kirti nagar',
        'Independence day 2023',
        'Janmaashtami 2022 team outing',
        '4TH Foundation Day Images',
        'Independence Day Celebration 2022',
        'Configuration Management (CM)',
        'Project Planning (PP)',
        'Project Monitoring and Control (PMC)',
        'Ziqqi Somalia Translation',
        'GEM/2026/B/8256474',
        'GEM/2026/B/8176205',
        'BID NO: GEM/2026/B/8159428',
        '8256474',
        '8176205',
        '8159428',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        if (!$route) {
            return $next($request);
        }

        $isSafeGet = in_array($request->getMethod(), ['GET', 'HEAD'], true)
            && !$request->expectsJson()
            && !$request->ajax()
            && !str_ends_with($request->path(), '/json');

        $path = trim($request->path(), '/');
        $uri = (string) $route->uri();
        $routeName = (string) ($route->getName() ?? '');

        // 1. Canonical 301 redirect for legacy underscore static URLs
        if ($isSafeGet && isset(self::LEGACY_STATIC_MAP[$path])) {
            $q = $request->query();
            if ($path === 'identity/login_option') {
                unset($q['current_user_id']);
            }
            return $this->canonicalRedirect($request, '/' . self::LEGACY_STATIC_MAP[$path], $q);
        }

        // 2. Canonical 301 redirect for legacy query-string URLs
        if ($isSafeGet) {
            if ($path === 'identity/login-option' && $request->has('current_user_id')) {
                $q = $request->query();
                unset($q['current_user_id']);
                return $this->canonicalRedirect($request, '/identity/login-option', $q);
            }
            if ($path === 'my/activity' && $request->query('scope') === 'all') {
                $q = $request->query();
                unset($q['scope']);
                return $this->canonicalRedirect($request, '/activity/all', $q);
            }
            if ($path === 'my/activity' && $request->filled('user_id')) {
                $q = $request->query();
                $uid = $q['user_id'];
                unset($q['user_id']);
                $slug = Slugger::userSlug($uid);
                if (Slugger::isValidSlug($slug)) {
                    return $this->canonicalRedirect($request, '/activity/user/' . $slug, $q);
                }
            }
            if ($path === 'my/tasks' && $request->filled('user_id')) {
                $q = $request->query();
                $uid = $q['user_id'];
                unset($q['user_id']);
                $slug = Slugger::userSlug($uid);
                if (Slugger::isValidSlug($slug)) {
                    return $this->canonicalRedirect($request, '/tasks/user/' . $slug, $q);
                }
            }
        }

        // 3. Resolve slug/ID route parameters AND redirect legacy numeric GET URLs to clean slug URLs
        $needsCanonicalRedirect = false;
        $canonicalSegments = explode('/', $path);
        $resolvedProjectId = null;

        // 3a. Project parameter (`id` on projects/* or `projectId`)
        $projParamName = null;
        if ($route->hasParameter('projectId')) {
            $projParamName = 'projectId';
        } elseif ($route->hasParameter('id') && (str_starts_with($uri, 'projects/') || str_starts_with($routeName, 'projects.'))) {
            $projParamName = 'id';
        }

        if ($projParamName !== null) {
            $rawProj = (string) $route->parameter($projParamName);
            $resolvedProjectId = Slugger::resolveProjectId($rawProj);
            if ($resolvedProjectId === null) {
                abort(404);
            }
            $canonicalProjSlug = Slugger::projectSlug($resolvedProjectId);
            if ($isSafeGet && (ctype_digit($rawProj) || $rawProj !== $canonicalProjSlug) && Slugger::isValidSlug($canonicalProjSlug)) {
                $needsCanonicalRedirect = true;
                $canonicalSegments = $this->replacePathSegment($canonicalSegments, $rawProj, $canonicalProjSlug);
            }
            $route->setParameter($projParamName, $resolvedProjectId);
        }

        // 3b. Legacy project subpaths with underscores/edit/query suffixes on GET
        if ($isSafeGet && $resolvedProjectId !== null) {
            $canonSlug = Slugger::projectSlug($resolvedProjectId);
            if (Slugger::isValidSlug($canonSlug)) {
                if (preg_match('#^projects/[^/]+/card_tables$#', $path)) {
                    return $this->canonicalRedirect($request, '/projects/' . $canonSlug . '/kanban', $request->query());
                }
                if (preg_match('#^projects/[^/]+/people/users/edit$#', $path)) {
                    return $this->canonicalRedirect($request, '/projects/' . $canonSlug . '/people', $request->query());
                }
                if (preg_match('#^projects/[^/]+/people/client_users/edit$#', $path)) {
                    return $this->canonicalRedirect($request, '/projects/' . $canonSlug . '/people/clients', $request->query());
                }
                if (preg_match('#^projects/[^/]+/discussions$#', $path) && $request->boolean('new')) {
                    $q = $request->query();
                    unset($q['new']);
                    return $this->canonicalRedirect($request, '/projects/' . $canonSlug . '/discussions/new', $q);
                }
                if (preg_match('#^projects/[^/]+/tasks$#', $path) && $request->filled('list')) {
                    $q = $request->query();
                    $listSlug = Slugger::clean((string) $q['list'], 'list');
                    unset($q['list']);
                    return $this->canonicalRedirect($request, '/projects/' . $canonSlug . '/tasks/list/' . $listSlug, $q);
                }
                if (preg_match('#^projects/[^/]+/docs$#', $path)) {
                    if ($request->query('view') === 'root') {
                        $q = $request->query();
                        unset($q['view']);
                        return $this->canonicalRedirect($request, '/projects/' . $canonSlug . '/docs/root', $q);
                    }
                    if ($request->filled('doc_id')) {
                        $q = $request->query();
                        $docSlug = Slugger::documentSlug($q['doc_id']);
                        if (Slugger::isValidSlug($docSlug)) {
                            unset($q['doc_id']);
                            return $this->canonicalRedirect($request, '/projects/' . $canonSlug . '/docs/item/' . $docSlug, $q);
                        }
                    }
                    if ($request->filled('folder')) {
                        $q = $request->query();
                        $folderSlug = Slugger::clean((string) $q['folder'], 'folder');
                        $fileParam = $q['file'] ?? null;
                        unset($q['folder'], $q['file']);
                        $target = '/projects/' . $canonSlug . '/docs/folder/' . $folderSlug
                            . ($fileParam ? '/' . Slugger::clean((string) $fileParam, 'file') : '');
                        return $this->canonicalRedirect($request, $target, $q);
                    }
                }
            }
        }

        // 3c. Discussion parameter (`discId`)
        if ($route->hasParameter('discId')) {
            $rawDisc = (string) $route->parameter('discId');
            $resolvedDiscId = Slugger::resolveDiscussionId($rawDisc, $resolvedProjectId);
            if ($resolvedDiscId === null) {
                abort(404);
            }
            $canonicalDiscSlug = Slugger::discussionSlug($resolvedDiscId);
            if ($isSafeGet && (ctype_digit($rawDisc) || $rawDisc !== $canonicalDiscSlug) && Slugger::isValidSlug($canonicalDiscSlug)) {
                $needsCanonicalRedirect = true;
                $canonicalSegments = $this->replacePathSegment($canonicalSegments, $rawDisc, $canonicalDiscSlug);
            }
            $route->setParameter('discId', $resolvedDiscId);
        }

        // 3d. Task parameter (`taskId`)
        if ($route->hasParameter('taskId')) {
            $rawTask = (string) $route->parameter('taskId');
            $resolvedTaskId = Slugger::resolveTaskId($rawTask, $resolvedProjectId);
            if ($resolvedTaskId === null) {
                abort(404);
            }
            $canonicalTaskSlug = Slugger::taskSlug($resolvedTaskId);
            if ($isSafeGet && (ctype_digit($rawTask) || $rawTask !== $canonicalTaskSlug) && Slugger::isValidSlug($canonicalTaskSlug)) {
                $needsCanonicalRedirect = true;
                $canonicalSegments = $this->replacePathSegment($canonicalSegments, $rawTask, $canonicalTaskSlug);
            }
            $route->setParameter('taskId', $resolvedTaskId);
        }

        // 3d-2. Document parameter (`docId`)
        if ($route->hasParameter('docId')) {
            $rawDoc = (string) $route->parameter('docId');
            $resolvedDocId = Slugger::resolveDocumentId($rawDoc, $resolvedProjectId);
            if ($resolvedDocId === null) {
                abort(404);
            }
            $canonicalDocSlug = Slugger::documentSlug($resolvedDocId);
            if ($isSafeGet && (ctype_digit($rawDoc) || $rawDoc !== $canonicalDocSlug) && Slugger::isValidSlug($canonicalDocSlug)) {
                $needsCanonicalRedirect = true;
                $canonicalSegments = $this->replacePathSegment($canonicalSegments, $rawDoc, $canonicalDocSlug);
            }
            $route->setParameter('docId', $resolvedDocId);
        }

        // 3e. User parameter (`userId` or `user`)
        $userParamName = $route->hasParameter('userId') ? 'userId' : ($route->hasParameter('user') ? 'user' : null);
        if ($userParamName !== null) {
            $rawUser = (string) $route->parameter($userParamName);
            $resolvedUserId = Slugger::resolveUserId($rawUser);
            if ($resolvedUserId === null) {
                abort(404);
            }
            $canonicalUserSlug = Slugger::userSlug($resolvedUserId);
            if ($isSafeGet && (ctype_digit($rawUser) || $rawUser !== $canonicalUserSlug) && Slugger::isValidSlug($canonicalUserSlug)) {
                $needsCanonicalRedirect = true;
                $canonicalSegments = $this->replacePathSegment($canonicalSegments, $rawUser, $canonicalUserSlug);
            }
            $route->setParameter($userParamName, $resolvedUserId);
        }

        // 3f. Organization parameter (`switch-org/{id}`)
        if ($route->hasParameter('id') && ($routeName === 'switch-org' || str_starts_with($uri, 'switch-org/'))) {
            $rawOrg = (string) $route->parameter('id');
            $resolvedOrgId = Slugger::resolveOrgId($rawOrg);
            if ($resolvedOrgId === null) {
                abort(404);
            }
            $route->setParameter('id', $resolvedOrgId);
        }

        // 3g. Template parameter (`templates/{id}`)
        if ($route->hasParameter('id') && ($routeName === 'templates.show' || str_starts_with($uri, 'templates/'))) {
            $rawTpl = (string) $route->parameter('id');
            $canonicalTpl = Slugger::templateSlug($rawTpl);
            if ($isSafeGet && ctype_digit($rawTpl) && $canonicalTpl !== $rawTpl) {
                $needsCanonicalRedirect = true;
                $canonicalSegments = $this->replacePathSegment($canonicalSegments, $rawTpl, $canonicalTpl);
            }
            $route->setParameter('id', Slugger::resolveTemplateId($rawTpl));
        }

        // Perform single clean 301 canonical redirect if any numeric ID or non-canonical slug was visited via GET
        if ($needsCanonicalRedirect) {
            $targetPath = '/' . implode('/', $canonicalSegments);
            if ($targetPath !== '/' . $path) {
                return $this->canonicalRedirect($request, $targetPath, $request->query());
            }
        }

        // 4. Bridge clean path parameters to existing controller query expectations (and strip extra route params)
        if ($path === 'activity/all') {
            $request->query->set('scope', 'all');
        }
        if ($routeName === 'my.activity.user' && $route->hasParameter('userId')) {
            $request->query->set('user_id', (int) $route->parameter('userId'));
            $route->forgetParameter('userId');
        }
        if ($routeName === 'my.tasks.user' && $route->hasParameter('userId')) {
            $request->query->set('user_id', (int) $route->parameter('userId'));
            $route->forgetParameter('userId');
        }
        if ($route->hasParameter('listSlug') && $resolvedProjectId !== null) {
            $listSlug = strtolower((string) $route->parameter('listSlug'));
            $matchedListName = null;
            if (Schema::hasTable('tasks')) {
                $names = DB::table('tasks')
                    ->where('project_id', $resolvedProjectId)
                    ->whereNotNull('list_name')
                    ->distinct()
                    ->pluck('list_name');
                foreach ($names as $ln) {
                    if (Slugger::clean((string) $ln, 'list') === $listSlug) {
                        $matchedListName = (string) $ln;
                        break;
                    }
                }
            }
            $request->query->set('list', $matchedListName ?? ucwords(str_replace('-', ' ', $listSlug)));
            $route->forgetParameter('listSlug');
        }
        if ($routeName === 'projects.docs.root') {
            $request->query->set('view', 'root');
        }
        if ($routeName === 'projects.docs.item' && $route->hasParameter('docId')) {
            $request->query->set('doc_id', (int) $route->parameter('docId'));
            $route->forgetParameter('docId');
        }
        if ($route->hasParameter('folderSlug') && $resolvedProjectId !== null) {
            $folderSlug = strtolower((string) $route->parameter('folderSlug'));
            $matchedFolder = $this->resolveFolderSlug($folderSlug, $resolvedProjectId);
            $request->query->set('folder', $matchedFolder);
            $route->forgetParameter('folderSlug');
        }
        if ($route->hasParameter('fileSlug')) {
            $fileSlug = strtolower((string) $route->parameter('fileSlug'));
            $request->query->set('file', $fileSlug);
            $route->forgetParameter('fileSlug');
        }

        return $next($request);
    }

    private function resolveFolderSlug(string $folderSlug, int $projectId): string
    {
        foreach (self::KNOWN_DOC_FOLDERS as $known) {
            if (Slugger::clean($known, 'folder') === $folderSlug) {
                return $known;
            }
        }
        if (Schema::hasTable('documents')) {
            $candidates = DB::table('documents')
                ->where('project_id', $projectId)
                ->select('title', 'folder_name')
                ->get();
            foreach ($candidates as $row) {
                foreach ([$row->folder_name, $row->title] as $cand) {
                    $c = trim((string) ($cand ?? ''));
                    if ($c !== '' && Slugger::clean($c, 'folder') === $folderSlug) {
                        return $c;
                    }
                }
            }
        }
        if (preg_match('/^folder-(\d+)$/', $folderSlug, $m)) {
            return $m[1];
        }

        return ucwords(str_replace('-', ' ', $folderSlug));
    }

    private function replacePathSegment(array $segments, string $needle, string $replacement): array
    {
        foreach ($segments as $i => $seg) {
            if ($seg === $needle) {
                $segments[$i] = $replacement;
                break;
            }
        }

        return $segments;
    }

    private function canonicalRedirect(Request $request, string $targetPath, array $query): Response
    {
        $qs = http_build_query($query);
        $url = $targetPath . ($qs !== '' ? '?' . $qs : '');

        return redirect($url, 301);
    }
}
