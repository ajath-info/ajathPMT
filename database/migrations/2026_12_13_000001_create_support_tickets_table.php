<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_tickets')) {
            return;
        }

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 32)->unique();
            $table->unsignedBigInteger('organization_id')->default(1)->index();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->string('subject', 255);
            $table->text('description')->nullable();
            $table->string('department', 60)->default('hr')->index();
            $table->string('priority', 20)->default('MEDIUM')->index();
            $table->string('status', 20)->default('OPEN')->index();
            $table->unsignedBigInteger('created_by')->index();
            $table->unsignedBigInteger('assigned_to')->nullable()->index();
            $table->string('assigned_agent', 60)->nullable();
            $table->boolean('hr_acknowledged')->default(false)->index();
            $table->timestamp('hr_acknowledged_at')->nullable();
            $table->string('hr_acknowledged_by', 120)->nullable();
            $table->text('hr_acknowledgement_note')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
