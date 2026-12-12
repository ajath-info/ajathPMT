<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Slugger
{
    private const RESERVED = [
        'new', 'create', 'edit', 'directory', 'settings', 'list', 'all', 'user', 'users',
        'clients', 'json', 'trash', 'search', 'admin', 'status', 'tools', 'doors',
        'tasks', 'discussions', 'messages', 'docs', 'chat', 'campfire', 'schedule',
        'calendar', 'kanban', 'gauge', 'people', 'checkins', 'invoices', 'email-forwards',
        'invitations', 'toggle-pin', 'color', 'archive', 'unarchive', 'update', 'restore',
        'comments', 'bulk', 'visibility', 'needles', 'questions', 'enrollees', 'hill',
        'toggle', 'assign', 'read', 'unread', 'bubble', 'silence', 'mark-all-read',
        'root', 'item', 'folder',
    ];

    public const TEMPLATE_SLUGS = [
        '1' => 'client-project-template',
        '2' => 'software-development-template',
        '3' => 'website-launch-template',
        '4' => 'marketing-campaign-template',
        '5' => 'employee-onboarding-template',
        '6' => 'quarterly-sprint-template',
    ];

    /** @var array<int, string>|null */
    private static ?array $projectIdToSlug = null;
    /** @var array<string, int>|null */
    private static ?array $projectSlugToId = null;

    /** @var array<int, string>|null */
    private static ?array $orgIdToSlug = null;
    /** @var array<string, int>|null */
    private static ?array $orgSlugToId = null;

    /** @var array<int, string>|null */
    private static ?array $userIdToSlug = null;
    /** @var array<string, int>|null */
    private static ?array $userSlugToId = null;

    /** @var array<int, string> */
    private static array $discussionIdToSlug = [];
    /** @var array<string, int> */
    private static array $discussionKeyToId = [];

    /** @var array<int, string> */
    private static array $taskIdToSlug = [];
    /** @var array<string, int> */
    private static array $taskKeyToId = [];

    /** @var array<int, string> */
    private static array $docIdToSlug = [];
    /** @var array<string, int> */
    private static array $docKeyToId = [];

    public static function flushCache(): void
    {
        self::$projectIdToSlug = null;
        self::$projectSlugToId = null;
        self::$orgIdToSlug = null;
        self::$orgSlugToId = null;
        self::$userIdToSlug = null;
        self::$userSlugToId = null;
        self::$discussionIdToSlug = [];
        self::$discussionKeyToId = [];
        self::$taskIdToSlug = [];
        self::$taskKeyToId = [];
        self::$docIdToSlug = [];
        self::$docKeyToId = [];
    }

    /**
     * Strictly clean slug: lowercase a-z, 0-9, single hyphens only. Never purely numeric or reserved.
     */
    public static function clean(?string $text, string $fallback = 'item', int $maxLen = 72): string
    {
        $raw = trim((string) ($text ?? ''));
        $raw = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');
        $raw = preg_replace('/[\/\\\\_\.\+:]+/', ' ', $raw) ?? $raw;

        $slug = Str::slug($raw, '-');
        $slug = strtolower(preg_replace('/[^a-z0-9-]+/', '-', $slug) ?? '');
        $slug = trim(preg_replace('/-+/', '-', $slug) ?? '', '-');

        if (strlen($slug) > $maxLen) {
            $slug = substr($slug, 0, $maxLen);
            $lastDash = strrpos($slug, '-');
            if ($lastDash !== false && $lastDash >= (int) ($maxLen * 0.5)) {
                $slug = substr($slug, 0, $lastDash);
            }
            $slug = trim($slug, '-');
        }

        if ($slug === '' || ctype_digit($slug)) {
            $slug = $slug === '' ? $fallback : ($fallback . '-' . $slug);
        }

        if (in_array($slug, self::RESERVED, true)) {
            $slug = $fallback . '-' . $slug;
        }

        return $slug;
    }

    public static function isValidSlug(?string $slug): bool
    {
        if ($slug === null || $slug === '') {
            return false;
        }
        if (ctype_digit($slug) || in_array($slug, self::RESERVED, true)) {
            return false;
        }

        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
    }

    public static function uniqueFor(string $table, ?string $text, string $fallback = 'item', ?int $ignoreId = null, array $scope = []): string
    {
        $base = self::clean($text, $fallback);
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'slug')) {
            return $base;
        }

        $candidate = $base;
        $counter = 2;
        while (true) {
            $q = DB::table($table)->where('slug', $candidate);
            foreach ($scope as $col => $val) {
                $q->where($col, $val);
            }
            if ($ignoreId !== null) {
                $q->where('id', '!=', $ignoreId);
            }
            if (!$q->exists()) {
                return $candidate;
            }
            $candidate = $base . '-' . $counter;
            $counter++;
        }
    }

    private static function loadProjects(): void
    {
        if (self::$projectIdToSlug !== null) {
            return;
        }
        self::$projectIdToSlug = [];
        self::$projectSlugToId = [];
        if (!Schema::hasTable('projects') || !Schema::hasColumn('projects', 'slug')) {
            return;
        }
        $rows = DB::table('projects')->select('id', 'name', 'slug')->get();
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $slug = (string) ($row->slug ?? '');
            if (!self::isValidSlug($slug)) {
                $slug = self::uniqueFor('projects', (string) $row->name, 'project', $id);
                DB::table('projects')->where('id', $id)->update(['slug' => $slug]);
            }
            self::$projectIdToSlug[$id] = $slug;
            self::$projectSlugToId[$slug] = $id;
        }
    }

    private static function loadOrgs(): void
    {
        if (self::$orgIdToSlug !== null) {
            return;
        }
        self::$orgIdToSlug = [];
        self::$orgSlugToId = [];
        if (!Schema::hasTable('organizations') || !Schema::hasColumn('organizations', 'slug')) {
            return;
        }
        $rows = DB::table('organizations')->select('id', 'name', 'slug')->get();
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $slug = (string) ($row->slug ?? '');
            if (!self::isValidSlug($slug)) {
                $slug = self::uniqueFor('organizations', (string) $row->name, 'workspace', $id);
                DB::table('organizations')->where('id', $id)->update(['slug' => $slug]);
            }
            self::$orgIdToSlug[$id] = $slug;
            self::$orgSlugToId[$slug] = $id;
        }
    }

    private static function loadUsers(): void
    {
        if (self::$userIdToSlug !== null) {
            return;
        }
        self::$userIdToSlug = [];
        self::$userSlugToId = [];
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'slug')) {
            return;
        }
        $rows = DB::table('users')->select('id', 'name', 'email', 'slug')->get();
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $slug = (string) ($row->slug ?? '');
            if (!self::isValidSlug($slug)) {
                $src = trim((string) $row->name) ?: explode('@', (string) $row->email)[0];
                $slug = self::uniqueFor('users', $src, 'member', $id);
                DB::table('users')->where('id', $id)->update(['slug' => $slug]);
            }
            self::$userIdToSlug[$id] = $slug;
            self::$userSlugToId[$slug] = $id;
        }
    }

    public static function projectSlug(mixed $value): string
    {
        if ($value instanceof \App\Models\Project) {
            $id = (int) $value->id;
            if (self::isValidSlug($value->slug)) {
                self::$projectIdToSlug[$id] = $value->slug;
                self::$projectSlugToId[$value->slug] = $id;
                return $value->slug;
            }
            $value = $id;
        }
        $str = (string) $value;
        if (!ctype_digit($str)) {
            return $str;
        }
        $id = (int) $str;
        self::loadProjects();
        if (isset(self::$projectIdToSlug[$id])) {
            return self::$projectIdToSlug[$id];
        }
        $row = DB::table('projects')->select('id', 'name', 'slug')->where('id', $id)->first();
        if (!$row) {
            return $str;
        }
        $slug = self::isValidSlug($row->slug) ? $row->slug : self::uniqueFor('projects', (string) $row->name, 'project', $id);
        if ($slug !== $row->slug) {
            DB::table('projects')->where('id', $id)->update(['slug' => $slug]);
        }
        self::$projectIdToSlug[$id] = $slug;
        self::$projectSlugToId[$slug] = $id;
        return $slug;
    }

    public static function resolveProjectId(mixed $key): ?int
    {
        if ($key instanceof \App\Models\Project) {
            return (int) $key->id;
        }
        $str = trim((string) $key);
        if ($str === '') {
            return null;
        }
        if (ctype_digit($str)) {
            return (int) $str;
        }
        self::loadProjects();
        $lower = strtolower($str);
        if (isset(self::$projectSlugToId[$lower])) {
            return self::$projectSlugToId[$lower];
        }
        if (Schema::hasTable('projects') && Schema::hasColumn('projects', 'slug')) {
            $id = DB::table('projects')->where('slug', $lower)->value('id');
            if ($id) {
                self::$projectSlugToId[$lower] = (int) $id;
                self::$projectIdToSlug[(int) $id] = $lower;
                return (int) $id;
            }
        }
        return null;
    }

    public static function orgSlug(mixed $value): string
    {
        if ($value instanceof \App\Models\Organization) {
            if (self::isValidSlug($value->slug)) {
                return $value->slug;
            }
            $value = $value->id;
        }
        $str = (string) $value;
        if (!ctype_digit($str)) {
            return $str;
        }
        self::loadOrgs();
        return self::$orgIdToSlug[(int) $str] ?? $str;
    }

    public static function resolveOrgId(mixed $key): ?int
    {
        $str = trim((string) $key);
        if ($str === '') {
            return null;
        }
        if (ctype_digit($str)) {
            return (int) $str;
        }
        self::loadOrgs();
        return self::$orgSlugToId[strtolower($str)] ?? null;
    }

    public static function userSlug(mixed $value): string
    {
        if ($value instanceof \App\Models\User) {
            $id = (int) $value->id;
            if (self::isValidSlug($value->slug)) {
                self::$userIdToSlug[$id] = $value->slug;
                self::$userSlugToId[$value->slug] = $id;
                return $value->slug;
            }
            $value = $id;
        }
        $str = (string) $value;
        if (!ctype_digit($str)) {
            return $str;
        }
        $id = (int) $str;
        self::loadUsers();
        if (isset(self::$userIdToSlug[$id])) {
            return self::$userIdToSlug[$id];
        }
        $row = DB::table('users')->select('id', 'name', 'email', 'slug')->where('id', $id)->first();
        if (!$row) {
            return $str;
        }
        $src = trim((string) $row->name) ?: explode('@', (string) $row->email)[0];
        $slug = self::isValidSlug($row->slug) ? $row->slug : self::uniqueFor('users', $src, 'member', $id);
        if ($slug !== $row->slug && Schema::hasColumn('users', 'slug')) {
            DB::table('users')->where('id', $id)->update(['slug' => $slug]);
        }
        self::$userIdToSlug[$id] = $slug;
        self::$userSlugToId[$slug] = $id;
        return $slug;
    }

    public static function resolveUserId(mixed $key): ?int
    {
        if ($key instanceof \App\Models\User) {
            return (int) $key->id;
        }
        $str = trim((string) $key);
        if ($str === '') {
            return null;
        }
        if (ctype_digit($str)) {
            return (int) $str;
        }
        self::loadUsers();
        $lower = strtolower($str);
        if (isset(self::$userSlugToId[$lower])) {
            return self::$userSlugToId[$lower];
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'slug')) {
            $id = DB::table('users')->where('slug', $lower)->value('id');
            if ($id) {
                self::$userSlugToId[$lower] = (int) $id;
                self::$userIdToSlug[(int) $id] = $lower;
                return (int) $id;
            }
        }
        return null;
    }

    public static function discussionSlug(mixed $value): string
    {
        if ($value instanceof \App\Models\Discussion) {
            if (self::isValidSlug($value->slug)) {
                self::$discussionIdToSlug[(int) $value->id] = $value->slug;
                return $value->slug;
            }
            $value = $value->id;
        }
        $str = (string) $value;
        if (!ctype_digit($str)) {
            return $str;
        }
        $id = (int) $str;
        if (isset(self::$discussionIdToSlug[$id])) {
            return self::$discussionIdToSlug[$id];
        }
        if (!Schema::hasTable('discussions') || !Schema::hasColumn('discussions', 'slug')) {
            return $str;
        }
        $row = DB::table('discussions')->select('id', 'project_id', 'title', 'slug')->where('id', $id)->first();
        if (!$row) {
            return $str;
        }
        $slug = self::isValidSlug($row->slug)
            ? $row->slug
            : self::uniqueFor('discussions', (string) $row->title, 'message', $id, ['project_id' => $row->project_id]);
        if ($slug !== $row->slug) {
            DB::table('discussions')->where('id', $id)->update(['slug' => $slug]);
        }
        self::$discussionIdToSlug[$id] = $slug;
        return $slug;
    }

    public static function resolveDiscussionId(mixed $key, ?int $projectId = null): ?int
    {
        $str = trim((string) $key);
        if ($str === '') {
            return null;
        }
        if (ctype_digit($str)) {
            return (int) $str;
        }
        $lower = strtolower($str);
        $cacheKey = ($projectId ?? 0) . ':' . $lower;
        if (isset(self::$discussionKeyToId[$cacheKey])) {
            return self::$discussionKeyToId[$cacheKey];
        }
        if (!Schema::hasTable('discussions') || !Schema::hasColumn('discussions', 'slug')) {
            return null;
        }
        $q = DB::table('discussions')->where('slug', $lower);
        if ($projectId !== null) {
            $q->where('project_id', $projectId);
        }
        $id = $q->value('id');
        if ($id) {
            self::$discussionKeyToId[$cacheKey] = (int) $id;
            self::$discussionIdToSlug[(int) $id] = $lower;
            return (int) $id;
        }
        return null;
    }

    public static function taskSlug(mixed $value): string
    {
        if ($value instanceof \App\Models\Task) {
            if (self::isValidSlug($value->slug)) {
                self::$taskIdToSlug[(int) $value->id] = $value->slug;
                return $value->slug;
            }
            $value = $value->id;
        }
        $str = (string) $value;
        if (!ctype_digit($str)) {
            return $str;
        }
        $id = (int) $str;
        if (isset(self::$taskIdToSlug[$id])) {
            return self::$taskIdToSlug[$id];
        }
        if (!Schema::hasTable('tasks') || !Schema::hasColumn('tasks', 'slug')) {
            return $str;
        }
        $row = DB::table('tasks')->select('id', 'project_id', 'title', 'slug')->where('id', $id)->first();
        if (!$row) {
            return $str;
        }
        $slug = self::isValidSlug($row->slug)
            ? $row->slug
            : self::uniqueFor('tasks', (string) $row->title, 'todo', $id, ['project_id' => $row->project_id]);
        if ($slug !== $row->slug) {
            DB::table('tasks')->where('id', $id)->update(['slug' => $slug]);
        }
        self::$taskIdToSlug[$id] = $slug;
        return $slug;
    }

    public static function resolveTaskId(mixed $key, ?int $projectId = null): ?int
    {
        $str = trim((string) $key);
        if ($str === '') {
            return null;
        }
        if (ctype_digit($str)) {
            return (int) $str;
        }
        $lower = strtolower($str);
        $cacheKey = ($projectId ?? 0) . ':' . $lower;
        if (isset(self::$taskKeyToId[$cacheKey])) {
            return self::$taskKeyToId[$cacheKey];
        }
        if (!Schema::hasTable('tasks') || !Schema::hasColumn('tasks', 'slug')) {
            return null;
        }
        $q = DB::table('tasks')->where('slug', $lower);
        if ($projectId !== null) {
            $q->where('project_id', $projectId);
        }
        $id = $q->value('id');
        if ($id) {
            self::$taskKeyToId[$cacheKey] = (int) $id;
            self::$taskIdToSlug[(int) $id] = $lower;
            return (int) $id;
        }
        return null;
    }

    public static function documentSlug(mixed $value): string
    {
        if ($value instanceof \App\Models\Document) {
            if (self::isValidSlug($value->slug)) {
                self::$docIdToSlug[(int) $value->id] = $value->slug;
                return $value->slug;
            }
            $value = $value->id;
        }
        $str = (string) $value;
        if (!ctype_digit($str)) {
            return $str;
        }
        $id = (int) $str;
        if (isset(self::$docIdToSlug[$id])) {
            return self::$docIdToSlug[$id];
        }
        if (!Schema::hasTable('documents') || !Schema::hasColumn('documents', 'slug')) {
            return $str;
        }
        $row = DB::table('documents')->select('id', 'project_id', 'title', 'slug')->where('id', $id)->first();
        if (!$row) {
            return $str;
        }
        $slug = self::isValidSlug($row->slug)
            ? $row->slug
            : self::uniqueFor('documents', (string) $row->title, 'file', $id, ['project_id' => $row->project_id]);
        if ($slug !== $row->slug) {
            DB::table('documents')->where('id', $id)->update(['slug' => $slug]);
        }
        self::$docIdToSlug[$id] = $slug;
        return $slug;
    }

    public static function resolveDocumentId(mixed $key, ?int $projectId = null): ?int
    {
        $str = trim((string) $key);
        if ($str === '') {
            return null;
        }
        if (ctype_digit($str)) {
            return (int) $str;
        }
        $lower = strtolower($str);
        $cacheKey = ($projectId ?? 0) . ':' . $lower;
        if (isset(self::$docKeyToId[$cacheKey])) {
            return self::$docKeyToId[$cacheKey];
        }
        if (!Schema::hasTable('documents') || !Schema::hasColumn('documents', 'slug')) {
            return null;
        }
        $q = DB::table('documents')->where('slug', $lower);
        if ($projectId !== null) {
            $q->where('project_id', $projectId);
        }
        $id = $q->value('id');
        if ($id) {
            self::$docKeyToId[$cacheKey] = (int) $id;
            self::$docIdToSlug[(int) $id] = $lower;
            return (int) $id;
        }
        return null;
    }

    public static function templateSlug(mixed $value): string
    {
        $str = trim((string) $value);
        return self::TEMPLATE_SLUGS[$str] ?? self::clean($str, 'template');
    }

    public static function resolveTemplateId(mixed $key): string
    {
        $str = strtolower(trim((string) $key));
        $flipped = array_flip(self::TEMPLATE_SLUGS);
        return $flipped[$str] ?? $str;
    }

    /**
     * Rewrite any stored internal URL string (e.g. in workspace_notifications) from legacy numeric IDs to clean slug URLs.
     */
    public static function rewriteUrlString(?string $url): string
    {
        $raw = trim((string) ($url ?? ''));
        if ($raw === '') {
            return '/';
        }

        $parsed = parse_url($raw);
        $path = $parsed['path'] ?? '/';
        $query = $parsed['query'] ?? '';
        $qArr = [];
        if ($query !== '') {
            parse_str($query, $qArr);
        }

        if (preg_match('#^/projects/(\d+)/discussions/(\d+)(/.*)?$#', $path, $m)) {
            $path = '/projects/' . self::projectSlug($m[1]) . '/discussions/' . self::discussionSlug($m[2]) . ($m[3] ?? '');
        } elseif (preg_match('#^/projects/(\d+)/tasks/(\d+)(/.*)?$#', $path, $m)) {
            $path = '/projects/' . self::projectSlug($m[1]) . '/tasks/' . self::taskSlug($m[2]) . ($m[3] ?? '');
        } elseif (preg_match('#^/projects/(\d+)/docs$#', $path, $m)) {
            $pSlug = self::projectSlug($m[1]);
            if (!empty($qArr['doc_id'])) {
                $dSlug = self::documentSlug($qArr['doc_id']);
                unset($qArr['doc_id']);
                $path = '/projects/' . $pSlug . '/docs/item/' . $dSlug;
            } elseif (!empty($qArr['folder'])) {
                $fSlug = self::clean((string) $qArr['folder'], 'folder');
                $fileParam = $qArr['file'] ?? null;
                unset($qArr['folder'], $qArr['file']);
                $path = '/projects/' . $pSlug . '/docs/folder/' . $fSlug . ($fileParam ? '/' . self::clean((string) $fileParam, 'file') : '');
            } else {
                $path = '/projects/' . $pSlug . '/docs';
            }
        } elseif (preg_match('#^/projects/(\d+)(/.*)?$#', $path, $m)) {
            $path = '/projects/' . self::projectSlug($m[1]) . ($m[2] ?? '');
        } elseif (preg_match('#^/pings/(\d+)(/.*)?$#', $path, $m)) {
            $path = '/pings/' . self::userSlug($m[1]) . ($m[2] ?? '');
        }

        if ($path === '/my/activity' && ($qArr['scope'] ?? null) === 'all') {
            unset($qArr['scope']);
            $path = '/activity/all';
        } elseif ($path === '/my/activity' && !empty($qArr['user_id'])) {
            $uSlug = self::userSlug($qArr['user_id']);
            unset($qArr['user_id']);
            $path = '/activity/user/' . $uSlug;
        } elseif ($path === '/my/tasks' && !empty($qArr['user_id'])) {
            $uSlug = self::userSlug($qArr['user_id']);
            unset($qArr['user_id']);
            $path = '/tasks/user/' . $uSlug;
        }

        $query = http_build_query($qArr);

        $prefix = '';
        if (!empty($parsed['scheme']) && !empty($parsed['host'])) {
            $prefix = $parsed['scheme'] . '://' . $parsed['host'] . (!empty($parsed['port']) ? ':' . $parsed['port'] : '');
        }

        return $prefix . $path . ($query !== '' ? '?' . $query : '');
    }
}
