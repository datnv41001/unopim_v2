<?php


use App\Http\Controllers\OdooProductRestSyncController;
use App\Http\Controllers\B2BExportController;
use Webkul\Admin\Http\Controllers\Catalog\ProductController;


Route::get('/admin/odoo-sync', [OdooProductRestSyncController::class, 'showPage'])->name('odoo.sync.view');
Route::post('/admin/odoo-sync-action', [OdooProductRestSyncController::class, 'handleSyncAction'])->name('odoo.sync.action');
Route::post('b2b/export-bulk', [B2BExportController::class, 'bulkExport'])->name('admin.b2b.export.bulk');
Route::post('/admin/products/{id}/update-price', [ProductController::class, 'updatePrice']);

