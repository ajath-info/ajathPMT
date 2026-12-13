<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\User;
use App\Services\BasecampFullSyncService;
use Illuminate\Console\Command;

class SyncBasecampJsonCommand extends Command
{
    protected $signature = 'basecamp:sync-json {path : Path to .json or .json.gz export batch} {--org=1 : Target organization ID}';
    protected $description = 'Safely and idempotently sync full Basecamp JSON payload (messages, comments, todos, docs, chats, check-ins, schedule) preserving full HTML formatting';

    public function handle(BasecampFullSyncService $sync): int
    {
        $path = (string) $this->argument('path');
        if (!is_file($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }

        $raw = str_ends_with(strtolower($path), '.gz')
            ? @gzdecode((string) file_get_contents($path))
            : @file_get_contents($path);

        $payload = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($payload)) {
            $this->error('Invalid JSON payload.');
            return self::FAILURE;
        }

        $org = Organization::find((int) $this->option('org')) ?? Organization::firstOrFail();
        $fallbackUserId = (int) (User::find(1)?->id ?? User::firstOrFail()->id);

        $stats = $sync->syncPayload($payload, (int) $org->id, $fallbackUserId);
        $this->info('Basecamp JSON sync complete: ' . json_encode($stats));

        return self::SUCCESS;
    }
}
