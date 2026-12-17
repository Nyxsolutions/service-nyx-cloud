<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\ManualServiceController;
use App\Http\Controllers\InternalLoginController;
use App\Http\Middleware\RequireInternalLogin;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ServiceAssociationController;
use App\Http\Controllers\ServiceCatalogController;
use App\Http\Controllers\HostingController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [InternalLoginController::class, 'show'])->name('login');
Route::post('/login', [InternalLoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::post('/logout', [InternalLoginController::class, 'destroy'])->middleware(RequireInternalLogin::class)->name('logout');

Route::middleware(RequireInternalLogin::class)->group(function () {
Route::redirect('/', '/clienti');
Route::get('/clienti', [ClientController::class, 'index'])->name('clients.index');
Route::get('/clienti/{client}', [ClientController::class, 'show'])->name('clients.show');
Route::get('/clienti/{client}/riepilogo', [ClientController::class, 'summary'])->name('clients.summary');
Route::post('/clienti/{client}/fatturazioni', [ClientController::class, 'storeBillingCycle'])->name('clients.billing-cycles.store');
Route::delete('/clienti/{client}/fatturazioni/{billingCycle}', [ClientController::class, 'destroyBillingCycle'])->name('clients.billing-cycles.destroy');
Route::post('/clienti/{client}/servizi', [ClientController::class, 'storeManualService'])->name('clients.services.store');
Route::patch('/clienti/{client}/note', [ClientController::class, 'updateNotes'])->name('clients.notes.update');
Route::get('/servizi/nuovo', [ClientController::class, 'createService'])->name('services.create');
Route::post('/servizi', [ClientController::class, 'storeService'])->name('services.store');
Route::get('/servizi/{serviceRecord}/modifica', [ManualServiceController::class, 'edit'])->name('services.edit');
Route::patch('/servizi/{serviceRecord}', [ManualServiceController::class, 'update'])->name('services.update');
Route::patch('/servizi/{serviceRecord}/archivia', [ManualServiceController::class, 'archive'])->name('services.archive');
Route::get('/catalogo-servizi', [ServiceCatalogController::class, 'index'])->name('service-catalog.index');
Route::post('/catalogo-servizi', [ServiceCatalogController::class, 'store'])->name('service-catalog.store');
Route::patch('/catalogo-servizi/{serviceCatalog}', [ServiceCatalogController::class, 'update'])->name('service-catalog.update');
Route::patch('/catalogo-servizi/{serviceCatalog}/stato', [ServiceCatalogController::class, 'toggle'])->name('service-catalog.toggle');
Route::get('/importazioni', [ImportController::class, 'index'])->name('imports.index');
Route::post('/importazioni/anteprima', [ImportController::class, 'preview'])->name('imports.preview');
Route::post('/importazioni/{importRun}/conferma', [ImportController::class, 'confirm'])->name('imports.confirm');
Route::get('/servizi/da-associare', [ServiceAssociationController::class, 'index'])->name('services.unassigned');
Route::patch('/servizi/{serviceRecord}/associazione', [ServiceAssociationController::class, 'update'])->name('services.association.update');
Route::patch('/servizi/{serviceRecord}/cliente', [ServiceAssociationController::class, 'reassign'])->name('services.client.reassign');
Route::get('/hosting', [HostingController::class, 'index'])->name('hosting.index');
Route::post('/hosting/server', [HostingController::class, 'storeServer'])->name('hosting.servers.store');
Route::patch('/hosting/server/{server}', [HostingController::class, 'updateServer'])->name('hosting.servers.update');
Route::patch('/hosting/{hostingAccount}/cliente', [HostingController::class, 'assignClient'])->name('hosting.client.update');
Route::post('/hosting/sincronizza', [HostingController::class, 'sync'])->name('hosting.sync');
});
