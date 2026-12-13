<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $fillable = [
        'ticket_number',
        'organization_id',
        'project_id',
        'subject',
        'description',
        'department',
        'priority',
        'status',
        'created_by',
        'assigned_to',
        'assigned_agent',
        'hr_acknowledged',
        'hr_acknowledged_at',
        'hr_acknowledged_by',
        'hr_acknowledgement_note',
        'resolution_note',
        'closed_at',
        'closed_by',
    ];

    protected $casts = [
        'hr_acknowledged' => 'boolean',
        'hr_acknowledged_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public static function nextTicketNumber(): string
    {
        $maxId = (int) (static::max('id') ?? 0);
        $seq = 1001 + $maxId;
        while (static::where('ticket_number', 'TKT-' . $seq)->exists()) {
            $seq++;
        }
        return 'TKT-' . $seq;
    }
}
