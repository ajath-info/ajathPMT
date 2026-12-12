<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'title',
        'slug',
        'content',
        'author_id',
        'basecamp_id',
        'folder_name',
        'file_path',
        'file_size',
        'mime_type',
        'is_client_visible',
    ];

    protected static function booted(): void
    {
        static::creating(function (Document $doc) {
            if (!\App\Support\Slugger::isValidSlug($doc->slug)) {
                $doc->slug = \App\Support\Slugger::uniqueFor(
                    'documents',
                    (string) ($doc->title ?? ''),
                    'file',
                    null,
                    ['project_id' => $doc->project_id]
                );
            }
        });
    }

    protected $casts = [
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
}

