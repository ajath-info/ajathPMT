<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkspaceNotification extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'actor_id',
        'project_id',
        'type',
        'title',
        'snippet',
        'url',
        'is_read',
        'is_bubbled',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'is_bubbled' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
