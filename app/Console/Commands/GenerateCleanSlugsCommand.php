<?php

namespace App\Console\Commands;

use App\Support\Slugger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GenerateCleanSlugsCommand extends Command
{
    protected $signature = 'slugs:generate {--force : Regenerate even if slug already looks valid}';
    protected $description = 'Backfill and normalize clean alphanumeric-hyphen URL slugs across organizations, projects, users, discussions, tasks, and stored notifications';

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $stats = [];

        $stats['organizations'] = $this->backfillGlobal('organizations', 'name', 'workspace', $force);
        $stats['projects'] = $this->backfillGlobal('projects', 'name', 'project', $force);
        $stats['users'] = $this->backfillUsers($force);
        $stats['discussions'] = $this->backfillProjectScoped('discussions', 'title', 'message', $force);
        $stats['tasks'] = $this->backfillProjectScoped('tasks', 'title', 'todo', $force);
        $stats['documents'] = $this->backfillProjectScoped('documents', 'title', 'file', $force);

        Slugger::flushCache();

        $stats['notifications_rewritten'] = $this->rewriteStoredNotificationUrls();

        $this->info('Clean URL slugs generated: ' . json_encode($stats));
        return self::SUCCESS;
    }

    private function backfillGlobal(string $table, string $sourceCol, string $fallback, bool $force): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'slug')) {
            return 0;
        }
        $rows = DB::table($table)->select('id', $sourceCol, 'slug')->orderBy('id')->get();
        $used = [];
        $updated = 0;

        foreach ($rows as $row) {
            $current = (string) ($row->slug ?? '');
            if (!$force && Slugger::isValidSlug($current) && !isset($used[$current])) {
                $used[$current] = true;
                continue;
            }
            $base = Slugger::clean((string) ($row->{$sourceCol} ?? ''), $fallback);
            $cand = $base;
            $n = 2;
            while (isset($used[$cand])) {
                $cand = $base . '-' . $n;
                $n++;
            }
            $used[$cand] = true;
            if ($cand !== $current) {
                DB::table($table)->where('id', $row->id)->update(['slug' => $cand]);
                $updated++;
            }
        }

        return $updated;
    }

    private function backfillUsers(bool $force): int
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'slug')) {
            return 0;
        }
        $rows = DB::table('users')->select('id', 'name', 'email', 'slug')->orderBy('id')->get();
        $used = [];
        $updated = 0;

        foreach ($rows as $row) {
            $current = (string) ($row->slug ?? '');
            if (!$force && Slugger::isValidSlug($current) && !isset($used[$current])) {
                $used[$current] = true;
                continue;
            }
            $src = trim((string) ($row->name ?? ''));
            if ($src === '' && !empty($row->email)) {
                $src = explode('@', (string) $row->email)[0];
            }
            $base = Slugger::clean($src, 'member');
            $cand = $base;
            $n = 2;
            while (isset($used[$cand])) {
                $cand = $base . '-' . $n;
                $n++;
            }
            $used[$cand] = true;
            if ($cand !== $current) {
                DB::table('users')->where('id', $row->id)->update(['slug' => $cand]);
                $updated++;
            }
        }

        return $updated;
    }

    private function backfillProjectScoped(string $table, string $sourceCol, string $fallback, bool $force): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'slug')) {
            return 0;
        }
        $usedPerProject = [];
        $updated = 0;

        DB::table($table)
            ->select('id', 'project_id', $sourceCol, 'slug')
            ->orderBy('id')
            ->chunkById(1000, function ($rows) use ($table, $sourceCol, $fallback, $force, &$usedPerProject, &$updated) {
                $pending = [];
                foreach ($rows as $row) {
                    $pid = (int) ($row->project_id ?? 0);
                    if (!isset($usedPerProject[$pid])) {
                        $usedPerProject[$pid] = [];
                    }
                    $current = (string) ($row->slug ?? '');
                    if (!$force && Slugger::isValidSlug($current) && !isset($usedPerProject[$pid][$current])) {
                        $usedPerProject[$pid][$current] = true;
                        continue;
                    }
                    $base = Slugger::clean((string) ($row->{$sourceCol} ?? ''), $fallback);
                    $cand = $base;
                    $n = 2;
                    while (isset($usedPerProject[$pid][$cand])) {
                        $cand = $base . '-' . $n;
                        $n++;
                    }
                    $usedPerProject[$pid][$cand] = true;
                    if ($cand !== $current) {
                        $pending[$row->id] = $cand;
                    }
                }
                if (!empty($pending)) {
                    DB::transaction(function () use ($table, $pending, &$updated) {
                        foreach ($pending as $id => $slug) {
                            DB::table($table)->where('id', $id)->update(['slug' => $slug]);
                            $updated++;
                        }
                    });
                }
            });

        return $updated;
    }

    private function rewriteStoredNotificationUrls(): int
    {
        if (!Schema::hasTable('workspace_notifications')) {
            return 0;
        }
        $updated = 0;
        DB::table('workspace_notifications')->select('id', 'url')->orderBy('id')->chunkById(500, function ($rows) use (&$updated) {
            foreach ($rows as $r) {
                $orig = (string) ($r->url ?? '');
                $rewritten = Slugger::rewriteUrlString($orig);
                if ($rewritten !== $orig) {
                    DB::table('workspace_notifications')->where('id', $r->id)->update(['url' => $rewritten]);
                    $updated++;
                }
            }
        });
        return $updated;
    }
}
