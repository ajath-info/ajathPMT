<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'tools_config')) {
                $table->json('tools_config')->nullable();
            }
            if (!Schema::hasColumn('projects', 'archived_at')) {
                $table->timestamp('archived_at')->nullable();
            }
            if (!Schema::hasColumn('projects', 'archived_by')) {
                $table->string('archived_by')->nullable();
            }
            if (!Schema::hasColumn('projects', 'trashed_at')) {
                $table->timestamp('trashed_at')->nullable();
            }
            if (!Schema::hasColumn('projects', 'end_date')) {
                $table->date('end_date')->nullable();
            }
        });

        Schema::table('documents', function (Blueprint $table) {
            if (!Schema::hasColumn('documents', 'folder_name')) {
                $table->string('folder_name')->nullable();
            }
            if (!Schema::hasColumn('documents', 'file_path')) {
                $table->string('file_path')->nullable();
            }
            if (!Schema::hasColumn('documents', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable();
            }
            if (!Schema::hasColumn('documents', 'mime_type')) {
                $table->string('mime_type', 120)->nullable();
            }
            if (!Schema::hasColumn('documents', 'is_client_visible')) {
                $table->boolean('is_client_visible')->default(true);
            }
        });

        Schema::table('tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('tasks', 'board_name')) {
                $table->string('board_name')->nullable();
            }
            if (!Schema::hasColumn('tasks', 'hill_position')) {
                $table->unsignedTinyInteger('hill_position')->nullable();
            }
            if (!Schema::hasColumn('tasks', 'is_client_visible')) {
                $table->boolean('is_client_visible')->default(false);
            }
        });

        Schema::table('discussions', function (Blueprint $table) {
            if (!Schema::hasColumn('discussions', 'board_name')) {
                $table->string('board_name')->nullable();
            }
            if (!Schema::hasColumn('discussions', 'is_client_visible')) {
                $table->boolean('is_client_visible')->default(false);
            }
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('chat_messages', 'basecamp_id')) {
                $table->string('basecamp_id', 100)->nullable()->index();
            }
            if (!Schema::hasColumn('chat_messages', 'attachment_name')) {
                $table->string('attachment_name')->nullable();
            }
            if (!Schema::hasColumn('chat_messages', 'attachment_size')) {
                $table->unsignedBigInteger('attachment_size')->nullable();
            }
        });

        Schema::table('checkins', function (Blueprint $table) {
            if (!Schema::hasColumn('checkins', 'basecamp_id')) {
                $table->string('basecamp_id', 100)->nullable()->index();
            }
            if (!Schema::hasColumn('checkins', 'is_paused')) {
                $table->boolean('is_paused')->default(false);
            }
            if (!Schema::hasColumn('checkins', 'asked_of')) {
                $table->string('asked_of')->nullable();
            }
        });

        Schema::table('organization_members', function (Blueprint $table) {
            if (!Schema::hasColumn('organization_members', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (!Schema::hasColumn('organization_members', 'is_outside_collaborator')) {
                $table->boolean('is_outside_collaborator')->default(false);
            }
            if (!Schema::hasColumn('organization_members', 'auth_badge')) {
                $table->string('auth_badge', 80)->nullable();
            }
        });

        Schema::table('organizations', function (Blueprint $table) {
            if (!Schema::hasColumn('organizations', 'settings')) {
                $table->json('settings')->nullable();
            }
        });

        if (!Schema::hasTable('project_doors')) {
            Schema::create('project_doors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
                $table->string('title');
                $table->string('url', 2048);
                $table->string('service_name', 100)->nullable();
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('email_forwards')) {
            Schema::create('email_forwards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
                $table->string('subject');
                $table->string('from_email')->nullable();
                $table->string('from_name')->nullable();
                $table->longText('body')->nullable();
                $table->foreignId('forwarded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('boosts')) {
            Schema::create('boosts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained('organizations')->onDelete('cascade');
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->string('boostable_type', 60)->default('discussion');
                $table->unsignedBigInteger('boostable_id')->nullable();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('content', 100)->default('👍');
                $table->string('target_title')->nullable();
                $table->string('target_url', 512)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('boosts');
        Schema::dropIfExists('email_forwards');
        Schema::dropIfExists('project_doors');
    }
};
