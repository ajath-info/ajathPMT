<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'slug')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('slug', 190)->nullable()->after('name');
                $table->index('slug', 'users_slug_idx');
            });
        }

        if (Schema::hasTable('discussions') && !Schema::hasColumn('discussions', 'slug')) {
            Schema::table('discussions', function (Blueprint $table) {
                $table->string('slug', 190)->nullable()->after('title');
                $table->index(['project_id', 'slug'], 'discussions_project_slug_idx');
            });
        }

        if (Schema::hasTable('tasks') && !Schema::hasColumn('tasks', 'slug')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->string('slug', 190)->nullable()->after('title');
                $table->index(['project_id', 'slug'], 'tasks_project_slug_idx');
            });
        }

        if (Schema::hasTable('projects') && !Schema::hasColumn('projects', 'slug')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('slug', 190)->nullable()->after('name');
                $table->index('slug', 'projects_slug_idx');
            });
        }
    }

    public function down(): void
    {
        foreach (['users', 'discussions', 'tasks'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'slug')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if ($tableName === 'users') {
                        $table->dropIndex('users_slug_idx');
                    } elseif ($tableName === 'discussions') {
                        $table->dropIndex('discussions_project_slug_idx');
                    } elseif ($tableName === 'tasks') {
                        $table->dropIndex('tasks_project_slug_idx');
                    }
                    $table->dropColumn('slug');
                });
            }
        }
    }
};
