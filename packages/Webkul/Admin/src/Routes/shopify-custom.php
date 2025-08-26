<?php

use Illuminate\Support\Facades\Route;
use Webkul\Admin\Http\Controllers\ShopifyExportController;


Route::group(['middleware' => ['admin'], 'prefix' => config('app.admin_url')], function () {
    Route::get('shopify/manual-export/products', [ShopifyExportController::class, 'index'])->name('shopify.manual.export.products');
    Route::post('shopify/manual-export/products/export', [ShopifyExportController::class, 'export'])->name('shopify.manual.export.products.export');
    Route::post('shopify/manual-export/products/bulk', [ShopifyExportController::class, 'bulkExport'])->name('shopify.manual-export.products.bulk');

});

