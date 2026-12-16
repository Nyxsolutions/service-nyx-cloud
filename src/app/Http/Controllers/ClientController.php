<?php

namespace App\Http\Controllers;

use App\Models\BillingCycle;
use App\Models\Client;
use App\Models\ServiceRecord;
use App\Models\ServiceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->input('year', now()->year);
        $status = $request->string('billing')->toString();
        $search = trim($request->string('q')->toString());
        $activeClients = Client::query()->where(function ($query) {
            $query->whereHas('services', fn ($services) => $services->where('is_active', true))
                ->orWhereHas('hostingAccounts', fn ($hosting) => $hosting->where('status', 'active'));
        });

        $clients = (clone $activeClients)
            ->withCount([
                'services as active_services_count' => fn ($query) => $query->where('is_active', true),
                'hostingAccounts as active_hosting_count' => fn ($query) => $query->where('status', 'active'),
            ])
            ->with(['billingCycles' => fn ($query) => $query->whereYear('invoiced_at', $year)->latest('invoiced_at')])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('accounting_code', 'like', "%{$search}%")
                    ->orWhere('vat_number', 'like', "%{$search}%")
                    ->orWhereHas('services', fn ($services) => $services->where('is_active', true)
                        ->where(fn ($fields) => $fields->where('domain', 'like', "%{$search}%")
                            ->orWhere('account_email', 'like', "%{$search}%")))
                    ->orWhereHas('hostingAccounts', fn ($hosting) => $hosting->where('status', 'active')
                        ->where('domain', 'like', "%{$search}%"));
            }))
            ->when($status === 'invoiced', fn ($query) => $query->whereHas('billingCycles', fn ($cycle) => $cycle->whereYear('invoiced_at', $year)))
            ->when($status === 'pending', fn ($query) => $query->whereDoesntHave('billingCycles', fn ($cycle) => $cycle->whereYear('invoiced_at', $year)))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $counts = [
            'total' => (clone $activeClients)->count(),
            'invoiced' => (clone $activeClients)->whereHas('billingCycles', fn ($cycle) => $cycle->whereYear('invoiced_at', $year))->count(),
            'pending' => max((clone $activeClients)->whereDoesntHave('billingCycles', fn ($cycle) => $cycle->whereYear('invoiced_at', $year))->count(), 0),
        ];

        return view('clients.index', compact('clients', 'counts', 'year', 'status', 'search'));
    }

    public function show(Client $client): View
    {
        $client->load([
            'services' => fn ($query) => $query->with('serviceCatalog')->where('is_active', true)->orderBy('source_description'),
            'hostingAccounts' => fn ($query) => $query->with('server')->where('status', 'active')->orderBy('domain'),
            'billingCycles' => fn ($query) => $query->latest('period_ends_at'),
        ]);
        $catalogServices = ServiceCatalog::query()->where('is_active', true)->orderBy('name')->get();
        $providers = ServiceRecord::query()
            ->whereNotNull('provider')
            ->where('provider', '<>', '')
            ->distinct()
            ->orderBy('provider')
            ->pluck('provider');
        $clients = Client::query()->orderBy('name')->get(['id', 'name', 'accounting_code']);

        return view('clients.show', compact('client', 'catalogServices', 'providers', 'clients'));
    }

    public function summary(Client $client): View
    {
        $client->load([
            'services' => fn ($query) => $query->with('serviceCatalog')->where('is_active', true)->orderBy('source_description'),
            'hostingAccounts' => fn ($query) => $query->with('server')->where('status', 'active')->orderBy('domain'),
            'billingCycles' => fn ($query) => $query->latest('period_ends_at'),
        ]);

        return view('clients.summary', compact('client'));
    }

    public function storeBillingCycle(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'period_starts_at' => ['required', 'date_format:Y-m-d'],
            'period_ends_at' => ['required', 'date_format:Y-m-d', 'after:period_starts_at'],
            'invoiced_at' => ['required', 'date_format:Y-m-d'],
        ]);

        BillingCycle::updateOrCreate(
            [
                'client_id' => $client->id,
                'period_starts_at' => $data['period_starts_at'],
                'period_ends_at' => $data['period_ends_at'],
            ],
            ['invoiced_at' => $data['invoiced_at']],
        );

        return back()->with('success', 'Fattura registrata per il periodo indicato.');
    }

    public function destroyBillingCycle(Client $client, BillingCycle $billingCycle): RedirectResponse
    {
        abort_unless($billingCycle->client_id === $client->id, 404);

        $billingCycle->delete();

        return back()->with('success', 'Fatturazione rimossa dallo storico.');
    }

    public function updateNotes(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:5000']]);
        $client->update($data);

        return back()->with('success', 'Nota interna salvata.');
    }

    public function storeManualService(Request $request, Client $client): RedirectResponse
    {
        $data = $this->validateManualService($request);
        $data['source_description'] = null;

        $client->services()->create([
            ...$data,
            'source' => 'manual',
            'source_external_id' => (string) \Illuminate\Support\Str::uuid(),
            'provider' => $data['provider'] ?: null,
            'is_active' => true,
            'needs_review' => false,
        ]);

        return back()->with('success', 'Servizio aggiunto alla scheda cliente.');
    }

    public function createService(): View
    {
        $clients = Client::query()->orderBy('name')->get(['id', 'name', 'accounting_code', 'vat_number']);
        $catalogServices = ServiceCatalog::query()->where('is_active', true)->orderBy('name')->get();
        $providers = ServiceRecord::query()
            ->whereNotNull('provider')
            ->where('provider', '<>', '')
            ->distinct()
            ->orderBy('provider')
            ->pluck('provider');

        return view('services.create', compact('clients', 'catalogServices', 'providers'));
    }

    public function storeService(Request $request): RedirectResponse
    {
        $data = $this->validateManualService($request);
        $client = Client::findOrFail($data['client_id']);
        unset($data['client_id']);
        $data['source_description'] = null;

        $client->services()->create([
            ...$data,
            'source' => 'manual',
            'source_external_id' => (string) \Illuminate\Support\Str::uuid(),
            'provider' => $data['provider'] ?: null,
            'is_active' => true,
            'needs_review' => false,
        ]);

        return redirect()->route('clients.show', $client)->with('success', 'Servizio creato e assegnato al cliente.');
    }

    private function validateManualService(Request $request): array
    {
        return $request->validate([
            'client_id' => ['sometimes', 'required', 'exists:clients,id'],
            'service_catalog_id' => ['required', 'exists:service_catalog,id'],
            'provider' => ['nullable', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'account_email' => ['nullable', 'email', 'max:255'],
            'expires_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
