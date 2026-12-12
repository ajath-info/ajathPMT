<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'password',
        'avatar_url',
        'job_title',
        'bio',
        'timezone',
        'notification_prefs',
        'basecamp_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_prefs' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'slug') && !\App\Support\Slugger::isValidSlug($user->slug)) {
                $src = trim((string) $user->name) ?: explode('@', (string) $user->email)[0];
                $user->slug = \App\Support\Slugger::uniqueFor('users', $src, 'member');
            }
        });
    }

    public function getNotificationPrefs(): array
    {
        $defaults = [
            'notifications_on' => true,
            'silenced' => false,
            'what_choice' => 'everything',
            'remind_events' => true,
            'remind_tasks' => true,
            'send_email' => true,
            'popup_computer' => true,
            'show_unread_count' => true,
            'when_choice' => 'always',
            'work_start' => '09:00',
            'work_end' => '18:00',
            'email_monday_tasks' => true,
            'daily_summary_email' => false,
        ];
        $stored = is_array($this->notification_prefs) ? $this->notification_prefs : [];
        return array_merge($defaults, $stored);
    }

    public function organizationMembers()
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot('role', 'department', 'client_company', 'joined_at')
            ->withTimestamps();
    }

    public function projectMembers()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }
}
