<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SyncHistory extends Model
{
    use HasFactory;

    protected $table = 'sync_history';

    protected $fillable = [
        'sync_type',
        'actor',
        'product_name',
        'status',
        'message'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Constants for sync types
    const SYNC_TYPE_ODOO_TO_UNOPIM = 'odoo_to_unopim';
    const SYNC_TYPE_UNOPIM_TO_ODOO = 'unopim_to_odoo';
    const SYNC_TYPE_UNOPIM_TO_SHOPIFY = 'unopim_to_shopify';

    // Constants for status
    const STATUS_PENDING = 'pending';
    const STATUS_RUNNING = 'running';
    const STATUS_SUCCESS = 'success';
    const STATUS_FAILED = 'failed';

    /**
     * Get sync type options
     */
    public static function getSyncTypeOptions(): array
    {
        return [
            self::SYNC_TYPE_ODOO_TO_UNOPIM => 'Odoo to UnoPim',
            self::SYNC_TYPE_UNOPIM_TO_ODOO => 'UnoPim to Odoo',
            self::SYNC_TYPE_UNOPIM_TO_SHOPIFY => 'UnoPim to Shopify',
        ];
    }

    /**
     * Get status options
     */
    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_RUNNING => 'Running',
            self::STATUS_SUCCESS => 'Success',
            self::STATUS_FAILED => 'Failed',
        ];
    }

    /**
     * Scope to filter by sync type
     */
    public function scopeBySyncType($query, $syncType)
    {
        return $query->where('sync_type', $syncType);
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

   
    /**
     * Scope to filter by actor
     */
    public function scopeByActor($query, $actor)
    {
        return $query->where('actor', $actor);
    }

    /**
     * Scope to get recent records
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Get formatted sync type
     */
    public function getFormattedSyncTypeAttribute(): string
    {
        $options = self::getSyncTypeOptions();
        return $options[$this->sync_type] ?? $this->sync_type;
    }

    /**
     * Get formatted status
     */
    public function getFormattedStatusAttribute(): string
    {
        $options = self::getStatusOptions();
        return $options[$this->status] ?? $this->status;
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            self::STATUS_SUCCESS => 'bg-green-100 text-green-800',
            self::STATUS_FAILED => 'bg-red-100 text-red-800',
            self::STATUS_RUNNING => 'bg-blue-100 text-blue-800',
            default => 'bg-yellow-100 text-yellow-800',
        };
    }
}
