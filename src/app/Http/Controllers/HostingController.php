<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\HostingAccount;
use App\Models\Server;
use App\Services\PleskInventorySync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class HostingController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $serverId = $request->integer('server');
        $accounts = HostingAccount::query()->with(['server', 'client'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('domain', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($client) => $client->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('server', fn ($server) => $server->where('name', 'like', "%{$search}%"));
            }))
            ->when(in_array($status, ['active', 'missing', 'conflict'], true), fn ($query) => $query->where('status', $status))
            ->when($serverId > 0, fn ($query) => $query->where(function ($query) use ($serverId) {
                $query->where('server_id', $serverId)
                    ->orWhereJsonContains('plesk_server_ids', $serverId);
            }))
            ->orderByRaw("CASE status WHEN 'conflict' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->orderBy('domain')->paginate(30)->withQueryString();

        return view('hosting.index', [
            'accounts' => $accounts,
            'servers' => Server::orderBy('name')->get(),
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'search' => $search,
            'status' => $status,
            'serverId' => $serverId,
            'activeCount' => HostingAccount::where('status', 'active')->count(),
            'missingCount' => HostingAccount::where('status', 'missing')->count(),
            'conflictCount' => HostingAccount::where('status', 'conflict')->count(),
        ]);
    }

    public function storeServer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'plesk_url' => ['required', 'url', 'max:255'],
            'plesk_username' => ['required', 'string', 'max:255'],
            'plesk_password' => ['required', 'string', 'max:5000'],
            'verify_ssl' => ['nullable', 'boolean'],
        ]);

        Server::create($data + ['verify_ssl' => $request->boolean('verify_ssl')]);

        return to_route('hosting.index')->with('success', 'Server Plesk aggiunto. La sincronizzazione resta manuale.');
    }

    public function updateServer(Request $request, Server $server): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'plesk_url' => ['required', 'url', 'max:255'],
            'plesk_username' => ['required', 'string', 'max:255'],
            'plesk_password' => ['nullable', 'string', 'max:5000'],
            'verify_ssl' => ['nullable', 'boolean'],
        ]);
        if (blank($data['plesk_password'] ?? null)) {
            unset($data['plesk_password']);
        }
        $server->update($data + ['verify_ssl' => $request->boolean('verify_ssl')]);

        return to_route('hosting.index')->with('success', 'Configurazione server aggiornata.');
    }

    public function assignClient(Request $request, HostingAccount $hostingAccount): RedirectResponse
    {
        $data = $request->validate(['client_id' => ['nullable', 'exists:clients,id']]);
        $hostingAccount->update([
            'client_id' => $data['client_id'],
            'needs_review' => $hostingAccount->status === 'conflict',
        ]);

        return back()->with('success', 'Associazione cliente aggiornata.');
    }

    public function sync(PleskInventorySync $sync): RedirectResponse
    {
        try {
            $stats = $sync->syncAll();
        } catch (Throwable $exception) {
            report($exception);
            return to_route('hosting.index')->withErrors(['sync' => $exception->getMessage()]);
        }

        return to_route('hosting.index')->with('success', "Sincronizzazione completata: {$stats['domains']} domini, {$stats['created']} nuovi, {$stats['updated']} aggiornati, {$stats['conflicts']} da verificare.");
    }
}
