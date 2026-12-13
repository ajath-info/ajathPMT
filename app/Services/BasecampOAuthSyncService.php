<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class BasecampOAuthSyncService
{
    private const USER_AGENT = 'Ajath Workspace Sync (support@ajath.com)';

    /** Workspace-active Basecamp project IDs synced first with every tool */
    public const PRIORITY_PROJECT_IDS = [
        43495437, 42238171, 47295417, 10007038, 10377660, 25417019, 47706232,
        37586657, 16864090, 38184795, 23660834, 48990120, 11336531, 46034567,
        42912963, 44470500, 42052622, 44549326, 46106048, 11598622, 11482854,
        11482921, 42689857, 21364529, 38620911, 43478015, 40964431, 38993686,
        43700779, 12822775, 43319630, 14308139, 42929998, 47706932,
    ];

    private string $accessToken = '';
    private ?Organization $org = null;

    public function __construct(private BasecampFullSyncService $fullSync)
    {
    }

    public static function getOAuthConfig(Organization $org): array
    {
        $settings = is_array($org->settings) ? $org->settings : [];
        $cfg = is_array($settings['basecamp_oauth'] ?? null) ? $settings['basecamp_oauth'] : [];

        $decrypt = static function (?string $enc): string {
            if (!$enc) {
                return '';
            }
            try {
                return Crypt::decryptString($enc);
            } catch (\Throwable) {
                return '';
            }
        };

        return [
            'account_id' => (string) ($cfg['account_id'] ?? '4135299'),
            'client_id' => (string) ($cfg['client_id'] ?? ''),
            'client_secret' => $decrypt($cfg['client_secret_enc'] ?? null),
            'access_token' => $decrypt($cfg['access_token_enc'] ?? null),
            'refresh_token' => $decrypt($cfg['refresh_token_enc'] ?? null),
            'expires_at' => (string) ($cfg['expires_at'] ?? ''),
            'connected_as' => (string) ($cfg['connected_as'] ?? ''),
            'connected_at' => (string) ($cfg['connected_at'] ?? ''),
        ];
    }

    public static function saveOAuthConfig(Organization $org, array $updates): void
    {
        $settings = is_array($org->settings) ? $org->settings : [];
        $cfg = is_array($settings['basecamp_oauth'] ?? null) ? $settings['basecamp_oauth'] : [];

        if (array_key_exists('account_id', $updates)) {
            $cfg['account_id'] = trim((string) $updates['account_id']) ?: '4135299';
        }
        if (array_key_exists('client_id', $updates)) {
            $cfg['client_id'] = trim((string) $updates['client_id']);
        }
        if (!empty($updates['client_secret'])) {
            $cfg['client_secret_enc'] = Crypt::encryptString(trim((string) $updates['client_secret']));
        }
        if (!empty($updates['access_token'])) {
            $cfg['access_token_enc'] = Crypt::encryptString(trim((string) $updates['access_token']));
        }
        if (!empty($updates['refresh_token'])) {
            $cfg['refresh_token_enc'] = Crypt::encryptString(trim((string) $updates['refresh_token']));
        }
        if (array_key_exists('expires_at', $updates)) {
            $cfg['expires_at'] = (string) $updates['expires_at'];
        }
        if (array_key_exists('connected_as', $updates)) {
            $cfg['connected_as'] = (string) $updates['connected_as'];
        }
        if (array_key_exists('connected_at', $updates)) {
            $cfg['connected_at'] = (string) $updates['connected_at'];
        }

        $settings['basecamp_oauth'] = $cfg;
        $org->settings = $settings;
        $org->save();
    }

    public function exchangeAuthorizationCode(Organization $org, string $code, string $redirectUri): array
    {
        $cfg = self::getOAuthConfig($org);
        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            throw new \RuntimeException('Basecamp OAuth Client ID and Client Secret must be saved before connecting.');
        }

        $res = Http::withHeaders(['User-Agent' => self::USER_AGENT])
            ->asForm()
            ->post('https://launchpad.37signals.com/authorization/token', [
                'type' => 'web_server',
                'client_id' => $cfg['client_id'],
                'redirect_uri' => $redirectUri,
                'client_secret' => $cfg['client_secret'],
                'code' => $code,
            ]);

        if (!$res->successful()) {
            throw new \RuntimeException('Basecamp OAuth token exchange failed (HTTP ' . $res->status() . '): ' . $res->body());
        }

        $json = $res->json() ?: [];
        $accessToken = (string) ($json['access_token'] ?? '');
        $refreshToken = (string) ($json['refresh_token'] ?? '');
        $expiresIn = (int) ($json['expires_in'] ?? 1209600);
        if ($accessToken === '') {
            throw new \RuntimeException('Basecamp OAuth did not return an access_token.');
        }

        // Fetch identity & verify account access
        $connectedAs = '';
        $authInfo = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'User-Agent' => self::USER_AGENT,
        ])->get('https://launchpad.37signals.com/authorization.json');
        if ($authInfo->successful()) {
            $idData = $authInfo->json() ?: [];
            $ident = $idData['identity'] ?? [];
            $connectedAs = trim(($ident['first_name'] ?? '') . ' ' . ($ident['last_name'] ?? '') . ' (' . ($ident['email_address'] ?? '') . ')');
        }

        self::saveOAuthConfig($org, [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at' => now()->addSeconds(max(60, $expiresIn - 120))->toIso8601String(),
            'connected_as' => $connectedAs ?: 'Basecamp Connected',
            'connected_at' => now()->toIso8601String(),
        ]);

        return ['connected_as' => $connectedAs];
    }

    public function refreshAccessToken(Organization $org, string $redirectUri = ''): string
    {
        $cfg = self::getOAuthConfig($org);
        if ($cfg['refresh_token'] === '' || $cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            throw new \RuntimeException('Cannot refresh Basecamp token: missing refresh_token or client credentials.');
        }

        $params = [
            'type' => 'refresh',
            'refresh_token' => $cfg['refresh_token'],
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
        ];
        if ($redirectUri !== '') {
            $params['redirect_uri'] = $redirectUri;
        }

        $res = Http::withHeaders(['User-Agent' => self::USER_AGENT])
            ->asForm()
            ->post('https://launchpad.37signals.com/authorization/token', $params);

        if (!$res->successful()) {
            throw new \RuntimeException('Basecamp OAuth token refresh failed (HTTP ' . $res->status() . ').');
        }

        $json = $res->json() ?: [];
        $accessToken = (string) ($json['access_token'] ?? '');
        $expiresIn = (int) ($json['expires_in'] ?? 1209600);
        if ($accessToken === '') {
            throw new \RuntimeException('Basecamp OAuth refresh returned empty access_token.');
        }

        self::saveOAuthConfig($org, [
            'access_token' => $accessToken,
            'expires_at' => now()->addSeconds(max(60, $expiresIn - 120))->toIso8601String(),
        ]);

        $this->accessToken = $accessToken;
        return $accessToken;
    }

    /**
     * Run a full, resumable, idempotent Basecamp 4 REST API sync via Bearer OAuth token.
     */
    public function syncAccount(
        Organization $org,
        int $fallbackUserId,
        ?string $overrideToken = null,
        ?string $overrideAccountId = null,
        string $scope = 'all',
        ?string $onlyProjectBcId = null,
        ?callable $log = null,
        int $offset = 0
    ): array {
        $this->org = $org;
        $cfg = self::getOAuthConfig($org);
        $accountId = $overrideAccountId ?: ($cfg['account_id'] ?: '4135299');
        $this->accessToken = $overrideToken ?: $cfg['access_token'];

        if ($this->accessToken === '') {
            throw new \RuntimeException('No Basecamp OAuth access token configured. Connect Basecamp on /adminland/import first.');
        }

        $emit = static function (string $msg) use ($log): void {
            if ($log) {
                $log($msg);
            }
        };

        $baseUrl = "https://3.basecampapi.com/{$accountId}";
        $totals = [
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
        $mergeStats = static function (array &$acc, array $inc): void {
            foreach ($acc as $k => $v) {
                $acc[$k] = $v + (int) ($inc[$k] ?? 0);
            }
        };

        // 1. Sync People
        $emit('Fetching Basecamp people...');
        $people = $this->fetchAllPages("{$baseUrl}/people.json");
        if (!empty($people)) {
            $s = $this->fullSync->syncPayload(['people' => $people], (int) $org->id, $fallbackUserId);
            $mergeStats($totals, $s);
            $emit('Synced ' . count($people) . ' people.');
        }

        // 2. Fetch active + archived projects list
        $emit('Fetching Basecamp projects list...');
        $activeProjs = $this->fetchAllPages("{$baseUrl}/projects.json");
        $archivedProjs = $this->fetchAllPages("{$baseUrl}/projects.json?status=archived");
        $allProjs = array_merge($activeProjs, $archivedProjs);

        if (empty($allProjs)) {
            throw new \RuntimeException("Basecamp API returned 0 projects for account {$accountId}. Check that the OAuth token is valid and authorized for account {$accountId}.");
        }

        if ($onlyProjectBcId !== null && $onlyProjectBcId !== '') {
            $targetProjs = array_values(array_filter($allProjs, fn($p) => (string) ($p['id'] ?? '') === $onlyProjectBcId));
        } else {
            $prioritySet = array_flip(self::PRIORITY_PROJECT_IDS);
            $priorityList = [];
            $archivedList = [];
            foreach ($allProjs as $p) {
                $pid = (int) ($p['id'] ?? 0);
                if (($p['status'] ?? '') === 'active' || isset($prioritySet[$pid])) {
                    $priorityList[] = $p;
                } else {
                    $archivedList[] = $p;
                }
            }
            if ($scope === 'active') {
                $targetProjs = $priorityList;
            } elseif ($scope === 'archived') {
                $targetProjs = $archivedList;
            } else {
                $targetProjs = array_merge($priorityList, $archivedList);
            }
        }

        $totalCount = count($targetProjs);
        $offset = max(0, $offset);
        $emit("Syncing {$totalCount} Basecamp projects (scope={$scope}" . ($offset > 0 ? ", offset={$offset}" : '') . ")...");

        foreach ($targetProjs as $idx => $p) {
            if ($idx < $offset) {
                continue;
            }
            $n = $idx + 1;
            $pid = (string) ($p['id'] ?? '');
            $pName = (string) ($p['name'] ?? ('Project ' . $pid));
            $isPriority = (($p['status'] ?? '') === 'active') || in_array((int) $pid, self::PRIORITY_PROJECT_IDS, true) || ($onlyProjectBcId !== null);

            try {
            $payload = [
                'projects' => [],
                'discussions' => [],
                'discussion_comments' => [],
                'tasks' => [],
                'task_comments' => [],
                'documents' => [],
                'chat_messages' => [],
                'checkins' => [],
                'checkin_answers' => [],
                'schedule_events' => [],
            ];

            $members = $this->fetchAllPages("{$baseUrl}/projects/{$pid}/people.json", 10);
            $payload['projects'][] = [
                'id' => $pid,
                'name' => $pName,
                'description' => $p['description'] ?? '',
                'status' => $p['status'] ?? 'active',
                'created_at' => $p['created_at'] ?? null,
                'updated_at' => $p['updated_at'] ?? null,
                'members' => $members,
            ];

            foreach ((array) ($p['dock'] ?? []) as $tool) {
                if (empty($tool['enabled']) || empty($tool['url'])) {
                    continue;
                }
                $tName = (string) ($tool['name'] ?? '');
                $tTitle = (string) ($tool['title'] ?? '');
                $tBase = preg_replace('/\.json$/i', '', (string) $tool['url']);

                if ($tName === 'message_board') {
                    $msgs = $this->fetchAllPages("{$tBase}/messages.json");
                    foreach ($msgs as $m) {
                        $payload['discussions'][] = [
                            'project_bc_id' => $pid,
                            'id' => $m['id'] ?? null,
                            'subject' => $m['subject'] ?? 'Untitled',
                            'content' => $m['content'] ?? '',
                            'category' => $m['category'] ?? null,
                            'board_name' => $tTitle,
                            'visible_to_clients' => $m['visible_to_clients'] ?? false,
                            'creator' => $m['creator'] ?? null,
                            'created_at' => $m['created_at'] ?? null,
                            'updated_at' => $m['updated_at'] ?? null,
                        ];
                        if (!empty($m['comments_count']) && !empty($m['comments_url'])) {
                            $cs = $this->fetchAllPages((string) $m['comments_url']);
                            foreach ($cs as $c) {
                                $payload['discussion_comments'][] = [
                                    'discussion_bc_id' => $m['id'] ?? null,
                                    'id' => $c['id'] ?? null,
                                    'content' => $c['content'] ?? '',
                                    'creator' => $c['creator'] ?? null,
                                    'created_at' => $c['created_at'] ?? null,
                                    'updated_at' => $c['updated_at'] ?? null,
                                ];
                            }
                        }
                    }
                } elseif ($tName === 'todoset') {
                    $lists = array_merge(
                        $this->fetchAllPages("{$tBase}/todolists.json"),
                        $this->fetchAllPages("{$tBase}/todolists.json?status=archived")
                    );
                    foreach ($lists as $tl) {
                        $todosUrl = (string) ($tl['todos_url'] ?? '');
                        if ($todosUrl === '') {
                            continue;
                        }
                        $sep = str_contains($todosUrl, '?') ? '&' : '?';
                        $todos = array_merge(
                            $this->fetchAllPages($todosUrl),
                            $this->fetchAllPages($todosUrl . $sep . 'completed=true')
                        );
                        foreach ($todos as $td) {
                            $payload['tasks'][] = [
                                'project_bc_id' => $pid,
                                'id' => $td['id'] ?? null,
                                'content' => $td['content'] ?? ($td['title'] ?? ''),
                                'description' => $td['description'] ?? '',
                                'list_name' => $tl['title'] ?? 'To-dos',
                                'completed' => $td['completed'] ?? false,
                                'due_on' => $td['due_on'] ?? null,
                                'visible_to_clients' => $td['visible_to_clients'] ?? false,
                                'creator' => $td['creator'] ?? null,
                                'assignees' => $td['assignees'] ?? [],
                                'created_at' => $td['created_at'] ?? null,
                                'updated_at' => $td['updated_at'] ?? null,
                            ];
                            if (!empty($td['comments_count']) && !empty($td['comments_url'])) {
                                $tcs = $this->fetchAllPages((string) $td['comments_url']);
                                foreach ($tcs as $tc) {
                                    $payload['task_comments'][] = [
                                        'task_bc_id' => $td['id'] ?? null,
                                        'id' => $tc['id'] ?? null,
                                        'content' => $tc['content'] ?? '',
                                        'creator' => $tc['creator'] ?? null,
                                        'created_at' => $tc['created_at'] ?? null,
                                        'updated_at' => $tc['updated_at'] ?? null,
                                    ];
                                }
                            }
                        }
                    }
                } elseif ($tName === 'vault') {
                    $this->crawlVault($tBase, $pid, $payload, 0);
                } elseif ($tName === 'questionnaire') {
                    foreach ($this->fetchAllPages("{$tBase}/questions.json") as $q) {
                        $payload['checkins'][] = [
                            'project_bc_id' => $pid,
                            'id' => $q['id'] ?? null,
                            'title' => $q['title'] ?? '',
                            'schedule' => $q['schedule'] ?? null,
                            'paused' => $q['paused'] ?? false,
                            'created_at' => $q['created_at'] ?? null,
                        ];
                        if (!empty($q['answers_url'])) {
                            foreach ($this->fetchAllPages((string) $q['answers_url']) as $a) {
                                $payload['checkin_answers'][] = [
                                    'checkin_bc_id' => $q['id'] ?? null,
                                    'id' => $a['id'] ?? null,
                                    'content' => $a['content'] ?? '',
                                    'creator' => $a['creator'] ?? null,
                                    'created_at' => $a['created_at'] ?? null,
                                ];
                            }
                        }
                    }
                } elseif ($tName === 'schedule') {
                    foreach ($this->fetchAllPages("{$tBase}/entries.json") as $ev) {
                        $payload['schedule_events'][] = [
                            'project_bc_id' => $pid,
                            'id' => $ev['id'] ?? null,
                            'summary' => $ev['summary'] ?? ($ev['title'] ?? ''),
                            'description' => $ev['description'] ?? '',
                            'starts_at' => $ev['starts_at'] ?? null,
                            'ends_at' => $ev['ends_at'] ?? null,
                            'all_day' => $ev['all_day'] ?? false,
                            'creator' => $ev['creator'] ?? null,
                        ];
                    }
                } elseif ($tName === 'chat') {
                    foreach ($this->fetchAllPages("{$tBase}/lines.json", $isPriority ? 100 : 25) as $ln) {
                        $payload['chat_messages'][] = [
                            'project_bc_id' => $pid,
                            'id' => $ln['id'] ?? null,
                            'content' => $ln['content'] ?? '',
                            'attachments' => $ln['attachments'] ?? [],
                            'creator' => $ln['creator'] ?? null,
                            'created_at' => $ln['created_at'] ?? null,
                        ];
                    }
                }
            }

            $pStats = $this->fullSync->syncPayload($payload, (int) $org->id, $fallbackUserId);
            $mergeStats($totals, $pStats);
            $emit(sprintf(
                '[%d/%d] %s: +%d/%d disc, %d comments, %d tasks, %d docs, %d chats',
                $n, $totalCount, $pName,
                $pStats['discussions_created'], $pStats['discussions_updated'],
                $pStats['discussion_comments_synced'], $pStats['tasks_synced'],
                $pStats['documents_synced'], $pStats['chat_messages_synced']
            ));
            } catch (\Throwable $e) {
                $emit(sprintf('[WARN] [%d/%d] %s (%s): %s', $n, $totalCount, $pName, $pid, $e->getMessage()));
            }
            unset($payload);
        }

        return $totals;
    }

    private function crawlVault(string $vaultBase, string $projectBcId, array &$payload, int $depth): void
    {
        foreach ($this->fetchAllPages("{$vaultBase}/documents.json") as $d) {
            $payload['documents'][] = [
                'project_bc_id' => $projectBcId,
                'id' => $d['id'] ?? null,
                'title' => $d['title'] ?? 'Document',
                'content' => $d['content'] ?? '',
                'folder_name' => $d['parent']['title'] ?? null,
                'visible_to_clients' => $d['visible_to_clients'] ?? false,
                'creator' => $d['creator'] ?? null,
                'created_at' => $d['created_at'] ?? null,
                'updated_at' => $d['updated_at'] ?? null,
            ];
        }
        foreach ($this->fetchAllPages("{$vaultBase}/uploads.json") as $u) {
            $payload['documents'][] = [
                'project_bc_id' => $projectBcId,
                'id' => $u['id'] ?? null,
                'filename' => $u['filename'] ?? null,
                'title' => $u['title'] ?? ($u['filename'] ?? 'Upload'),
                'description' => $u['description'] ?? '',
                'folder_name' => $u['parent']['title'] ?? null,
                'byte_size' => $u['byte_size'] ?? null,
                'content_type' => $u['content_type'] ?? null,
                'visible_to_clients' => $u['visible_to_clients'] ?? false,
                'creator' => $u['creator'] ?? null,
                'created_at' => $u['created_at'] ?? null,
                'updated_at' => $u['updated_at'] ?? null,
            ];
        }
        if ($depth < 2) {
            foreach ($this->fetchAllPages("{$vaultBase}/vaults.json") as $sub) {
                if (!empty($sub['url'])) {
                    $subBase = preg_replace('/\.json$/i', '', (string) $sub['url']);
                    $this->crawlVault($subBase, $projectBcId, $payload, $depth + 1);
                }
            }
        }
    }

    private function fetchAllPages(string $url, int $maxPages = 250): array
    {
        $items = [];
        $next = $url;
        $page = 0;

        while ($next && $page < $maxPages) {
            $page++;
            $res = $this->requestWithRetry($next);
            if (!$res) {
                break;
            }
            $data = $res->json();
            if (is_array($data)) {
                foreach ($data as $row) {
                    $items[] = $row;
                }
            }
            $link = (string) $res->header('Link');
            if (preg_match('/<([^>]+)>;\s*rel="next"/i', $link, $m)) {
                $next = $m[1];
            } else {
                $next = null;
            }
        }

        return $items;
    }

    private function requestWithRetry(string $url, int $attempt = 0)
    {
        try {
            $res = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->get($url);
        } catch (\Throwable $e) {
            if ($attempt < 3) {
                sleep(2 * ($attempt + 1));
                return $this->requestWithRetry($url, $attempt + 1);
            }
            return null;
        }

        if ($res->status() === 401 && $attempt === 0 && $this->org) {
            try {
                $this->refreshAccessToken($this->org);
                return $this->requestWithRetry($url, 1);
            } catch (\Throwable) {
                return null;
            }
        }

        if ($res->status() === 429 && $attempt < 4) {
            $wait = max(3, min(30, (int) ($res->header('Retry-After') ?: 8)));
            sleep($wait);
            return $this->requestWithRetry($url, $attempt + 1);
        }

        if ($res->status() >= 500 && $attempt < 2) {
            sleep(2);
            return $this->requestWithRetry($url, $attempt + 1);
        }

        if (!$res->successful()) {
            return null;
        }

        $rem = $res->header('X-Ratelimit-Remaining');
        if ($rem !== null && $rem !== '' && (int) $rem < 25) {
            sleep(3);
        }

        return $res;
    }
}
