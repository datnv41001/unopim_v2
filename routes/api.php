<?php

/*
 * |--------------------------------------------------------------------------
 * | API Routes
 * |--------------------------------------------------------------------------
 * |
 * | Here is where you can register API routes for your application. These
 * | routes are loaded by the RouteServiceProvider within a group which
 * | is assigned the "api" middleware group. Enjoy building your API!
 * |
 */

use App\Http\Controllers\ApifyController;
use App\Http\Controllers\OdooProductRestSyncController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\APIShopify;
use App\Http\Controllers\ShopifyProductController;
use App\Http\Controllers\Api\SyncHistoryController;

Route::get('/odoo/rest-sync-products', [OdooProductRestSyncController::class, 'sync']);
Route::post('apify/run/event', [ApifyController::class, 'handleEvent']);
Route::get('/check-product', [ProductImportController::class, 'checkProduct']);
Route::post('/import-products', [ProductImportController::class, 'import']);
Route::post('/check-multiple-products', [ProductImportController::class, 'checkMultipleProducts']);
Route::post('/import-multiple-products', [ProductImportController::class, 'importMultiple']);
Route::post('/import-product-data', [ProductImportController::class, 'importProductData']);
Route::post('/import-multiple-product-data', [ProductImportController::class, 'importMultipleProductData']);
Route::get('/shopify/get-product-with-inventory', [APIShopify::class, 'getProductWithInventory']);
Route::post('/hooks/odoo/inventory-synced', [ShopifyProductController::class, 'inventorySynced']);
Route::get('/shopify-products/search', [ShopifyProductController::class, 'search']);

// Sync History API Routes
Route::prefix('sync-history')->group(function () {
    Route::get('/', [SyncHistoryController::class, 'index']);
    Route::post('/', [SyncHistoryController::class, 'store']);
});
