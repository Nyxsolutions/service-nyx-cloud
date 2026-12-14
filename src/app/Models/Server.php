<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Server extends Model
{
    protected $fillable = ['name', 'plesk_url', 'plesk_username', 'plesk_password', 'verify_ssl', 'last_synced_at', 'last_sync_error'];

    protected function casts(): array
    {
        return [
            'plesk_password' => 'encrypted',
            'verify_ssl' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }
}
