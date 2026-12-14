<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostingAccount extends Model
{
    protected $fillable = [
        'domain', 'server_id', 'plesk_server_ids', 'client_id', 'plesk_subscription_id', 'hosting_type',
        'status', 'needs_review', 'last_seen_at', 'missing_since',
    ];

    protected function casts(): array
    {
        return [
            'needs_review' => 'boolean',
            'plesk_server_ids' => 'array',
            'last_seen_at' => 'datetime',
            'missing_since' => 'datetime',
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
