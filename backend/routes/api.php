<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ClientDocumentController;
use App\Http\Controllers\Api\CommunicationController;
use App\Http\Controllers\Api\CompanySettingController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => 'CBMS API']));

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'role'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:sanctum', 'role'])->group(function () {
    Route::get('/settings/company', [CompanySettingController::class, 'show']);

    // Admin-only routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::get('/roles', [UserController::class, 'roles']);
        Route::put('/settings/company', [CompanySettingController::class, 'update']);
    });

    // CRM Read routes (Admin, Sales, Finance, Project Manager)
    Route::middleware('role:admin,sales_manager,finance_manager,project_manager')->group(function () {
        Route::get('/clients', [ClientController::class, 'index']);
        Route::get('/clients/owners', [ClientController::class, 'owners']);
        Route::get('/clients/{client}', [ClientController::class, 'show']);
    });

    // CRM Write routes (Admin & Sales Manager)
    Route::middleware('role:admin,sales_manager')->group(function () {
        Route::post('/clients', [ClientController::class, 'store']);
        Route::put('/clients/{client}', [ClientController::class, 'update']);
        Route::delete('/clients/{client}', [ClientController::class, 'destroy']);
        Route::post('/clients/{id}/restore', [ClientController::class, 'restore']);

        Route::post('/clients/{client}/contacts', [ContactController::class, 'store']);
        Route::put('/clients/{client}/contacts/{contact}', [ContactController::class, 'update']);
        Route::delete('/clients/{client}/contacts/{contact}', [ContactController::class, 'destroy']);

        Route::delete('/clients/{client}/communications/{communication}', [CommunicationController::class, 'destroy']);

        Route::post('/clients/{client}/documents', [ClientDocumentController::class, 'store']);
        Route::delete('/clients/{client}/documents/{document}', [ClientDocumentController::class, 'destroy']);
    });

    // Communications creation (Admin, Sales, Project Manager)
    Route::middleware('role:admin,sales_manager,project_manager')->group(function () {
        Route::post('/clients/{client}/communications', [CommunicationController::class, 'store']);
    });

    // Document download (staff + authorized client owner checked inside controller)
    Route::middleware('role:admin,sales_manager,finance_manager,project_manager,client')->group(function () {
        Route::get('/clients/{client}/documents/{document}/download', [ClientDocumentController::class, 'download']);
    });
});
