<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRecord extends Model
{
    protected $fillable = [
        'client_id', 'import_run_id', 'source', 'source_external_id', 'product_code',
        'service_catalog_id', 'source_description', 'provider', 'domain', 'account_email', 'source_status',
        'renewal_mode', 'expires_at', 'is_active', 'needs_review', 'last_seen_at',
        'source_data', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
            'is_active' => 'boolean',
            'needs_review' => 'boolean',
            'last_seen_at' => 'datetime',
            'source_data' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function importRun(): BelongsTo
    {
        return $this->belongsTo(ImportRun::class);
    }

    public function serviceCatalog(): BelongsTo
    {
        return $this->belongsTo(ServiceCatalog::class);
    }
}
