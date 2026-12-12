<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'list_name',
        'board_name',
        'title',
        'slug',
        'description',
        'status',
        'priority',
        'due_date',
        'assigned_to',
        'created_by',
        'completed_by',
        'position',
        'hill_position',
        'is_client_visible',
        'basecamp_id',
    ];

    protected $casts = [
        'due_date' => 'date',
        'is_client_visible' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Task $task) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('tasks', 'slug') && !\App\Support\Slugger::isValidSlug($task->slug)) {
                $task->slug = \App\Support\Slugger::uniqueFor('tasks', $task->title, 'todo', null, ['project_id' => $task->project_id]);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function comments()
    {
        return $this->hasMany(TaskComment::class)->oldest();
    }
}

