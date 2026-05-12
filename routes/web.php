<?php

use App\Http\Controllers\AdjustmentController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractTemplateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TeamProfileController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('admin')->group(function (): void {
        Route::resource('clients', ClientController::class);
        Route::resource('projects', ProjectController::class);
        Route::get('projects/{project}/report/pdf', [ProjectController::class, 'reportPdf'])
            ->name('projects.report.pdf');

        Route::post('projects/{project}/categories', [CategoryController::class, 'store'])
            ->name('projects.categories.store');
        Route::patch('projects/{project}/categories/{category}', [CategoryController::class, 'update'])
            ->name('projects.categories.update');
        Route::delete('projects/{project}/categories/{category}', [CategoryController::class, 'destroy'])
            ->name('projects.categories.destroy');

        Route::post('projects/{project}/categories/{category}/features', [FeatureController::class, 'store'])
            ->name('projects.categories.features.store');
        Route::patch('projects/{project}/categories/{category}/features/{feature}', [FeatureController::class, 'update'])
            ->name('projects.categories.features.update');
        Route::delete('projects/{project}/categories/{category}/features/{feature}', [FeatureController::class, 'destroy'])
            ->name('projects.categories.features.destroy');

        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('projects/{project}/invoices/create', [InvoiceController::class, 'create'])
            ->name('projects.invoices.create');
        Route::post('projects/{project}/invoices', [InvoiceController::class, 'store'])
            ->name('projects.invoices.store');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::patch('invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
        Route::post('invoices/{invoice}/send', [InvoiceController::class, 'markSent'])->name('invoices.send');
        Route::post('invoices/{invoice}/void', [InvoiceController::class, 'voidInvoice'])->name('invoices.void');

        Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])
            ->name('invoices.payments.store');
        Route::delete('invoices/{invoice}/payments/{payment}', [PaymentController::class, 'destroy'])
            ->name('invoices.payments.destroy');

        Route::resource('contract-templates', ContractTemplateController::class);

        Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
        Route::get('projects/{project}/contracts/create', [ContractController::class, 'create'])
            ->name('projects.contracts.create');
        Route::post('projects/{project}/contracts', [ContractController::class, 'store'])
            ->name('projects.contracts.store');
        Route::get('contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
        Route::get('contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
        Route::patch('contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
        Route::delete('contracts/{contract}', [ContractController::class, 'destroy'])->name('contracts.destroy');
        Route::get('contracts/{contract}/pdf', [ContractController::class, 'pdf'])->name('contracts.pdf');
        Route::post('contracts/{contract}/send', [ContractController::class, 'markSent'])->name('contracts.send');
        Route::post('contracts/{contract}/void', [ContractController::class, 'voidContract'])->name('contracts.void');
        Route::post('contracts/{contract}/signatures', [ContractController::class, 'signAsAdmin'])
            ->name('contracts.signatures.store');

        Route::get('settings/team', [TeamProfileController::class, 'edit'])->name('team.edit');
        Route::patch('settings/team', [TeamProfileController::class, 'update'])->name('team.update');

        Route::post('projects/{project}/share-link/email', [ProjectController::class, 'emailShareLink'])
            ->name('projects.share-link.email');
        Route::post('contracts/{contract}/share-link/email', [ContractController::class, 'emailShareLink'])
            ->name('contracts.share-link.email');

        Route::post('projects/{project}/adjustments', [AdjustmentController::class, 'store'])
            ->name('projects.adjustments.store');
        Route::patch('projects/{project}/adjustments/{adjustment}', [AdjustmentController::class, 'update'])
            ->name('projects.adjustments.update');
        Route::delete('projects/{project}/adjustments/{adjustment}', [AdjustmentController::class, 'destroy'])
            ->name('projects.adjustments.destroy');
        Route::post('projects/{project}/adjustments/{adjustment}/reject', [AdjustmentController::class, 'reject'])
            ->name('projects.adjustments.reject');

        Route::post('projects/{project}/adjustment-invoices', [InvoiceController::class, 'storeAdjustmentInvoice'])
            ->name('projects.adjustment-invoices.store');
    });
});

Route::middleware('signed')->prefix('portal')->name('portal.')->group(function (): void {
    Route::get('projects/{project}', [PortalController::class, 'showProject'])
        ->name('projects.show');
    Route::get('projects/{project}/pdf', [PortalController::class, 'showProjectPdf'])
        ->name('projects.pdf');

    Route::get('contracts/{contract}', [PortalController::class, 'showContract'])
        ->name('contracts.show');
    Route::get('contracts/{contract}/pdf', [PortalController::class, 'showContractPdf'])
        ->name('contracts.pdf');
    Route::post('contracts/{contract}/sign', [PortalController::class, 'signContract'])
        ->name('contracts.sign');
});

require __DIR__.'/settings.php';
