<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PendaftaranController;
use App\Http\Controllers\Api\AuthController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::post('/pendaftaran/instansi', [PendaftaranController::class, 'store']);
    Route::post('/pendaftaran/{headerId}/import', [PendaftaranController::class, 'bulkImport']);
    Route::post('/pendaftaran/{headerId}/add-students', [PendaftaranController::class, 'addStudents']);
    Route::post('/invoices/{headerId}/pay', [PendaftaranController::class, 'pay']);
    Route::get('/pendaftaran/{headerId}', [PendaftaranController::class, 'show']);
});
