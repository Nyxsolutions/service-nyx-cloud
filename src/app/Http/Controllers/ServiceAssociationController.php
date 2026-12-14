<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\HostingAccount;
use App\Models\Server;
use App\Models\ServiceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceAssociationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $source = $request->string('source')->toString();
        if (! in_array($source, ['register', 'cookiescript', 'aruba', 'plesk'], true)) {
            $source = '';
        }

        if ($source === 'plesk') {
            $items = HostingAccount::query()->with('server')
                ->whereNull('client_id')
                ->whereIn('status', ['active', 'conflict'])
                ->when($search !== '', fn ($query) => $query->where('domain', 'like', "%{$search}%"))
                ->orderByRaw("CASE status WHEN 'conflict' THEN 0 ELSE 1 END")
                ->orderBy('domain')
                ->paginate(25)
                ->withQueryString();
        } else {
            $items = ServiceRecord::query()
                ->with('serviceCatalog')
                ->whereNull('client_id')
                ->where('is_active', true)
                ->when($source !== '', fn ($query) => $query->where('source', $source))
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('source_description', 'like', "%{$search}%")
                        ->orWhere('domain', 'like', "%{$search}%")
                        ->orWhere('account_email', 'like', "%{$search}%")
                        ->orWhere('source_external_id', 'like', "%{$search}%");
                }))
                ->orderBy('source')
                ->orderBy('domain')
                ->paginate(25)
                ->withQueryString();
        }
        $clients = Client::query()->orderBy('name')->get(['id', 'name', 'accounting_code', 'vat_number']);
        $unassignedCount = ServiceRecord::whereNull('client_id')->where('is_active', true)->count()
            + HostingAccount::whereNull('client_id')->whereIn('status', ['active', 'conflict'])->count();
        $servers = Server::query()->orderBy('name')->get(['id', 'name']);

        return view('services.unassigned', compact('items', 'clients', 'search', 'source', 'unassignedCount', 'servers'));
    }

    public function update(Request $request, ServiceRecord $serviceRecord): RedirectResponse
    {
        abort_if($serviceRecord->client_id !== null, 409, 'Questo servizio è già associato a un cliente.');
        $data = $request->validate(['client_id' => ['required', 'exists:clients,id']]);
        $serviceRecord->update([
            'client_id' => $data['client_id'],
            'needs_review' => false,
        ]);

        return back()->with('success', 'Servizio associato al cliente.')->withInput();
    }

    public function reassign(Request $request, ServiceRecord $serviceRecord): RedirectResponse
    {
        $data = $request->validate(['client_id' => ['required', 'exists:clients,id']]);
        $targetClient = Client::findOrFail($data['client_id']);

        if ($serviceRecord->client_id === $targetClient->id) {
            return back()->with('success', 'Il servizio è già associato a questo cliente.');
        }

        $serviceRecord->update([
            'client_id' => $targetClient->id,
            'needs_review' => false,
        ]);

        $serviceName = $serviceRecord->serviceCatalog?->name ?: $serviceRecord->source_description ?: 'Servizio';

        return to_route('clients.show', $targetClient)
            ->with('success', "{$serviceName} spostato sulla scheda di {$targetClient->name}.");
    }
}
