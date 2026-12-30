<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'crm_lead_uuid')) {
                $table->string('crm_lead_uuid', 80)->nullable()->unique()->after('basecamp_id');
            }
            if (! Schema::hasColumn('projects', 'crm_source')) {
                $table->string('crm_source', 40)->nullable()->after('crm_lead_uuid');
            }
            if (! Schema::hasColumn('projects', 'crm_payload')) {
                $table->json('crm_payload')->nullable()->after('crm_source');
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            foreach (['crm_payload', 'crm_source', 'crm_lead_uuid'] as $col) {
                if (Schema::hasColumn('projects', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
