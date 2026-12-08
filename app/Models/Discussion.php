<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discussion extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'category',
        'board_name',
        'title',
        'content',
        'author_id',
        'is_pinned',
        'is_client_visible',
        'basecamp_id',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'is_client_visible' => 'boolean',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments()
    {
        return $this->hasMany(DiscussionComment::class);
    }
}

