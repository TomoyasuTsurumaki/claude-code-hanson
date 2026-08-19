<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ---- 以下はハンズオン用「備品貸出管理」機能のルート（自動追記） ----

use App\Http\Controllers\LoanController;
use App\Http\Controllers\EquipmentController;

Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
Route::post('/loans/{loan}/return', [LoanController::class, 'returnItem'])->name('loans.return');

Route::get('/equipment', [EquipmentController::class, 'index'])->name('equipment.index');
Route::get('/equipment/create', [EquipmentController::class, 'create'])->name('equipment.create');
Route::post('/equipment', [EquipmentController::class, 'store'])->name('equipment.store');
Route::get('/equipment/{equipment}/edit', [EquipmentController::class, 'edit'])->name('equipment.edit');
Route::put('/equipment/{equipment}', [EquipmentController::class, 'update'])->name('equipment.update');
