<?php

namespace App\Http\Controllers;

use App\Models\ServiceCatalog;
use App\Models\ServiceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManualServiceController extends Controller
{
    public function edit(ServiceRecord $serviceRecord): View
    {
        abort_unless($serviceRecord->source === 'manual', 403);
        $serviceRecord->load(['client', 'serviceCatalog']);
        abort_unless($serviceRecord->client, 404);
        $catalog = ServiceCatalog::query()->where('is_active', true)
            ->orWhere('id', $serviceRecord->service_catalog_id)->orderBy('name')->get();
        $providers = ServiceRecord::query()->whereNotNull('provider')->where('provider', '<>', '')
            ->distinct()->orderBy('provider')->pluck('provider');

        return view('services.edit', compact('serviceRecord', 'catalog', 'providers'));
    }

    public function update(Request $request, ServiceRecord $serviceRecord): RedirectResponse
    {
        abort_unless($serviceRecord->source === 'manual', 403);
        abort_unless($serviceRecord->client_id, 404);
        $data = $request->validate([
            'service_catalog_id' => ['required', 'exists:service_catalog,id'],
            'provider' => ['nullable', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'account_email' => ['nullable', 'email', 'max:255'],
            'expires_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $serviceRecord->update($data);

        return to_route('clients.show', $serviceRecord->client_id)->with('success', 'Servizio aggiornato.');
    }

    public function archive(ServiceRecord $serviceRecord): RedirectResponse
    {
        abort_unless($serviceRecord->source === 'manual', 403);
        abort_unless($serviceRecord->client_id, 404);

        $clientId = $serviceRecord->client_id;
        $serviceRecord->update(['is_active' => false]);

        return to_route('clients.show', $clientId)->with('success', 'Servizio archiviato e conservato nello storico.');
    }
}
