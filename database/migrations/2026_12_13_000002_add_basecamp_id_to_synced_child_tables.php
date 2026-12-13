<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['discussion_comments', 'task_comments', 'checkin_answers', 'schedule_events'] as $tbl) {
            if (Schema::hasTable($tbl) && !Schema::hasColumn($tbl, 'basecamp_id')) {
                Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                    $table->string('basecamp_id', 64)->nullable()->after('id');
                    $table->index('basecamp_id', $tbl . '_basecamp_id_idx');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['discussion_comments', 'task_comments', 'checkin_answers', 'schedule_events'] as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'basecamp_id')) {
                Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                    $table->dropIndex($tbl . '_basecamp_id_idx');
                    $table->dropColumn('basecamp_id');
                });
            }
        }
    }
};
