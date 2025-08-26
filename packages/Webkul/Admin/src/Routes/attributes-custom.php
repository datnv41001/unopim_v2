<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Attributes\SupplierController;

Route::group(['middleware' => ['admin'], 'prefix' => config('app.admin_url')], function () {
    Route::get('suppliers', [SupplierController::class, 'index'])->name('admin.suppliers.index');
    Route::get('suppliers/edit/{key}', [SupplierController::class, 'edit'])->name('admin.suppliers.edit');
    Route::delete('suppliers/delete/{key}', [SupplierController::class, 'delete'])->name('admin.suppliers.delete');
});
