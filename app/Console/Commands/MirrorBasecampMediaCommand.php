<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Services\BasecampMediaMirrorService;
use Illuminate\Console\Command;

class MirrorBasecampMediaCommand extends Command
{
    protected $signature = 'basecamp:mirror-media
                            {--org=1 : Target organization ID}
                            {--scope=all : all | active}
                            {--project= : Optional single project slug, local ID, or Basecamp ID}
                            {--max-mb=50 : Maximum single attachment size in MB}
                            {--images-only : Mirror only inline preview images (skip file download links)}';

    protected $description = 'Download and locally host all inline Basecamp blob images and attachments under public/uploads/basecamp/ via official Basecamp OAuth API';

    public function handle(BasecampMediaMirrorService $service): int
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $org = Organization::find((int) $this->option('org')) ?? Organization::firstOrFail();
        $scope = (string) ($this->option('scope') ?: 'all');
        $project = $this->option('project') ? (string) $this->option('project') : null;
        $maxMb = (int) ($this->option('max-mb') ?: 50);
        $imagesOnly = (bool) $this->option('images-only');

        try {
            $stats = $service->mirrorAll(
                $org,
                $scope,
                $project,
                $maxMb,
                $imagesOnly,
                fn (string $line) => $this->line($line)
            );

            $this->info('Basecamp media mirror COMPLETE: ' . json_encode($stats));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Basecamp media mirror failed: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
