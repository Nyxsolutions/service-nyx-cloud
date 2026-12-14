<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportRun extends Model
{
    protected $fillable = [
        'source', 'filename', 'file_hash', 'status', 'rows_seen', 'created_count',
        'updated_count', 'unmatched_count', 'ignored_count', 'summary', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['summary' => 'array', 'completed_at' => 'datetime'];
    }

    public function services(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }
}
