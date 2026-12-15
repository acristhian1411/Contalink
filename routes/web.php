<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Countries\CountriesController;
use App\Http\Controllers\Cities\CitiesController;
use App\Http\Controllers\TillTypes\TillTypeController;
use App\Http\Controllers\IvaTypes\IvaTypeController;
use App\Http\Controllers\PersonTypes\PersonTypesController;
use App\Http\Controllers\PaymentTypes\PaymentTypesController;
use App\Http\Controllers\ContactTypes\ContactTypesController;
use App\Http\Controllers\Categories\CategoriesController;
use App\Http\Controllers\States\StatesController;
use App\Http\Controllers\Brands\BrandController;
use App\Http\Controllers\Products\ProductsController;
use App\Http\Controllers\Users\UsersController;
use App\Http\Controllers\MeasurementUnits\MeasurementUnitsController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\Sales\SalesController;
use App\Http\Controllers\Purchases\PurchasesController;
use App\Http\Controllers\Persons\PersonsController;
use App\Http\Controllers\Tills\TillsController;
use App\Http\Controllers\TillsProcess\TillsProcessController;
use App\Http\Controllers\Refunds\RefundsController;
use App\Http\Controllers\Roles\RolesController;
use App\Http\Controllers\Permissions\PermissionsController;
use App\Http\Controllers\ProofPaypments\ProofPaymentsController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Deposits\DepositsController;
use App\Http\Controllers\Transfers\TransfersController;

// ========================================
// PUBLIC ROUTES (No Authentication Required)
// ========================================

// Home page - redirect to dashboard if authenticated
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return Inertia::render('Home', ['name' => 'Usuario']);
})->name('home');

// Login page
Route::get('/login', function () {
    return Inertia::render('Login/index');
})->name('login');

// Public routes (no authentication required)
Route::middleware(['web'])->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // CSP violation reporting endpoint (no auth required)
    Route::post('/csp-report', [CspReportController::class, 'report'])->name('csp.report');

    // Registration form (view only - actual registration requires admin permission via API)
    Route::get('/register', function () {
        return Inertia::render('Register/index');
    })->name('register');
});

// Dashboard - main authenticated landing page
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// ========================================
// AUTHENTICATED ROUTES WITH PROPER MIDDLEWARE AND CONSISTENT NAMING
// ========================================
Route::middleware(['auth', 'verified'])->group(function () {

    // ========================================
    // SALES MANAGEMENT - Secure Web Routes
    // ========================================
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SalesController::class, 'index'])->middleware('permission:sales.index')->name('index');
        Route::get('/create', [SalesController::class, 'create'])->middleware('permission:sales.create')->name('create');
        Route::post('/', [SalesController::class, 'store'])->middleware('permission:sales.create')->name('store');
        Route::get('/search/{searchTerm}', [SalesController::class, 'searchByNumber'])->middleware('permission:sales.show')->name('search');
        Route::get('/{id}', [SalesController::class, 'show'])->middleware('permission:sales.show')->name('show');
        Route::put('/{id}', [SalesController::class, 'update'])->middleware('permission:sales.update')->name('update');
        Route::delete('/{id}', [SalesController::class, 'destroy'])->middleware('permission:sales.destroy')->name('destroy');
    });

    // ========================================
    // PURCHASES MANAGEMENT - Secure Web Routes
    // ========================================
    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', [PurchasesController::class, 'index'])->middleware('permission:purchases.index')->name('index');
        Route::get('/create', [PurchasesController::class, 'create'])->middleware('permission:purchases.create')->name('create');
        Route::post('/', [PurchasesController::class, 'store'])->middleware('permission:purchases.create')->name('store');
        Route::get('/{id}', [PurchasesController::class, 'show'])->middleware('permission:purchases.show')->name('show');
        Route::put('/{id}', [PurchasesController::class, 'update'])->middleware('permission:purchases.update')->name('update');
        Route::delete('/{id}', [PurchasesController::class, 'destroy'])->middleware('permission:purchases.destroy')->name('destroy');
    });

    // ========================================
    // REFUNDS MANAGEMENT - Web Routes
    // ========================================
    Route::prefix('refunds')->name('refunds.')->group(function () {
        Route::get('/', [RefundsController::class, 'index'])->middleware('permission:refunds.index')->name('index');

        Route::get('/create', [RefundsController::class, 'create'])->middleware('permission:refunds.create')->name('create');

        Route::post('/', [RefundsController::class, 'store'])->middleware('permission:refunds.create')->name('store');

        Route::get('/{id}', [RefundsController::class, 'show'])->middleware('permission:refunds.show')->name('show');

        Route::put('/{id}', [RefundsController::class, 'update'])->middleware('permission:refunds.update')->name('update');

        Route::delete('/{id}', [RefundsController::class, 'destroy'])->middleware('permission:refunds.destroy')->name('destroy');
    });

    // ========================================
    // PERSONS MANAGEMENT (Clients, Providers, Employees)
    // ========================================
    Route::prefix('persons')->name('persons.')->group(function () {
        Route::get('/search', [PersonsController::class, 'search'])->middleware('permission:persons.index')->name('search');
        Route::get('/search-by-type/{type}', [PersonsController::class, 'searchPerType'])->middleware('permission:persons.index')->name('search-by-type');

        // Clients
        Route::get('/clients', [PersonsController::class, 'clientsIndex'])->middleware('permission:clients.index')->name('clients.index');

        Route::get('/clients/{id}', [PersonsController::class, 'clientsShow'])->middleware('permission:clients.show')->name('clients.show');

        Route::post('/clients', [PersonsController::class, 'store'])->middleware('permission:clients.create')->name('clients.store');
        Route::put('/clients/{id}', [PersonsController::class, 'update'])->middleware('permission:clients.update')->name('clients.update');
        Route::delete('/clients/{id}', [PersonsController::class, 'destroyFromWeb'])->middleware('permission:clients.destroy')->name('clients.destroy');

        // Providers
        Route::get('/providers', [PersonsController::class, 'providersIndex'])->middleware('permission:providers.index')->name('providers.index');

        Route::get('/providers/{id}', [PersonsController::class, 'providersShow'])->middleware('permission:providers.show')->name('providers.show');

        Route::post('/providers', [PersonsController::class, 'store'])->middleware('permission:providers.create')->name('providers.store');
        Route::put('/providers/{id}', [PersonsController::class, 'update'])->middleware('permission:providers.update')->name('providers.update');
        Route::delete('/providers/{id}', [PersonsController::class, 'destroyFromWeb'])->middleware('permission:providers.destroy')->name('providers.destroy');

        // Employees
        Route::get('/employees', [PersonsController::class, 'employeesIndex'])->middleware('permission:employees.index')->name('employees.index');

        Route::get('/employees/{id}', [PersonsController::class, 'employeesShow'])->middleware('permission:employees.show')->name('employees.show');

        Route::post('/employees', [PersonsController::class, 'store'])->middleware('permission:employees.create')->name('employees.store');
        Route::put('/employees/{id}', [PersonsController::class, 'update'])->middleware('permission:employees.update')->name('employees.update');
        Route::delete('/employees/{id}', [PersonsController::class, 'destroyFromWeb'])->middleware('permission:employees.destroy')->name('employees.destroy');
    });

    // ========================================
    // TILLS MANAGEMENT - Web Routes
    // ========================================
    Route::prefix('tills')->name('tills.')->group(function () {
        Route::get('/', [TillsController::class, 'index'])->middleware('permission:tills.index')->name('index');

        Route::get('/{id}', [TillsController::class, 'show'])->middleware('permission:tills.show')->name('show');

        Route::get('/{id}/close-detailed', [TillsController::class, 'closeDetailed'])->middleware('permission:tills.show')->name('close-detailed');

        Route::post('/', [TillsController::class, 'store'])->middleware('permission:tills.create')->name('store');
        Route::put('/{id}', [TillsController::class, 'update'])->middleware('permission:tills.update')->name('update');
        Route::delete('/{id}', [TillsController::class, 'destroy'])->middleware('permission:tills.destroy')->name('destroy');

        // Till operations
        Route::post('/{id}/open', [TillsProcessController::class, 'cashOpening'])->middleware('permission:tills.update')->name('open');
        Route::post('/{id}/close', [TillsProcessController::class, 'close'])->middleware('permission:tills.update')->name('close');
        Route::post('/{id}/deposit', [TillsProcessController::class, 'deposit'])->middleware('permission:tills.update')->name('deposit');
        Route::post('/{id}/transfer', [TillsProcessController::class, 'transfer'])->middleware('permission:tills.update')->name('transfer');
    });

    // ========================================
    // USER MANAGEMENT - Web Routes
    // ========================================
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UsersController::class, 'index'])->middleware('permission:users.index')->name('index');
        Route::post('/{id}/assign-role', [UsersController::class, 'assignRole'])->middleware(['permission:users.index', 'permission:users.update'])->name('assign-role');
        Route::get('/{id}', [UsersController::class, 'show'])->middleware('permission:users.show')->name('show');
        Route::post('/', [UsersController::class, 'store'])->middleware('permission:users.create')->name('store');
        Route::put('/{id}', [UsersController::class, 'update'])->middleware('permission:users.update')->name('update');
        Route::delete('/{id}', [UsersController::class, 'destroy'])->middleware('permission:users.destroy')->name('destroy');
    });

    // ========================================
    // ROLES MANAGEMENT - Web Routes
    // ========================================
    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RolesController::class, 'index'])->middleware('permission:roles.index')->name('index');
        Route::get('/{id}', [RolesController::class, 'show'])->middleware('permission:roles.show')->name('show');
        Route::post('/', [RolesController::class, 'store'])->middleware(['permission:roles.index', 'permission:roles.create'])->name('store');
        Route::put('/{id}', [RolesController::class, 'update'])->middleware(['permission:roles.index', 'permission:roles.update'])->name('update');
        Route::delete('/{id}', [RolesController::class, 'destroy'])->middleware(['permission:roles.index', 'permission:roles.destroy'])->name('destroy');
        Route::post('/{roleId}/permissions', [RolesController::class, 'assignPermissionsToRole'])->middleware(['permission:roles.index', 'permission:roles.update'])->name('assign-permissions');
        Route::delete('/{roleId}/permissions', [RolesController::class, 'removePermissionsFromRole'])->middleware(['permission:roles.index', 'permission:roles.update'])->name('remove-permissions');
    });

    Route::prefix('permissions')->name('permissions.')->middleware('permission:permissions.index')->group(function () {
        Route::get('/not-in-role/{roleId}', [PermissionsController::class, 'showPermissionsNotContainRole'])->name('not-in-role');
        Route::get('/{id}/roles', [PermissionsController::class, 'showPermissionsByRole'])->name('roles');
    });

    // ========================================
    // PRODUCTS MANAGEMENT - Web Routes
    // ========================================
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/search', [ProductsController::class, 'searchProducts'])->middleware('permission:products.index')->name('search');
        Route::get('/', [ProductsController::class, 'index'])->middleware('permission:products.index')->name('index');
        Route::get('/{id}', [ProductsController::class, 'show'])->middleware('permission:products.show')->name('show');
        Route::post('/', [ProductsController::class, 'store'])->middleware('permission:products.create')->name('store');
        Route::put('/{id}', [ProductsController::class, 'update'])->middleware('permission:products.update')->name('update');
        Route::delete('/{id}', [ProductsController::class, 'destroy'])->middleware('permission:products.destroy')->name('destroy');
    });

    // ========================================
    // CATALOG MANAGEMENT - Web Routes (Reference Data)
    // ========================================

    // Categories
    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [CategoriesController::class, 'index'])->middleware('permission:categories.index')->name('index');
        Route::get('/{id}', [CategoriesController::class, 'show'])->middleware('permission:categories.show')->name('show');
        Route::post('/', [CategoriesController::class, 'store'])->middleware('permission:categories.create')->name('store');
        Route::put('/{id}', [CategoriesController::class, 'update'])->middleware('permission:categories.update')->name('update');
        Route::delete('/{id}', [CategoriesController::class, 'destroy'])->middleware('permission:categories.destroy')->name('destroy');
    });

    // Brands
    Route::prefix('brands')->name('brands.')->group(function () {
        Route::get('/', [BrandController::class, 'index'])->middleware('permission:brands.index')->name('index');
        Route::get('/{id}', [BrandController::class, 'show'])->middleware('permission:brands.show')->name('show');
        Route::post('/', [BrandController::class, 'store'])->middleware('permission:brands.create')->name('store');
        Route::put('/{id}', [BrandController::class, 'update'])->middleware('permission:brands.update')->name('update');
        Route::delete('/{id}', [BrandController::class, 'destroy'])->middleware('permission:brands.destroy')->name('destroy');
    });

    // Measurement Units
    Route::prefix('measurement-units')->name('measurement-units.')->group(function () {
        Route::get('/', [MeasurementUnitsController::class, 'index'])->middleware('permission:measurement_units.index')->name('index');
        Route::get('/{id}', [MeasurementUnitsController::class, 'show'])->middleware('permission:measurement_units.show')->name('show');
        Route::post('/', [MeasurementUnitsController::class, 'store'])->middleware('permission:measurement_units.create')->name('store');
        Route::put('/{id}', [MeasurementUnitsController::class, 'update'])->middleware('permission:measurement_units.update')->name('update');
        Route::delete('/{id}', [MeasurementUnitsController::class, 'destroy'])->middleware('permission:measurement_units.destroy')->name('destroy');
    });

    // Deposits (local, camiones)
    Route::prefix('deposits')->name('deposits.')->group(function () {
        Route::get('/', [DepositsController::class, 'index'])->middleware('permission:deposits.index')->name('index');
        Route::get('/create', [DepositsController::class, 'create'])->middleware('permission:deposits.create')->name('create');
        Route::get('/{id}', [DepositsController::class, 'show'])->middleware('permission:deposits.show')->name('show');
        Route::get('/{id}/edit', [DepositsController::class, 'edit'])->middleware('permission:deposits.update')->name('edit');
        Route::get('/{id}/stock', [DepositsController::class, 'stock'])->middleware('permission:deposits.show')->name('stock');
        Route::get('/{id}/stock/pdf', [DepositsController::class, 'stockPdf'])->middleware('permission:deposits.show')->name('stock.pdf');
        Route::post('/', [DepositsController::class, 'store'])->middleware('permission:deposits.create')->name('store');
        Route::put('/{id}', [DepositsController::class, 'update'])->middleware('permission:deposits.update')->name('update');
        Route::put('/{id}/stock', [DepositsController::class, 'adjustStock'])->middleware('permission:deposits.update')->name('stock.update');
        Route::delete('/{id}', [DepositsController::class, 'destroy'])->middleware('permission:deposits.destroy')->name('destroy');
    });

    // Stock transfers between deposits
    Route::prefix('transfers')->name('transfers.')->group(function () {
        Route::get('/', [TransfersController::class, 'index'])->middleware('permission:transfers.index')->name('index');
        Route::get('/create', [TransfersController::class, 'create'])->middleware('permission:transfers.create')->name('create');
        // El reporte va antes que /{id}/pdf para que no lo capture el comodin.
        Route::get('/report/dispatched/pdf', [TransfersController::class, 'dispatchedReportPdf'])->middleware('permission:transfers.index')->name('report.dispatched.pdf');
        Route::get('/{id}/pdf', [TransfersController::class, 'transferPdf'])->middleware('permission:transfers.show')->name('pdf');
        Route::get('/{id}', [TransfersController::class, 'show'])->middleware('permission:transfers.show')->name('show');
        Route::post('/', [TransfersController::class, 'store'])->middleware('permission:transfers.create')->name('store');
        Route::put('/{id}', [TransfersController::class, 'update'])->middleware('permission:transfers.update')->name('update');
        Route::delete('/{id}', [TransfersController::class, 'destroy'])->middleware('permission:transfers.destroy')->name('destroy');
    });

    // Person Types
    Route::prefix('person-types')->name('person-types.')->group(function () {
        Route::get('/', [PersonTypesController::class, 'index'])->middleware('permission:persontypes.index')->name('index');
        Route::get('/{id}', [PersonTypesController::class, 'show'])->middleware('permission:persontypes.show')->name('show');
        Route::post('/', [PersonTypesController::class, 'store'])->middleware('permission:persontypes.create')->name('store');
        Route::put('/{id}', [PersonTypesController::class, 'update'])->middleware('permission:persontypes.update')->name('update');
        Route::delete('/{id}', [PersonTypesController::class, 'destroy'])->middleware('permission:persontypes.destroy')->name('destroy');
    });

    // Till Types
    Route::prefix('till-types')->name('till-types.')->group(function () {
        Route::get('/', [TillTypeController::class, 'index'])->middleware('permission:tilltypes.index')->name('index');
        Route::get('/{id}', [TillTypeController::class, 'show'])->middleware('permission:tilltypes.show')->name('show');
        Route::post('/', [TillTypeController::class, 'store'])->middleware('permission:tilltypes.create')->name('store');
        Route::put('/{id}', [TillTypeController::class, 'update'])->middleware('permission:tilltypes.update')->name('update');
        Route::delete('/{id}', [TillTypeController::class, 'destroy'])->middleware('permission:tilltypes.destroy')->name('destroy');
    });

    // IVA Types
    Route::prefix('iva-types')->name('iva-types.')->group(function () {
        Route::get('/', [IvaTypeController::class, 'index'])->middleware('permission:ivatypes.index')->name('index');
        Route::get('/{id}', [IvaTypeController::class, 'show'])->middleware('permission:ivatypes.show')->name('show');
        Route::post('/', [IvaTypeController::class, 'store'])->middleware('permission:ivatypes.create')->name('store');
        Route::put('/{id}', [IvaTypeController::class, 'update'])->middleware('permission:ivatypes.update')->name('update');
        Route::delete('/{id}', [IvaTypeController::class, 'destroy'])->middleware('permission:ivatypes.destroy')->name('destroy');
    });

    // Payment Types
    Route::prefix('payment-types')->name('payment-types.')->group(function () {
        Route::get('/', [PaymentTypesController::class, 'index'])->middleware('permission:paymenttypes.index')->name('index');
        Route::get('/{id}', [PaymentTypesController::class, 'show'])->middleware('permission:paymenttypes.show')->name('show');
        Route::post('/', [PaymentTypesController::class, 'store'])->middleware('permission:paymenttypes.create')->name('store');
        Route::put('/{id}', [PaymentTypesController::class, 'update'])->middleware('permission:paymenttypes.update')->name('update');
        Route::delete('/{id}', [PaymentTypesController::class, 'destroy'])->middleware('permission:paymenttypes.destroy')->name('destroy');
    });

    // Contact Types
    Route::prefix('contact-types')->name('contact-types.')->group(function () {
        Route::get('/', [ContactTypesController::class, 'index'])->middleware('permission:contacttypes.index')->name('index');
        Route::get('/{id}', [ContactTypesController::class, 'show'])->middleware('permission:contacttypes.show')->name('show');
        Route::post('/', [ContactTypesController::class, 'store'])->middleware('permission:contacttypes.create')->name('store');
        Route::put('/{id}', [ContactTypesController::class, 'update'])->middleware('permission:contacttypes.update')->name('update');
        Route::delete('/{id}', [ContactTypesController::class, 'destroy'])->middleware('permission:contacttypes.destroy')->name('destroy');
    });

    // Proof Payments
    Route::prefix('proof-payments')->name('proof-payments.')->group(function () {
        Route::get('/', [ProofPaymentsController::class, 'index'])->middleware('permission:proofpayments.index')->name('index');
        Route::post('/', [ProofPaymentsController::class, 'store'])->middleware('permission:proofpayments.create')->name('store');
        Route::put('/{id}', [ProofPaymentsController::class, 'update'])->middleware('permission:proofpayments.update')->name('update');
        Route::delete('/{id}', [ProofPaymentsController::class, 'destroy'])->middleware('permission:proofpayments.destroy')->name('destroy');
        Route::get('/{payment_type_id}', [ProofPaymentsController::class, 'showByType'])->middleware('permission:proofpayments.index')->name('by-type');
        Route::put('/{payment_type_id}/multiple', [ProofPaymentsController::class, 'updateMultiple'])->middleware('permission:proofpayments.update')->name('update.multiple');
        Route::post('/{payment_type_id}/multiple', [ProofPaymentsController::class, 'storeMultiple'])->middleware('permission:proofpayments.create')->name('store.multiple');
    });

    // ========================================
    // GEOGRAPHIC DATA - Web Routes
    // ========================================

    // Countries
    Route::prefix('countries')->name('countries.')->group(function () {
        Route::get('/', [CountriesController::class, 'index'])->middleware('permission:countries.index')->name('index');
        Route::get('/{id}', [CountriesController::class, 'show'])->middleware('permission:countries.show')->name('show')->where('id', '[0-9]+');
        Route::get('/search', [CountriesController::class, 'search'])->middleware('permission:countries.index')->name('countries.search');
        Route::post('/', [CountriesController::class, 'store'])->middleware('permission:countries.create')->name('store');
        Route::put('/{id}', [CountriesController::class, 'update'])->middleware('permission:countries.update')->name('update');
        Route::delete('/{id}', [CountriesController::class, 'destroy'])->middleware('permission:countries.destroy')->name('destroy');
    });

    // States
    Route::prefix('states')->name('states.')->group(function () {
        Route::get('/', [StatesController::class, 'index'])->middleware('permission:states.index')->name('index');
        Route::get('/{id}', [StatesController::class, 'show'])->middleware('permission:states.show')->name('show')->where('id', '[0-9]+');
        Route::get('/search', [StatesController::class, 'search'])->middleware('permission:states.index')->name('state.search');
        Route::post('/', [StatesController::class, 'store'])->middleware('permission:states.create')->name('store');
        Route::put('/{id}', [StatesController::class, 'update'])->middleware('permission:states.update')->name('update');
        Route::delete('/{id}', [StatesController::class, 'destroy'])->middleware('permission:states.destroy')->name('destroy');
    });

    // Cities
    Route::prefix('cities')->name('cities.')->group(function () {
        Route::get('/', [CitiesController::class, 'index'])->middleware('permission:cities.index')->name('index');
        Route::get('/{id}', [CitiesController::class, 'show'])->middleware('permission:cities.show')->name('show');
        Route::post('/', [CitiesController::class, 'store'])->middleware('permission:cities.create')->name('store');
        Route::put('/{id}', [CitiesController::class, 'update'])->middleware('permission:cities.update')->name('update');
        Route::delete('/{id}', [CitiesController::class, 'destroy'])->middleware('permission:cities.destroy')->name('destroy');
    });

    // ========================================
    // REPORTS - Web Routes
    // ========================================
    Route::get('/reports', function () {
        return Inertia::render('Reports/index');
    })->middleware('permission:reports.show')->name('reports.index');
});
