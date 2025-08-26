<?php

namespace App\Services;

use App\Models\SyncHistory;

class SyncHistoryService
{
    /**
     * Create a new sync history record
     */
    public static function create(array $data): SyncHistory
    {
        return SyncHistory::create($data);
    }

    /**
     * Create sync history for Odoo to UnoPim sync
     */
    public static function createOdooToUnopim(string $actor, string $productName, string $status = 'pending', ?string $message = null): SyncHistory
    {
        return self::create([
            'sync_type' => SyncHistory::SYNC_TYPE_ODOO_TO_UNOPIM,
            'actor' => $actor,
            'product_name' => $productName,
            'status' => $status,
            'message' => $message,
        ]);
    }

    /**
     * Create sync history for UnoPim to Odoo sync
     */
    public static function createUnopimToOdoo(string $actor, string $productName, string $status = 'pending', ?string $message = null): SyncHistory
    {
        return self::create([
            'sync_type' => SyncHistory::SYNC_TYPE_UNOPIM_TO_ODOO,
            'actor' => $actor,
            'product_name' => $productName,
            'status' => $status,
            'message' => $message,
        ]);
    }

    /**
     * Create sync history for UnoPim to Shopify sync
     */
    public static function createUnopimToShopify(string $actor, string $productName, string $status = 'pending', ?string $message = null): SyncHistory
    {
        return self::create([
            'sync_type' => SyncHistory::SYNC_TYPE_UNOPIM_TO_SHOPIFY,
            'actor' => $actor,
            'product_name' => $productName,
            'status' => $status,
            'message' => $message,
        ]);
    }

    /**
     * Get recent sync history
     */
    public static function getRecent(int $limit = 20, ?string $syncType = null): \Illuminate\Database\Eloquent\Collection
    {
        $query = SyncHistory::query();
        
        if ($syncType) {
            $query->bySyncType($syncType);
        }

        return $query->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }
}
