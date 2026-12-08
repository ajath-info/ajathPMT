<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('workspace_notifications')) {
            Schema::create('workspace_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('actor_id')->nullable()->index();
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->string('type', 40)->default('message');
                $table->string('title', 255);
                $table->text('snippet')->nullable();
                $table->string('url', 500)->default('/');
                $table->boolean('is_read')->default(false)->index();
                $table->boolean('is_bubbled')->default(false)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('schedule_events')) {
            Schema::create('schedule_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->nullable()->index();
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->string('title', 255);
                $table->text('notes')->nullable();
                $table->string('link_url', 500)->nullable();
                $table->date('start_date')->index();
                $table->date('end_date')->nullable();
                $table->string('start_time', 24)->nullable();
                $table->string('end_time', 24)->nullable();
                $table->boolean('all_day')->default(false);
                $table->string('repeat_rule', 40)->nullable();
                $table->boolean('is_private')->default(false);
                $table->json('attendee_ids')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'notification_prefs')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('notification_prefs')->nullable()->after('timezone');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_notifications');
        Schema::dropIfExists('schedule_events');
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'notification_prefs')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('notification_prefs');
            });
        }
    }
};
