<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WebContractController;
use App\Http\Controllers\WebSearchController;
use App\Http\Controllers\WebOfferController;
use App\Http\Controllers\WebCompanyController;
use App\Http\Controllers\WebContactController;
use App\Http\Controllers\WebProductController;
use App\Http\Controllers\WebUserController;
use App\Http\Controllers\WebAccessGroupController;
use App\Http\Controllers\WebProfileController;
use App\Http\Controllers\WebDashboardController;
use App\Http\Controllers\WebSettingsController;
use App\Http\Controllers\WebDetachedNoteController;
use App\Http\Controllers\WebTemplateController;

// --- Guest / Authentication Routes ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('login.post');
    Route::get('/two-factor-challenge', [WebAuthController::class, 'showTwoFactor'])->name('auth.2fa');
    Route::post('/two-factor-challenge', [WebAuthController::class, 'verifyTwoFactor'])->name('auth.2fa.post');
    Route::get('/sign-up', fn() => redirect()->route('login'))->name('register');
    Route::post('/sign-up', fn() => redirect()->route('login'))->name('register.post');
});

// --- Authenticated Application Routes ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    Route::get('/', fn() => redirect()->route('home'));
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Profile & Account (all authenticated users)
    Route::get('/apps/profile', [WebProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile', [WebProfileController::class, 'index']);
    Route::put('/profile', [WebProfileController::class, 'update'])->name('profile.update');
    Route::match(['put', 'post'], '/profile/password', [WebProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/2fa', [WebProfileController::class, 'toggle2fa'])->name('profile.2fa');
    Route::post('/profile/toggle-2fa', [WebProfileController::class, 'toggle2fa'])->name('profile.toggle-2fa');
    Route::post('/profile/signature', [WebProfileController::class, 'uploadSignature'])->name('profile.signature');
    Route::post('/profile/shortcuts', [WebProfileController::class, 'updateShortcuts'])->name('profile.shortcuts');

    // Analytics Dashboard
    Route::middleware('permission:DASHBOARD|*,READ')->group(function () {
        Route::get('/dashboards/analytics', [WebDashboardController::class, 'analytics'])->name('dashboards.analytics');
        Route::get('/dashboard', fn() => redirect()->route('dashboards.analytics'))->name('dashboard');
        Route::get('/dashboard-v2', [WebDashboardController::class, 'dashboardV2'])->name('dashboards.v2');
        Route::get('/api/dashboard-v2/data', [WebDashboardController::class, 'apiDashboardV2Data'])->name('dashboards.v2.data');
    });

    // Contracts (Kanban Scrumboard Pipeline) & Find Contracts
    Route::middleware('permission:CONTRACT,READ')->group(function () {
        Route::get('/contracts', [WebContractController::class, 'board'])->name('contracts.index');
        Route::get('/contracts/models/{boardId?}', [WebContractController::class, 'board'])->name('contracts.board');
        Route::get('/contracts/association-candidates/{productId}', [WebContractController::class, 'contractsForAssociation'])->name('contracts.association-candidates');
        Route::get('/contracts/pending-priority/{contractId}/{productId}', [WebContractController::class, 'pendingPriorityContracts'])->name('contracts.pending-priority');
        Route::get('/contracts/{id}/modal', [WebContractController::class, 'cardModal'])->name('contracts.modal');
        Route::get('/contracts/{id}', [WebContractController::class, 'show'])->name('contracts.show');
        Route::get('/findContracts/{id}', [WebContractController::class, 'show']);
        Route::get('/findContracts', [WebSearchController::class, 'index'])->name('contracts.search');
        Route::get('/search/autocomplete/{text}', [\App\Http\Controllers\Api\SearchController::class, 'search'])->name('search.autocomplete');
        Route::get('/documents/{id}/view', [WebContractController::class, 'viewDocument'])->name('contracts.documents.view');
        Route::get('/documents/{id}/download', [WebContractController::class, 'downloadDocument'])->name('contracts.documents.download');
        Route::get('/documents/{id}/versions', [WebContractController::class, 'documentVersions'])->name('contracts.documents.versions');
    });

    Route::middleware('permission:CONTRACT,FULL')->group(function () {
        Route::post('/contracts', [WebContractController::class, 'store'])->name('contracts.store');
        Route::match(['post', 'put'], '/contracts/{id}', [WebContractController::class, 'update'])->name('contracts.update');
        Route::match(['post', 'put'], '/contracts/{id}/move', [WebContractController::class, 'moveStage'])->name('contracts.move');
        Route::match(['post', 'put'], '/contracts/{id}/move-stage', [WebContractController::class, 'moveStage'])->name('contracts.move-stage');
        Route::match(['post', 'put'], '/contracts/{id}/move/{stageId}', [WebContractController::class, 'moveStageDirect'])->name('contracts.move.direct');
        Route::match(['post', 'put'], '/contracts/{id}/cancel', [WebContractController::class, 'cancel'])->name('contracts.cancel');
        Route::match(['post', 'put'], '/contracts/{id}/close', [WebContractController::class, 'close'])->name('contracts.close');
        Route::match(['post', 'put'], '/contracts/{id}/reactivate', [WebContractController::class, 'reactivate'])->name('contracts.reactivate');
        Route::match(['post', 'put'], '/contracts/reactivate/{id}', [WebContractController::class, 'reactivate']);
        Route::post('/contracts/{id}/comments', [WebContractController::class, 'addComment'])->name('contracts.comments');
        Route::post('/checkitems/{id}/toggle', [WebContractController::class, 'toggleCheckitem'])->name('checkitems.toggle');
        Route::post('/contracts/{id}/generate-doc', [WebContractController::class, 'generateDoc'])->name('contracts.generateDoc');
        Route::post('/documents/{id}/update', [WebContractController::class, 'updateDocument'])->name('contracts.documents.update');
        Route::post('/documents/{id}/regenerate', [WebContractController::class, 'regenerateDocument'])->name('contracts.documents.regenerate');
        Route::match(['post', 'delete'], '/documents/{id}/delete', [WebContractController::class, 'deleteDocument'])->name('contracts.documents.delete');
        Route::post('/documents/{id}/restore-version', [WebContractController::class, 'restoreDocumentVersion'])->name('contracts.documents.restoreVersion');
        Route::post('/contracts/{id}/duplicate', [WebContractController::class, 'duplicate'])->name('contracts.duplicate');
        Route::post('/contracts/{id}/create-invoice-note', [WebContractController::class, 'createInvoiceNote'])->name('contracts.createInvoiceNote');
        Route::get('/contracts/{id}/invoice-diff', [WebContractController::class, 'getInvoiceDiff'])->name('contracts.invoiceDiff');
    });

    // Commercial Offers
    Route::middleware('permission:OFFER,FULL')->group(function () {
        Route::get('/offers/new', [WebOfferController::class, 'create'])->name('offers.create');
        Route::post('/offers', [WebOfferController::class, 'store'])->name('offers.store');
        Route::post('/offers/bulk-delete', [WebOfferController::class, 'bulkDestroy'])->name('offers.bulk-destroy');
        Route::put('/offers/{id}', [WebOfferController::class, 'update'])->whereNumber('id')->name('offers.update');
        Route::post('/offers/{id}/convert', [WebOfferController::class, 'convertToContract'])->whereNumber('id')->name('offers.convert');
        Route::post('/offers/{id}/status', [WebOfferController::class, 'updateStatus'])->whereNumber('id')->name('offers.status');
        Route::delete('/offers/{id}', [WebOfferController::class, 'destroy'])->whereNumber('id')->name('offers.destroy');
    });

    Route::middleware('permission:OFFER,READ')->group(function () {
        Route::get('/offers', [WebOfferController::class, 'index'])->name('offers.index');
        Route::get('/offers/{id}', [WebOfferController::class, 'show'])->whereNumber('id')->name('offers.show');
    });

    // Companies (Meta Group)
    Route::middleware('permission:COMPANY,FULL')->group(function () {
        Route::get('/companies/new', [WebCompanyController::class, 'create'])->name('companies.create');
        Route::post('/companies', [WebCompanyController::class, 'store'])->name('companies.store');
        Route::post('/companies/bulk-delete', [WebCompanyController::class, 'bulkDestroy'])->name('companies.bulk-destroy');
        Route::put('/companies/{id}', [WebCompanyController::class, 'update'])->whereNumber('id')->name('companies.update');
        Route::delete('/companies/{id}', [WebCompanyController::class, 'destroy'])->whereNumber('id')->name('companies.destroy');
        Route::post('/companies/{id}/upload', [WebCompanyController::class, 'uploadMedia'])->whereNumber('id')->name('companies.upload');
    });

    Route::middleware('permission:COMPANY,READ')->group(function () {
        Route::get('/companies', [WebCompanyController::class, 'index'])->name('companies.index');
        Route::get('/companies/{id}', [WebCompanyController::class, 'show'])->whereNumber('id')->name('companies.show');
    });

    // Contacts
    Route::middleware('permission:CONTACT,FULL')->group(function () {
        Route::get('/contacts/new', [WebContactController::class, 'create'])->name('contacts.create');
        Route::post('/contacts', [WebContactController::class, 'store'])->name('contacts.store');
        Route::post('/contacts/bulk-delete', [WebContactController::class, 'bulkDestroy'])->name('contacts.bulk-destroy');
        Route::put('/contacts/{id}', [WebContactController::class, 'update'])->whereNumber('id')->name('contacts.update');
        Route::delete('/contacts/{id}', [WebContactController::class, 'destroy'])->whereNumber('id')->name('contacts.destroy');
    });

    Route::middleware('permission:CONTACT,READ')->group(function () {
        Route::get('/contacts', [WebContactController::class, 'index'])->name('contacts.index');
        Route::get('/contacts/{id}', [WebContactController::class, 'show'])->whereNumber('id')->name('contacts.show');
    });

    // Products
    Route::middleware('permission:PRODUCT,FULL')->group(function () {
        Route::get('/products/new', [WebProductController::class, 'create'])->name('products.create');
        Route::post('/products', [WebProductController::class, 'store'])->name('products.store');
        Route::post('/products/bulk-delete', [WebProductController::class, 'bulkDestroy'])->name('products.bulk-destroy');
        Route::put('/products/{id}', [WebProductController::class, 'update'])->whereNumber('id')->name('products.update');
        Route::delete('/products/{id}', [WebProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');
    });

    Route::middleware('permission:PRODUCT,READ')->group(function () {
        Route::get('/products', [WebProductController::class, 'index'])->name('products.index');
        Route::get('/products/{id}', [WebProductController::class, 'show'])->whereNumber('id')->name('products.show');
    });

    // Users
    Route::middleware('permission:USERS,FULL')->group(function () {
        Route::get('/users/new', [WebUserController::class, 'create'])->name('users.create');
        Route::post('/users', [WebUserController::class, 'store'])->name('users.store');
        Route::post('/users/bulk-delete', [WebUserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
        Route::put('/users/{id}', [WebUserController::class, 'update'])->whereNumber('id')->name('users.update');
        Route::delete('/users/{id}', [WebUserController::class, 'destroy'])->whereNumber('id')->name('users.destroy');
        Route::post('/users/{id}/signature', [WebUserController::class, 'uploadSignature'])->whereNumber('id')->name('users.signature');
    });

    Route::middleware('permission:USERS,READ')->group(function () {
        Route::get('/users', [WebUserController::class, 'index'])->name('users.index');
        Route::get('/users/{id}', [WebUserController::class, 'show'])->whereNumber('id')->name('users.show');
    });

    // Access Control
    Route::middleware('permission:ACCESS_CONTROL,FULL')->group(function () {
        Route::get('/accessgroups/new', [WebAccessGroupController::class, 'create'])->name('accessgroups.create');
        Route::post('/accessgroups', [WebAccessGroupController::class, 'store'])->name('accessgroups.store');
        Route::post('/accessgroups/bulk-delete', [WebAccessGroupController::class, 'bulkDestroy'])->name('accessgroups.bulk-destroy');
        Route::put('/accessgroups/{id}', [WebAccessGroupController::class, 'update'])->whereNumber('id')->name('accessgroups.update');
        Route::delete('/accessgroups/{id}', [WebAccessGroupController::class, 'destroy'])->whereNumber('id')->name('accessgroups.destroy');
    });

    Route::middleware('permission:ACCESS_CONTROL,READ')->group(function () {
        Route::get('/accessgroups', [WebAccessGroupController::class, 'index'])->name('accessgroups.index');
        Route::get('/accessgroups/{id}', [WebAccessGroupController::class, 'show'])->whereNumber('id')->name('accessgroups.show');
    });

    // Detached Notes
    Route::middleware('permission:DETACHED_NOTES|CONTRACT,READ')->group(function () {
        Route::get('/detached-notes', [WebDetachedNoteController::class, 'index'])->name('detached-notes.index');
        Route::get('/detached-notes/create', [WebDetachedNoteController::class, 'create'])->name('detached-notes.create');
        Route::get('/detached-notes/{id}', [WebDetachedNoteController::class, 'show'])->name('detached-notes.show');
        Route::get('/detached-notes/{id}/document', [WebDetachedNoteController::class, 'downloadDocument'])->name('detached-notes.document');
        Route::get('/detached-notes/contract/{id}/products', [WebDetachedNoteController::class, 'getProducts'])->name('detached-notes.contract-products');
    });

    Route::middleware('permission:DETACHED_NOTES|CONTRACT,FULL')->group(function () {
        Route::post('/detached-notes', [WebDetachedNoteController::class, 'store'])->name('detached-notes.store');
        Route::delete('/detached-notes/{id}', [WebDetachedNoteController::class, 'destroy'])->name('detached-notes.destroy');
    });

    // Templates
    Route::middleware('permission:TEMPLATE,READ')->group(function () {
        Route::get('/templates', [WebTemplateController::class, 'index'])->name('templates.index');
        Route::get('/templates/{id}', [WebTemplateController::class, 'show'])->name('templates.show');
    });

    Route::middleware('permission:TEMPLATE,FULL')->group(function () {
        Route::post('/templates/bulk-delete', [WebTemplateController::class, 'bulkDestroy'])->name('templates.bulk-destroy');
        Route::put('/templates/{id}', [WebTemplateController::class, 'update'])->name('templates.update');
        Route::post('/templates/{id}', [WebTemplateController::class, 'update']);
    });

    // System Settings Lookups
    Route::middleware('permission:SYSTEM_SETTINGS,FULL')->group(function () {
        Route::post('/settings/{resource}/bulk-delete', [WebSettingsController::class, 'bulkDestroy'])->name('settings.bulk-destroy');
        Route::get('/countries/new', [WebSettingsController::class, 'createCountry'])->name('settings.countries.create');
        Route::post('/countries', [WebSettingsController::class, 'storeCountry'])->name('settings.countries.store');
        Route::put('/countries/{id}', [WebSettingsController::class, 'updateCountry'])->whereNumber('id')->name('settings.countries.update');
        Route::delete('/countries/{id}', [WebSettingsController::class, 'destroyCountry'])->whereNumber('id')->name('settings.countries.destroy');

        Route::get('/company-types/new', [WebSettingsController::class, 'createCompanyType'])->name('settings.companyTypes.create');
        Route::post('/company-types', [WebSettingsController::class, 'storeCompanyType'])->name('settings.companyTypes.store');
        Route::put('/company-types/{id}', [WebSettingsController::class, 'updateCompanyType'])->whereNumber('id')->name('settings.companyTypes.update');
        Route::delete('/company-types/{id}', [WebSettingsController::class, 'destroyCompanyType'])->whereNumber('id')->name('settings.companyTypes.destroy');

        Route::get('/credit-debit-types/new', [WebSettingsController::class, 'createCreditDebitType'])->name('settings.creditDebitTypes.create');
        Route::post('/credit-debit-types', [WebSettingsController::class, 'storeCreditDebitType'])->name('settings.creditDebitTypes.store');
        Route::put('/credit-debit-types/{id}', [WebSettingsController::class, 'updateCreditDebitType'])->whereNumber('id')->name('settings.creditDebitTypes.update');
        Route::delete('/credit-debit-types/{id}', [WebSettingsController::class, 'destroyCreditDebitType'])->whereNumber('id')->name('settings.creditDebitTypes.destroy');

        Route::get('/currencies/new', [WebSettingsController::class, 'createCurrency'])->name('settings.currencies.create');
        Route::post('/currencies', [WebSettingsController::class, 'storeCurrency'])->name('settings.currencies.store');
        Route::put('/currencies/{id}', [WebSettingsController::class, 'updateCurrency'])->whereNumber('id')->name('settings.currencies.update');
        Route::delete('/currencies/{id}', [WebSettingsController::class, 'destroyCurrency'])->whereNumber('id')->name('settings.currencies.destroy');

        Route::get('/departments/new', [WebSettingsController::class, 'createDepartment'])->name('settings.departments.create');
        Route::post('/departments', [WebSettingsController::class, 'storeDepartment'])->name('settings.departments.store');
        Route::put('/departments/{id}', [WebSettingsController::class, 'updateDepartment'])->whereNumber('id')->name('settings.departments.update');
        Route::delete('/departments/{id}', [WebSettingsController::class, 'destroyDepartment'])->whereNumber('id')->name('settings.departments.destroy');

        Route::get('/packTypes/new', [WebSettingsController::class, 'createPackType'])->name('settings.packTypes.create');
        Route::post('/packTypes', [WebSettingsController::class, 'storePackType'])->name('settings.packTypes.store');
        Route::put('/packTypes/{id}', [WebSettingsController::class, 'updatePackType'])->whereNumber('id')->name('settings.packTypes.update');
        Route::delete('/packTypes/{id}', [WebSettingsController::class, 'destroyPackType'])->whereNumber('id')->name('settings.packTypes.destroy');

        Route::get('/paymentTypes/new', [WebSettingsController::class, 'createPaymentType'])->name('settings.paymentTypes.create');
        Route::post('/paymentTypes', [WebSettingsController::class, 'storePaymentType'])->name('settings.paymentTypes.store');
        Route::put('/paymentTypes/{id}', [WebSettingsController::class, 'updatePaymentType'])->whereNumber('id')->name('settings.paymentTypes.update');
        Route::delete('/paymentTypes/{id}', [WebSettingsController::class, 'destroyPaymentType'])->whereNumber('id')->name('settings.paymentTypes.destroy');

        Route::get('/paymentTermsTypes/new', [WebSettingsController::class, 'createPaymentTerm'])->name('settings.paymentTerms.create');
        Route::post('/paymentTermsTypes', [WebSettingsController::class, 'storePaymentTerm'])->name('settings.paymentTerms.store');
        Route::put('/paymentTermsTypes/{id}', [WebSettingsController::class, 'updatePaymentTerm'])->whereNumber('id')->name('settings.paymentTerms.update');
        Route::delete('/paymentTermsTypes/{id}', [WebSettingsController::class, 'destroyPaymentTerm'])->whereNumber('id')->name('settings.paymentTerms.destroy');
    });

    Route::middleware('permission:SYSTEM_SETTINGS,READ')->group(function () {
        Route::get('/countries', [WebSettingsController::class, 'countries'])->name('settings.countries');
        Route::get('/settings/countries', [WebSettingsController::class, 'countries']);
        Route::get('/countries/{id}', [WebSettingsController::class, 'showCountry'])->whereNumber('id')->name('settings.countries.show');

        Route::get('/company-types', [WebSettingsController::class, 'companyTypes'])->name('settings.companyTypes');
        Route::get('/settings/company-types', [WebSettingsController::class, 'companyTypes']);
        Route::get('/company-types/{id}', [WebSettingsController::class, 'showCompanyType'])->whereNumber('id')->name('settings.companyTypes.show');

        Route::get('/credit-debit-types', [WebSettingsController::class, 'creditDebitTypes'])->name('settings.creditDebitTypes');
        Route::get('/settings/credit-debit-types', [WebSettingsController::class, 'creditDebitTypes']);
        Route::get('/credit-debit-types/{id}', [WebSettingsController::class, 'showCreditDebitType'])->whereNumber('id')->name('settings.creditDebitTypes.show');

        Route::get('/currencies', [WebSettingsController::class, 'currencies'])->name('settings.currencies');
        Route::get('/settings/currencies', [WebSettingsController::class, 'currencies']);
        Route::get('/currencies/{id}', [WebSettingsController::class, 'showCurrency'])->whereNumber('id')->name('settings.currencies.show');

        Route::get('/departments', [WebSettingsController::class, 'departments'])->name('settings.departments');
        Route::get('/settings/departments', [WebSettingsController::class, 'departments']);
        Route::get('/departments/{id}', [WebSettingsController::class, 'showDepartment'])->whereNumber('id')->name('settings.departments.show');

        Route::get('/packTypes', [WebSettingsController::class, 'packTypes'])->name('settings.packTypes');
        Route::get('/settings/pack-types', [WebSettingsController::class, 'packTypes']);
        Route::get('/packTypes/{id}', [WebSettingsController::class, 'showPackType'])->whereNumber('id')->name('settings.packTypes.show');

        Route::get('/paymentTypes', [WebSettingsController::class, 'paymentTypes'])->name('settings.paymentTypes');
        Route::get('/settings/payment-types', [WebSettingsController::class, 'paymentTypes']);
        Route::get('/paymentTypes/{id}', [WebSettingsController::class, 'showPaymentType'])->whereNumber('id')->name('settings.paymentTypes.show');

        Route::get('/paymentTermsTypes', [WebSettingsController::class, 'paymentTerms'])->name('settings.paymentTerms');
        Route::get('/settings/payment-terms', [WebSettingsController::class, 'paymentTerms']);
        Route::get('/paymentTermsTypes/{id}', [WebSettingsController::class, 'showPaymentTerm'])->whereNumber('id')->name('settings.paymentTerms.show');
    });
});
