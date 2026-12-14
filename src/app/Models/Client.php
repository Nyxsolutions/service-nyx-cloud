<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\HostingAccount;

class Client extends Model
{
    protected $fillable = [
        'accounting_code',
        'source_key',
        'name',
        'vat_number',
        'email',
        'phone',
        'notes',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public function hostingAccounts(): HasMany
    {
        return $this->hasMany(HostingAccount::class);
    }

    public function billingCycles(): HasMany
    {
        return $this->hasMany(BillingCycle::class);
    }
}
