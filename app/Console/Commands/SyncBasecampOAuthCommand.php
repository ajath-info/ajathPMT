<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\User;
use App\Services\BasecampOAuthSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SyncBasecampOAuthCommand extends Command
{
    protected $signature = 'basecamp:sync-oauth
                            {--org=1 : Target organization ID}
                            {--account= : Basecamp Account ID (defaults to saved OAuth config or 4135299)}
                            {--token= : Optional Bearer OAuth access token override}
                            {--scope=all : all | active | archived}
                            {--project= : Optional single Basecamp project ID to sync}
                            {--offset=0 : Skip the first N projects in the target scope (for resuming)}';

    protected $description = 'Sync complete Basecamp 4 account data (full HTML messages, comments, to-dos, docs, check-ins, schedule, campfire) via official Basecamp OAuth 2.0 API';

    public function handle(BasecampOAuthSyncService $service): int
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $org = Organization::find((int) $this->option('org')) ?? Organization::firstOrFail();
        $fallbackUserId = (int) (User::find(1)?->id ?? User::firstOrFail()->id);
        $token = $this->option('token') ? (string) $this->option('token') : null;
        $account = $this->option('account') ? (string) $this->option('account') : null;
        $scope = (string) ($this->option('scope') ?: 'all');
        $onlyProject = $this->option('project') ? (string) $this->option('project') : null;
        $offset = max(0, (int) ($this->option('offset') ?: 0));

        try {
            $stats = $service->syncAccount(
                $org,
                $fallbackUserId,
                $token,
                $account,
                $scope,
                $onlyProject,
                fn (string $line) => $this->line($line),
                $offset
            );
            $this->info('Refreshing clean URL slugs...');
            Artisan::call('slugs:generate');
            $this->info('Basecamp OAuth sync COMPLETE: ' . json_encode($stats));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Basecamp OAuth sync failed: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
