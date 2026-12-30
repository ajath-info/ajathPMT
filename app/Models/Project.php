<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'description',
        'cover_url',
        'status',
        'visibility',
        'start_date',
        'end_date',
        'created_by',
        'color_theme',
        'is_pinned',
        'client_subtitle',
        'badge_text',
        'basecamp_id',
        'crm_lead_uuid',
        'crm_source',
        'crm_payload',
        'tools_config',
        'archived_at',
        'archived_by',
        'trashed_at',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'crm_payload' => 'array',
        'tools_config' => 'array',
        'archived_at' => 'datetime',
        'trashed_at' => 'datetime',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (!\App\Support\Slugger::isValidSlug($project->slug)) {
                $project->slug = \App\Support\Slugger::uniqueFor('projects', $project->name, 'project');
            }
        });
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function projectMembers()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function discussions()
    {
        return $this->hasMany(Discussion::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function checkins()
    {
        return $this->hasMany(Checkin::class);
    }

    public function doors()
    {
        return $this->hasMany(ProjectDoor::class);
    }

    public function emailForwards()
    {
        return $this->hasMany(EmailForward::class);
    }

    public function boosts()
    {
        return $this->hasMany(Boost::class);
    }

    /**
     * Resolved tool configuration for this project (supports custom tool names,
     * multi-instance tools, and disabling unused tools like Card Table).
     */
    public function resolvedToolsConfig(): array
    {
        $cfg = is_array($this->tools_config) ? $this->tools_config : [];
        $orgCustomNames = is_array($this->organization?->settings['custom_tool_names'] ?? null)
            ? $this->organization->settings['custom_tool_names']
            : [];

        $defaults = [
            'message_board' => ['enabled' => true, 'title' => $orgCustomNames['message_board'] ?? 'Message Board', 'boards' => ['Message Board'], 'client_visible' => true],
            'todos' => ['enabled' => true, 'title' => $orgCustomNames['todos'] ?? 'To-dos', 'client_visible' => true],
            'docs' => ['enabled' => true, 'title' => $orgCustomNames['docs'] ?? 'Docs & Files', 'client_visible' => true],
            'campfire' => ['enabled' => true, 'title' => $orgCustomNames['campfire'] ?? 'Campfire', 'client_visible' => false],
            'schedule' => ['enabled' => true, 'title' => $orgCustomNames['schedule'] ?? 'Schedule', 'client_visible' => true],
            'checkins' => ['enabled' => true, 'title' => $orgCustomNames['checkins'] ?? 'Automatic Check-ins', 'client_visible' => false],
            'card_table' => ['enabled' => false, 'title' => $orgCustomNames['card_table'] ?? 'Card Table', 'boards' => ['Card Table'], 'client_visible' => false],
            'email_forwards' => ['enabled' => false, 'title' => 'Email Forwards', 'client_visible' => false],
        ];

        // Known Basecamp project-specific tool setups
        if ((int) $this->id === 5 || (string) $this->basecamp_id === '10377660') {
            $defaults['card_table'] = ['enabled' => true, 'title' => 'Card Table', 'boards' => ['Card Table', 'Sales Pipeline'], 'client_visible' => false];
        } elseif ((int) $this->id === 26 || (string) $this->basecamp_id === '43478015') {
            $defaults['card_table'] = ['enabled' => true, 'title' => 'Card Table', 'boards' => ['Card Table'], 'client_visible' => false];
        } elseif ((int) $this->id === 29 || (string) $this->basecamp_id === '43700779') {
            $defaults['campfire']['title'] = 'Chat';
        } elseif ((int) $this->id === 34 || (string) $this->basecamp_id === '47706932') {
            $defaults['message_board']['boards'] = ['Message Board', 'Message Board 2', 'Message Board 3'];
        }

        foreach ($defaults as $key => $def) {
            if (isset($cfg[$key]) && is_array($cfg[$key])) {
                $defaults[$key] = array_merge($def, $cfg[$key]);
            }
        }

        return $defaults;
    }
}

