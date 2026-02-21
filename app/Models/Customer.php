<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_name',
        'azure_tenant_id',
        'domain',
        'consent_completed',
        'consent_completed_at',
        'is_active',
    ];

    protected $casts = [
        'consent_completed' => 'boolean',
        'consent_completed_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the user that owns the customer
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the Outlook token for this customer's tenant
     */
    public function outlookToken()
    {
        return $this->hasOne(OutlookAdToken::class, 'tenant_id', 'azure_tenant_id');
    }

    /**
     * Check if customer has completed Microsoft 365 integration
     */
    public function hasActiveIntegration(): bool
    {
        return $this->consent_completed && 
               $this->outlookToken && 
               $this->outlookToken->is_active;
    }

    /**
     * Scope to get only active customers
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get customers with completed consent
     */
    public function scopeWithConsent($query)
    {
        return $query->where('consent_completed', true);
    }
}
