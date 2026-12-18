<?php

use App\Http\Controllers\AppVersionController;
use App\Http\Controllers\QzSigningController;
use App\Http\Controllers\RecordExportController;
use App\Http\Controllers\TemperatureCaptureController;
use App\Http\Controllers\TicketController;
use App\Livewire\Admin\Adjustments;
use App\Livewire\Admin\AuditLogs;
use App\Livewire\Admin\Branches;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\ChamberPlan;
use App\Livewire\Admin\Chambers;
use App\Livewire\Admin\Incidents;
use App\Livewire\Admin\Products;
use App\Livewire\Admin\Users;
use App\Livewire\Dashboard;
use App\Livewire\Inventory\BoxHistory;
use App\Livewire\Inventory\CreateEntry;
use App\Livewire\Inventory\CreateExit;
use App\Livewire\Inventory\CreateExitRequest;
use App\Livewire\Inventory\CreateTransfer;
use App\Livewire\Inventory\Entries;
use App\Livewire\Inventory\EntryDetail;
use App\Livewire\Inventory\EntryRequests;
use App\Livewire\Inventory\ExitDetail;
use App\Livewire\Inventory\ExitRequests;
use App\Livewire\Inventory\Exits;
use App\Livewire\Inventory\Stock;
use App\Livewire\Inventory\TransferDetail;
use App\Livewire\Inventory\Transfers;
use App\Livewire\Printers;
use App\Livewire\Reports\AbcReport;
use App\Livewire\Reports\EntriesReport;
use App\Livewire\Reports\ExitsReport;
use App\Livewire\Reports\InventoryReport;
use App\Livewire\Reports\LowStock;
use App\Livewire\Reports\MovementsReport;
use App\Livewire\Reports\PriceReport;
use App\Livewire\Reports\WeightedPriceReport;
use App\Livewire\Temperatures\TemperatureLog;
use App\Models\ExitRequest;
use App\Models\Transfer;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))->name('home');
Route::get('app-version', AppVersionController::class)->name('app-version');

Route::middleware(['auth', 'active'])->get('bienvenida', function () {
    return view('welcome-user', [
        'userName' => auth()->user()->name,
        'destination' => session('welcome_destination', route('dashboard')),
    ]);
})->name('welcome.user');

Route::middleware(['auth', 'active', 'verified'])->group(function () {
    // Where a warehouse user records the pending temperatures before anything else.
    Route::get('temperaturas/registrar', TemperatureCaptureController::class)->name('temperatures.capture');

    // Every signed-in role: the panel and the stock and entry/exit records (scoped to what each role may see).
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    // Exit requests: requesters (branches without chambers) ask a chamber for product and follow their requests;
    // warehouse users and super administrators decide them; administrators and managers only look.
    Route::livewire('inventario/solicitudes-salida/nueva', CreateExitRequest::class)->name('exit-requests.create')->middleware('can:request-exits');
    Route::livewire('inventario/solicitudes-salida/mias', ExitRequests::class)->name('exit-requests.mine')->middleware('can:request-exits');
    Route::livewire('inventario/solicitudes-salida', ExitRequests::class)->name('exit-requests.index')->can('viewAny', ExitRequest::class);

    // Everything else is closed to requesters.
    Route::middleware('can:use-inventory-area')->group(function () {
        Route::livewire('impresoras', Printers::class)->name('printers');
        Route::get('impresoras/certificado', [QzSigningController::class, 'certificate'])->name('qz.certificate');
        Route::post('impresoras/firmar', [QzSigningController::class, 'sign'])->name('qz.sign');

        // Temperature log: super administrators and managers (their chambers) see every reading; warehouse users
        // only their own.
        Route::livewire('inventario/temperaturas', TemperatureLog::class)->name('temperatures.index')->middleware('can:view-temperatures');

        Route::livewire('inventario/existencias', Stock::class)->name('stock');
        Route::livewire('inventario/cajas/{box}', BoxHistory::class)->name('boxes.show');

        // Registering and moving stock: warehouse users and super administrators. The read-only administrator is
        // kept out of these routes (declared first so "nueva" is never taken for an id).
        Route::middleware('can:operate-inventory')->group(function () {
            Route::livewire('inventario/entradas/nueva', CreateEntry::class)->name('entries.create');
            Route::livewire('inventario/salidas/nueva', CreateExit::class)->name('exits.create');
            Route::livewire('inventario/transferencias/nueva', CreateTransfer::class)->name('transfers.create');
        });

        // Transfers: operated by warehouse users and super administrators; the read-only administrator can only list them.
        Route::livewire('inventario/transferencias', Transfers::class)->name('transfers.index')->can('viewAny', Transfer::class);
        Route::livewire('inventario/transferencias/{transfer}', TransferDetail::class)->name('transfers.show');
        Route::get('inventario/transferencias/{transfer}/ticket', [TicketController::class, 'transfer'])->name('transfers.ticket');
        Route::get('inventario/transferencias/{transfer}/descargar/{format}', [RecordExportController::class, 'transfer'])->whereIn('format', ['pdf', 'xlsx'])->name('transfers.export');

        Route::livewire('inventario/entradas/solicitudes', EntryRequests::class)->name('entry-requests.index');
        Route::livewire('inventario/entradas', Entries::class)->name('entries.index');
        Route::livewire('inventario/entradas/{entry}', EntryDetail::class)->name('entries.show');
        Route::get('inventario/entradas/{entry}/descargar/{format}', [RecordExportController::class, 'entry'])->whereIn('format', ['pdf', 'xlsx'])->name('entries.export');
        Route::get('inventario/entradas/{entry}/ticket', [TicketController::class, 'entry'])->name('entries.ticket');
        Route::get('inventario/salidas/{exit}/ticket', [TicketController::class, 'exit'])->name('exits.ticket');
        Route::get('inventario/solicitudes-salida/concentrado/ticket', [TicketController::class, 'exitRequestSummary'])->name('exit-requests.summary-ticket')->can('print-exit-summary');
        Route::livewire('inventario/salidas', Exits::class)->name('exits.index');
        Route::livewire('inventario/salidas-por-solicitud', Exits::class)->defaults('source', 'requested')->name('exits.requested')->can('viewAny', ExitRequest::class);
        Route::livewire('inventario/salidas/{exit}', ExitDetail::class)->name('exits.show');
        Route::get('inventario/salidas/{exit}/descargar/{format}', [RecordExportController::class, 'exit'])->whereIn('format', ['pdf', 'xlsx'])->name('exits.export');

        // Products: warehouse users can also open them to register new ones; administrators only look.
        Route::livewire('administracion/productos', Products::class)->name('admin.products')->middleware('can:view-products');

        // Catalogs: super administrators manage them, administrators can only look at them.
        Route::middleware('can:view-catalogs')->prefix('administracion')->group(function () {
            Route::livewire('sucursales', Branches::class)->name('admin.branches')->middleware('can:view-branches');
            Route::livewire('camaras', Chambers::class)->name('admin.chambers');
            Route::livewire('categorias', Categories::class)->name('admin.categories');
        });

        // Super administrators only.
        Route::middleware('super-admin')->group(function () {
            Route::prefix('administracion')->group(function () {
                Route::livewire('camaras/{chamber}/plano', ChamberPlan::class)->name('admin.chambers.plan');
                Route::livewire('usuarios', Users::class)->name('admin.users');
                Route::livewire('ajustes', Adjustments::class)->name('admin.adjustments');
                Route::livewire('auditoria', AuditLogs::class)->name('admin.audit');
            });
        });

        // Incidents: super administrators resolve them; administrators and managers (within their scope) only look.
        Route::livewire('administracion/incidencias', Incidents::class)->name('admin.incidents')->middleware('can:view-incidents');

        // Price per kilo of every product: a read-only lookup for super administrators, managers and warehouse users.
        Route::livewire('reportes/precios', PriceReport::class)->name('reports.prices')->middleware('can:view-price-report');

        // Reports: super administrators, and managers limited to their branches and chambers.
        Route::middleware('can:view-reports')->prefix('reportes')->group(function () {
            Route::livewire('inventario', InventoryReport::class)->name('reports.inventory');
            Route::livewire('entradas', EntriesReport::class)->name('reports.entries');
            Route::livewire('salidas', ExitsReport::class)->name('reports.exits');
            Route::livewire('movimientos', MovementsReport::class)->name('reports.movements');
            Route::livewire('curva-abc', AbcReport::class)->name('reports.abc');
            Route::livewire('promedio-ponderado', WeightedPriceReport::class)->name('reports.weighted-price');
            Route::livewire('existencias-bajas', LowStock::class)->name('reports.low-stock');
        });
    });
});

require __DIR__.'/settings.php';
