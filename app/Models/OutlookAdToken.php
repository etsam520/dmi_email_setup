<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutlookAdToken extends Model
{
    protected $fillable = [
        'tenant_id',
        'tenant_name',
        'access_token',
        'refresh_token',
        'expires_at',
        'token_type',
        'scope',
        'admin_email',
        'consent_granted_at',
        'is_active',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'consent_granted_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    /**
     * Check if the token is expired
     */
    public function isExpired(): bool
    {
        return $this->expires_at <= now();
    }

    /**
     * Check if the token is about to expire (within 5 minutes)
     */
    public function isExpiringSoon(): bool
    {
        return $this->expires_at <= now()->addMinutes(5);
    }

    /**
     * Scope to get only active tokens
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get tokens for a specific tenant
     */
    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }
}

