<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('documents') && !Schema::hasColumn('documents', 'slug')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->string('slug', 190)->nullable()->after('title');
                $table->index(['project_id', 'slug'], 'documents_project_slug_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('documents') && Schema::hasColumn('documents', 'slug')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->dropIndex('documents_project_slug_idx');
                $table->dropColumn('slug');
            });
        }
    }
};
