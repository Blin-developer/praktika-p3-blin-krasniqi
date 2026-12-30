<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ClientDocumentController;
use App\Http\Controllers\Api\CommunicationController;
use App\Http\Controllers\Api\CompanySettingController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\QuotationController;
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

    // Catalog & Categories
    Route::middleware('role:admin,sales_manager,finance_manager,project_manager')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/catalog', [CatalogController::class, 'index']);
    });

    Route::middleware('role:admin,sales_manager')->group(function () {
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::post('/catalog', [CatalogController::class, 'store']);
        Route::put('/catalog/{item}', [CatalogController::class, 'update']);
    });

    // Quotations
    Route::middleware('role:admin,sales_manager,finance_manager,project_manager')->group(function () {
        Route::get('/quotations', [QuotationController::class, 'index']);
    });

    Route::middleware('role:admin,sales_manager,finance_manager,project_manager,client')->group(function () {
        Route::get('/quotations/{quotation}', [QuotationController::class, 'show']);
        Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf']);
    });

    Route::middleware('role:admin,sales_manager')->group(function () {
        Route::post('/quotations', [QuotationController::class, 'store']);
        Route::put('/quotations/{quotation}', [QuotationController::class, 'update']);
        Route::post('/quotations/{quotation}/send', [QuotationController::class, 'send']);
        Route::post('/quotations/{quotation}/new-version', [QuotationController::class, 'newVersion']);
    });

    Route::middleware('role:admin,sales_manager,finance_manager')->group(function () {
        Route::post('/quotations/{quotation}/convert-to-invoice', [QuotationController::class, 'convertToInvoice']);
    });

    Route::middleware('role:admin,sales_manager,client')->group(function () {
        Route::post('/quotations/{quotation}/approve', [QuotationController::class, 'approve']);
        Route::post('/quotations/{quotation}/reject', [QuotationController::class, 'reject']);
    });

    // Contracts
    Route::middleware('role:admin,sales_manager,finance_manager,project_manager')->group(function () {
        Route::get('/contracts', [ContractController::class, 'index']);
    });

    Route::middleware('role:admin,sales_manager,finance_manager,project_manager,client')->group(function () {
        Route::get('/contracts/{contract}', [ContractController::class, 'show']);
        Route::get('/contracts/{contract}/document', [ContractController::class, 'downloadDocument']);
    });

    Route::middleware('role:admin,sales_manager')->group(function () {
        Route::post('/contracts', [ContractController::class, 'store']);
        Route::put('/contracts/{contract}', [ContractController::class, 'update']);
        Route::post('/contracts/{contract}/document', [ContractController::class, 'uploadDocument']);
    });

    // Invoices
    Route::middleware('role:admin,finance_manager,sales_manager')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index']);
    });

    Route::middleware('role:admin,finance_manager,sales_manager,client')->group(function () {
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
        Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf']);
    });

    Route::middleware('role:admin,finance_manager')->group(function () {
        Route::post('/invoices', [InvoiceController::class, 'store']);
        Route::put('/invoices/{invoice}', [InvoiceController::class, 'update']);
        Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue']);
        Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel']);
    });
});
