<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailForward extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'subject',
        'from_email',
        'from_name',
        'body',
        'forwarded_by',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function forwarder()
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }
}
