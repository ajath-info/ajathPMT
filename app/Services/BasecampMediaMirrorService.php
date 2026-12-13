<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BasecampMediaMirrorService
{
    private const USER_AGENT = 'Ajath Workspace Sync (support@ajath.com)';

    /**
     * Strict allowlist regex for Basecamp blob URLs ONLY (prevents SSRF / touching non-blob links).
     */
    public const BLOB_URL_REGEX = '~https?://(?:(?:preview|storage)\.(?:app\.|3\.)?basecamp\.com|3\.basecampapi\.com)/(\d+)/blobs/([A-Za-z0-9_-]+)/(previews|download)(/[^\s"\'<>)]*)?~i';

    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/bmp' => 'bmp',
        'image/avif' => 'avif',
        'image/tiff' => 'tiff',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/json' => 'json',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'application/x-rar-compressed' => 'rar',
        'application/vnd.rar' => 'rar',
        'application/gzip' => 'gz',
        'application/x-7z-compressed' => '7z',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/vnd.apple.pages' => 'pages',
        'application/vnd.apple.numbers' => 'numbers',
        'application/vnd.apple.keynote' => 'key',
        'application/rtf' => 'rtf',
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov',
        'video/webm' => 'webm',
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav',
        'audio/mp4' => 'm4a',
        'audio/ogg' => 'ogg',
        'application/vnd.android.package-archive' => 'apk',
    ];

    private const SAFE_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif', 'tiff', 'ico',
        'pdf', 'txt', 'csv', 'json', 'md', 'rtf', 'log',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
        'pages', 'numbers', 'key',
        'zip', 'rar', 'gz', 'tar', '7z',
        'mp4', 'mov', 'webm', 'm4v', 'mp3', 'wav', 'm4a', 'ogg', 'aac',
        'psd', 'ai', 'fig', 'sketch', 'xd', 'eps',
        'apk', 'ipa', 'aab', 'dmg', 'sql', 'bin',
    ];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif', 'tiff'];

    private string $accessToken = '';
    private ?Organization $org = null;
    private int $maxBytes = 52428800; // 50 MB default
    private bool $imagesOnly = false;
    /** @var callable|null */
    private $customDownloader = null;

    /** @var array<string, string|null> */
    private array $blobCache = [];

    public function __construct(private BasecampOAuthSyncService $oauthService)
    {
    }

    public function setCustomDownloader(?callable $downloader): void
    {
        $this->customDownloader = $downloader;
    }

    /**
     * Mirror Basecamp blob URLs across all rich content tables to public/uploads/basecamp/.
     */
    public function mirrorAll(
        Organization $org,
        string $scope = 'all',
        ?string $projectFilter = null,
        int $maxMb = 50,
        bool $imagesOnly = false,
        ?callable $log = null
    ): array {
        $this->org = $org;
        $this->maxBytes = max(1, $maxMb) * 1024 * 1024;
        $this->imagesOnly = $imagesOnly;

        $cfg = BasecampOAuthSyncService::getOAuthConfig($org);
        $this->accessToken = $cfg['access_token'];
        if ($this->accessToken === '') {
            throw new \RuntimeException('No Basecamp OAuth access token configured. Connect Basecamp on /adminland/import?tab=api first.');
        }

        $emit = static function (string $msg) use ($log): void {
            if ($log) {
                $log($msg);
            }
        };

        $this->ensureStorageDirProtected();

        $projectIds = $this->resolveTargetProjectIds((int) $org->id, $scope, $projectFilter);
        if ($projectIds !== null && empty($projectIds)) {
            throw new \RuntimeException("No matching projects found for scope={$scope}, project=" . ($projectFilter ?? 'all'));
        }

        $stats = [
            'rows_scanned' => 0,
            'rows_updated' => 0,
            'urls_replaced' => 0,
            'blobs_downloaded' => 0,
            'blobs_reused' => 0,
            'blobs_oversized' => 0,
            'blobs_failed' => 0,
            'bytes_downloaded' => 0,
        ];

        $targets = [
            ['table' => 'discussions', 'col' => 'content', 'proj_join' => null],
            ['table' => 'discussion_comments', 'col' => 'content', 'proj_join' => ['discussions', 'discussion_comments.discussion_id', 'discussions.id']],
            ['table' => 'tasks', 'col' => 'description', 'proj_join' => null],
            ['table' => 'task_comments', 'col' => 'content', 'proj_join' => ['tasks', 'task_comments.task_id', 'tasks.id']],
            ['table' => 'documents', 'col' => 'content', 'proj_join' => null],
            ['table' => 'chat_messages', 'col' => 'content', 'proj_join' => null],
        ];

        foreach ($targets as $t) {
            $table = $t['table'];
            $col = $t['col'];
            $join = $t['proj_join'];

            $q = DB::table($table)
                ->select("{$table}.id", "{$table}.{$col} as body")
                ->where("{$table}.{$col}", 'like', '%/blobs/%');

            if ($join !== null) {
                [$parentTable, $fk, $pk] = $join;
                $q->join($parentTable, $fk, '=', $pk);
                if ($projectIds !== null) {
                    $q->whereIn("{$parentTable}.project_id", $projectIds);
                }
            } elseif ($projectIds !== null) {
                $q->whereIn("{$table}.project_id", $projectIds);
            }

            $totalRows = (clone $q)->count();
            if ($totalRows === 0) {
                $emit("{$table}.{$col}: 0 rows with Basecamp blobs.");
                continue;
            }

            $emit("{$table}.{$col}: scanning {$totalRows} rows...");
            $processed = 0;

            $q->orderBy("{$table}.id")->chunkById(100, function ($rows) use ($table, $col, &$stats, &$processed, $totalRows, $emit) {
                foreach ($rows as $row) {
                    $processed++;
                    $stats['rows_scanned']++;
                    $original = (string) ($row->body ?? '');
                    if ($original === '' || !str_contains($original, '/blobs/')) {
                        continue;
                    }

                    $replacedCount = 0;
                    $updated = $this->rewriteHtmlBlobs($original, $stats, $replacedCount);

                    if ($replacedCount > 0 && $updated !== $original) {
                        DB::table($table)->where('id', $row->id)->update([$col => $updated]);
                        $stats['rows_updated']++;
                        $stats['urls_replaced'] += $replacedCount;
                    }

                    if ($processed % 15 === 0 || $processed === $totalRows) {
                        $emit(sprintf(
                            '  [%s] %d/%d rows | downloaded=%d reused=%d oversized=%d failed=%d (%.1f MB)',
                            $table,
                            $processed,
                            $totalRows,
                            $stats['blobs_downloaded'],
                            $stats['blobs_reused'],
                            $stats['blobs_oversized'],
                            $stats['blobs_failed'],
                            $stats['bytes_downloaded'] / 1048576
                        ));
                    }
                }
            }, "{$table}.id", 'id');
        }

        return $stats;
    }

    /**
     * Rewrite all Basecamp blob URLs in an HTML string to local /uploads/basecamp/... paths.
     */
    public function rewriteHtmlBlobs(string $html, array &$stats, int &$replacedCount = 0): string
    {
        if (!str_contains($html, '/blobs/')) {
            return $html;
        }

        $result = preg_replace_callback(self::BLOB_URL_REGEX, function (array $m) use (&$stats, &$replacedCount): string {
            $rawMatch = $m[0];
            $accountId = $m[1];
            $blobUuid = $m[2];
            $kind = strtolower($m[3]); // 'previews' or 'download'
            $restRaw = $m[4] ?? '';

            if ($this->imagesOnly && $kind !== 'previews') {
                return $rawMatch;
            }

            // Decode HTML entities like &amp; before making HTTP requests
            $restDecoded = html_entity_decode($restRaw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $localUrl = $this->mirrorBlob($accountId, $blobUuid, $kind, $restDecoded, $stats);
            if ($localUrl !== null) {
                $replacedCount++;
                return $localUrl;
            }

            return $rawMatch;
        }, $html);

        return is_string($result) ? $result : $html;
    }

    /**
     * Download (or reuse) a single Basecamp blob via official 3.basecampapi.com OAuth API.
     */
    public function mirrorBlob(string $accountId, string $blobUuid, string $kind, string $restPath, array &$stats): ?string
    {
        $bucket = $kind === 'previews' ? 'previews' : 'files';
        $safeUuid = preg_replace('/[^A-Za-z0-9_-]/', '', $blobUuid) ?: '';
        if ($safeUuid === '') {
            return null;
        }

        $cacheKey = "{$bucket}:{$safeUuid}";
        if (array_key_exists($cacheKey, $this->blobCache)) {
            if ($this->blobCache[$cacheKey] !== null) {
                $stats['blobs_reused']++;
            }
            return $this->blobCache[$cacheKey];
        }

        $shard = substr(strtolower($safeUuid), 0, 2);
        $relDir = "uploads/basecamp/{$bucket}/{$shard}";
        $absDir = public_path($relDir);

        // Reuse existing mirrored file on disk (100% idempotent across runs)
        if (is_dir($absDir)) {
            $existing = glob($absDir . DIRECTORY_SEPARATOR . $safeUuid . '.*');
            if (empty($existing)) {
                $existing = glob($absDir . DIRECTORY_SEPARATOR . $safeUuid . '-*');
            }
            if (!empty($existing)) {
                foreach ($existing as $cand) {
                    if (is_file($cand) && !str_ends_with($cand, '.part') && filesize($cand) > 0) {
                        $webUrl = '/' . $relDir . '/' . basename($cand);
                        $this->blobCache[$cacheKey] = $webUrl;
                        $stats['blobs_reused']++;
                        return $webUrl;
                    }
                }
            }
        }

        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }

        $pathOnly = explode('?', $restPath, 2)[0];
        $apiUrls = [];
        if ($kind === 'previews') {
            $apiUrls[] = "https://3.basecampapi.com/{$accountId}/blobs/{$safeUuid}/previews/full";
            $apiUrls[] = "https://3.basecampapi.com/{$accountId}/blobs/{$safeUuid}/download/file";
        } else {
            $cleanRest = $pathOnly !== '' ? $pathOnly : '/file';
            $apiUrls[] = "https://3.basecampapi.com/{$accountId}/blobs/{$safeUuid}/download{$cleanRest}";
            if ($cleanRest !== '/file') {
                $apiUrls[] = "https://3.basecampapi.com/{$accountId}/blobs/{$safeUuid}/download/file";
            }
        }

        $tmpPath = $absDir . DIRECTORY_SEPARATOR . $safeUuid . '.' . Str::random(8) . '.part';
        $wasOversized = false;

        foreach ($apiUrls as $apiUrl) {
            @unlink($tmpPath);
            $res = $this->downloadToFile($apiUrl, $tmpPath);
            if ($res === null) {
                continue;
            }
            if (!empty($res['oversized'])) {
                @unlink($tmpPath);
                $wasOversized = true;
                break;
            }

            clearstatcache(true, $tmpPath);
            $size = is_file($tmpPath) ? (int) filesize($tmpPath) : 0;
            if ($size <= 0) {
                @unlink($tmpPath);
                continue;
            }
            if ($size > $this->maxBytes) {
                @unlink($tmpPath);
                $wasOversized = true;
                break;
            }

            $ct = strtolower(trim(explode(';', (string) ($res['content_type'] ?? ''))[0]));
            $cd = (string) ($res['content_disposition'] ?? '');

            // Never save HTML error/login pages as mirrored attachments
            if ($ct === 'text/html' || $ct === 'application/xhtml+xml') {
                @unlink($tmpPath);
                continue;
            }

            // For preview images, verify it's actually an image (by Content-Type or magic bytes)
            $detectedImgExt = $this->detectImageExtensionFromFile($tmpPath);
            if ($kind === 'previews' && !str_starts_with($ct, 'image/') && $detectedImgExt === null) {
                @unlink($tmpPath);
                continue;
            }

            $origName = $this->extractFilename($cd, $pathOnly);
            $ext = $this->resolveSafeExtension($ct, $origName, $detectedImgExt, $kind === 'previews');

            if ($kind === 'previews') {
                $finalName = "{$safeUuid}.{$ext}";
            } else {
                $baseSlug = $this->cleanBaseSlug($origName);
                $finalName = $baseSlug !== '' ? "{$safeUuid}-{$baseSlug}.{$ext}" : "{$safeUuid}.{$ext}";
            }

            $finalAbs = $absDir . DIRECTORY_SEPARATOR . $finalName;
            if (!@rename($tmpPath, $finalAbs)) {
                @unlink($tmpPath);
                continue;
            }
            @chmod($finalAbs, 0644);

            $webUrl = '/' . $relDir . '/' . $finalName;
            $this->blobCache[$cacheKey] = $webUrl;
            $stats['blobs_downloaded']++;
            $stats['bytes_downloaded'] += $size;
            return $webUrl;
        }

        @unlink($tmpPath);
        $this->blobCache[$cacheKey] = null;
        if ($wasOversized) {
            $stats['blobs_oversized'] = ($stats['blobs_oversized'] ?? 0) + 1;
        } else {
            $stats['blobs_failed']++;
        }
        return null;
    }

    /**
     * Leak-free native cURL streaming downloader (explicit curl_close + fclose in finally)
     * so open file descriptors stay constant even on strict ulimit -n=100 shared hosting.
     * Immediately aborts downloads larger than $this->maxBytes via CURLOPT_PROGRESSFUNCTION.
     *
     * @return array{status:int,content_type:string,content_disposition:string,oversized?:bool}|null
     */
    private function downloadToFile(string $url, string $tmpPath, int $attempt = 0): ?array
    {
        if ($this->customDownloader !== null) {
            return ($this->customDownloader)($url, $tmpPath, $this->maxBytes);
        }

        $fp = @fopen($tmpPath, 'wb');
        if ($fp === false) {
            return null;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            fclose($fp);
            @unlink($tmpPath);
            return null;
        }

        $headers = [];
        $rateRemaining = null;
        $retryAfter = null;
        $abortedOversize = false;
        $maxBytes = $this->maxBytes;
        $status = 0;
        $curlErrno = 0;

        try {
            curl_setopt_array($ch, [
                CURLOPT_FILE => $fp,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_NOSIGNAL => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $this->accessToken,
                    'User-Agent: ' . self::USER_AGENT,
                ],
                CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers, &$rateRemaining, &$retryAfter): int {
                    $len = strlen($line);
                    $trimmed = trim($line);
                    if ($trimmed === '') {
                        return $len;
                    }
                    if (stripos($trimmed, 'HTTP/') === 0) {
                        // Reset per-hop headers when following 302 redirects
                        $headers = [];
                        return $len;
                    }
                    if (str_contains($trimmed, ':')) {
                        [$k, $v] = explode(':', $trimmed, 2);
                        $lk = strtolower(trim($k));
                        $val = trim($v);
                        $headers[$lk] = $val;
                        if ($lk === 'x-ratelimit-remaining') {
                            $rateRemaining = (int) $val;
                        } elseif ($lk === 'retry-after') {
                            $retryAfter = (int) $val;
                        }
                    }
                    return $len;
                },
                CURLOPT_NOPROGRESS => false,
                CURLOPT_PROGRESSFUNCTION => static function ($resource, $dlTotal, $dlNow) use ($maxBytes, &$abortedOversize): int {
                    if (($dlTotal > 0 && $dlTotal > $maxBytes) || $dlNow > $maxBytes) {
                        $abortedOversize = true;
                        return 1; // Non-zero aborts transfer immediately (CURLE_ABORTED_BY_CALLBACK)
                    }
                    return 0;
                },
            ]);

            curl_exec($ch);
            $curlErrno = curl_errno($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        } finally {
            curl_close($ch);
            fflush($fp);
            fclose($fp);
        }

        if ($abortedOversize) {
            @unlink($tmpPath);
            return [
                'status' => $status,
                'content_type' => (string) ($headers['content-type'] ?? ''),
                'content_disposition' => (string) ($headers['content-disposition'] ?? ''),
                'oversized' => true,
            ];
        }

        if ($curlErrno !== 0) {
            @unlink($tmpPath);
            if ($attempt < 2) {
                sleep(2 * ($attempt + 1));
                return $this->downloadToFile($url, $tmpPath, $attempt + 1);
            }
            return null;
        }

        if ($status === 401 && $attempt === 0 && $this->org) {
            @unlink($tmpPath);
            try {
                $this->accessToken = $this->oauthService->refreshAccessToken($this->org);
                return $this->downloadToFile($url, $tmpPath, 1);
            } catch (\Throwable) {
                return null;
            }
        }

        if ($status === 429 && $attempt < 4) {
            @unlink($tmpPath);
            $wait = max(3, min(30, (int) ($retryAfter ?: 8)));
            sleep($wait);
            return $this->downloadToFile($url, $tmpPath, $attempt + 1);
        }

        if ($status >= 500 && $attempt < 2) {
            @unlink($tmpPath);
            sleep(2);
            return $this->downloadToFile($url, $tmpPath, $attempt + 1);
        }

        if ($status < 200 || $status >= 300) {
            @unlink($tmpPath);
            return null;
        }

        if ($rateRemaining !== null && $rateRemaining < 25) {
            sleep(3);
        }

        return [
            'status' => $status,
            'content_type' => (string) ($headers['content-type'] ?? ''),
            'content_disposition' => (string) ($headers['content-disposition'] ?? ''),
        ];
    }

    private function resolveTargetProjectIds(int $orgId, string $scope, ?string $projectFilter): ?array
    {
        if ($projectFilter !== null && trim($projectFilter) !== '') {
            $val = trim($projectFilter);
            return Project::where('organization_id', $orgId)
                ->where(function ($q) use ($val) {
                    $q->where('slug', $val)
                        ->orWhere('basecamp_id', $val);
                    if (ctype_digit($val)) {
                        $q->orWhere('id', (int) $val);
                    }
                })
                ->pluck('id')
                ->all();
        }

        if ($scope === 'active') {
            return Project::where('organization_id', $orgId)
                ->where('status', 'ACTIVE')
                ->pluck('id')
                ->all();
        }

        return null; // All projects
    }

    private function extractFilename(string $contentDisposition, string $urlPath): string
    {
        if ($contentDisposition !== '') {
            if (preg_match("/filename\\*=UTF-8''([^;\\r\\n]+)/i", $contentDisposition, $m)) {
                return trim(rawurldecode($m[1]), "\"' ");
            }
            if (preg_match('/filename="([^"]+)"/i', $contentDisposition, $m)) {
                return trim($m[1]);
            }
            if (preg_match('/filename=([^;\\r\\n]+)/i', $contentDisposition, $m)) {
                return trim($m[1], "\"' ");
            }
        }

        $base = basename(rawurldecode($urlPath));
        if ($base !== '' && $base !== 'full' && $base !== 'file' && $base !== 'download') {
            return $base;
        }

        return '';
    }

    private function resolveSafeExtension(string $contentType, string $origName, ?string $detectedImgExt, bool $preferImage): string
    {
        if ($detectedImgExt !== null && in_array($detectedImgExt, self::IMAGE_EXTENSIONS, true)) {
            return $detectedImgExt;
        }

        if ($contentType !== '' && isset(self::MIME_TO_EXT[$contentType])) {
            return self::MIME_TO_EXT[$contentType];
        }

        if ($origName !== '') {
            $rawExt = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));
            if ($rawExt === 'jpeg') {
                $rawExt = 'jpg';
            }
            if ($rawExt !== '' && in_array($rawExt, self::SAFE_EXTENSIONS, true)) {
                return $rawExt;
            }
        }

        return $preferImage ? 'png' : 'bin';
    }

    private function detectImageExtensionFromFile(string $path): ?string
    {
        $fh = @fopen($path, 'rb');
        if (!$fh) {
            return null;
        }
        $head = (string) fread($fh, 16);
        fclose($fh);

        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return 'jpg';
        }
        if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
            return 'png';
        }
        if (str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a')) {
            return 'gif';
        }
        if (strlen($head) >= 12 && str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') {
            return 'webp';
        }
        if (str_starts_with($head, 'BM')) {
            return 'bmp';
        }

        return null;
    }

    private function cleanBaseSlug(string $filename): string
    {
        if ($filename === '') {
            return '';
        }
        $nameOnly = (string) pathinfo($filename, PATHINFO_FILENAME);
        $slug = Str::slug($nameOnly);
        return Str::limit($slug, 48, '');
    }

    private function ensureStorageDirProtected(): void
    {
        $baseDir = public_path('uploads/basecamp');
        if (!is_dir($baseDir)) {
            @mkdir($baseDir, 0755, true);
        }
        $htaccess = $baseDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, implode("\n", [
                'Options -Indexes -ExecCGI',
                '<IfModule mod_php.c>',
                '    php_flag engine off',
                '</IfModule>',
                '<IfModule mod_php8.c>',
                '    php_flag engine off',
                '</IfModule>',
                'RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar .cgi .pl .py .sh',
                '<FilesMatch "\.(?i:php|phtml|phar|shtml|cgi|pl|py|sh|exe)$">',
                '    Require all denied',
                '</FilesMatch>',
                '',
            ]));
        }
    }
}
