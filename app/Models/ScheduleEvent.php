<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleEvent extends Model
{
    protected $fillable = [
        'basecamp_id',
        'organization_id',
        'project_id',
        'created_by',
        'title',
        'notes',
        'link_url',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'all_day',
        'repeat_rule',
        'is_private',
        'attendee_ids',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'all_day' => 'boolean',
            'is_private' => 'boolean',
            'attendee_ids' => 'array',
        ];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
