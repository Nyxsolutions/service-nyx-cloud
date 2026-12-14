@extends('layouts.app')

@section('title', 'Hosting')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">INVENTARIO PLESK</p>
            <h1>Hosting</h1>
            <p class="muted">Domini rilevati sui tuoi server e relativo cliente.</p>
        </div>
        <form method="post" action="{{ route('hosting.sync') }}">
            @csrf
            <button class="button" @disabled($servers->isEmpty())>Sincronizza tutti i server</button>
        </form>
    </div>

    <div class="hosting-stats">
        <div><span>Attivi</span><strong>{{ $activeCount }}</strong></div>
        <div><span>Non più rilevati</span><strong>{{ $missingCount }}</strong></div>
        <div><span>Da verificare</span><strong>{{ $conflictCount }}</strong></div>
    </div>

    <details class="panel hosting-servers">
        <summary class="panel-heading hosting-servers-heading"><div><p class="eyebrow">CONFIGURAZIONE</p><h2>Server Plesk</h2></div><span class="hosting-servers-toggle"><span class="muted">{{ $servers->count() }} server</span><span class="hosting-toggle-icon" aria-hidden="true"></span></span></summary>
        <div class="hosting-server-list">
            @forelse($servers as $server)
                <details class="hosting-server">
                    <summary><strong>{{ $server->name }}</strong><span>{{ $server->plesk_url }}</span><small>{{ $server->last_synced_at?->format('d/m/Y H:i') ?? 'Mai sincronizzato' }}</small></summary>
                    <form class="hosting-server-form" method="post" action="{{ route('hosting.servers.update', $server) }}">
                        @csrf @method('PATCH')
                        <label>Nome<input name="name" value="{{ $server->name }}" required></label>
                        <label>URL Plesk<input name="plesk_url" type="url" value="{{ $server->plesk_url }}" required></label>
                        <label>Utente API<input name="plesk_username" value="{{ $server->plesk_username }}" required autocomplete="off"></label>
                        <label>Nuova password API<input name="plesk_password" type="password" placeholder="Lascia vuoto per non modificarla" autocomplete="new-password"></label>
                        <label class="hosting-ssl"><input type="checkbox" name="verify_ssl" value="1" @checked($server->verify_ssl)> Verifica certificato SSL</label>
                        <button class="button button-secondary">Salva server</button>
                    </form>
                </details>
            @empty
                <p class="empty">Non hai ancora configurato server Plesk.</p>
            @endforelse
        </div>
        <details class="hosting-add-server">
            <summary>+ Aggiungi un server Plesk</summary>
            <form class="hosting-server-form" method="post" action="{{ route('hosting.servers.store') }}">
                @csrf
                <label>Nome server<input name="name" placeholder="Es. UX23SRV" required></label>
                <label>URL Plesk<input name="plesk_url" type="url" placeholder="https://plesk.example.it" required></label>
                <label>Utente API<input name="plesk_username" required autocomplete="off"></label>
                <label>Password API<input name="plesk_password" type="password" required autocomplete="new-password"></label>
                <label class="hosting-ssl"><input type="checkbox" name="verify_ssl" value="1" checked> Verifica certificato SSL</label>
                <button class="button">Aggiungi server</button>
            </form>
        </details>
        <p class="hosting-safety">La sincronizzazione è manuale e in sola lettura. Se anche un server non risponde, l’inventario non viene aggiornato. I domini non più presenti restano conservati come inattivi.</p>
    </details>

    <form class="searchbar hosting-filters" method="get">
        <input name="q" value="{{ $search }}" placeholder="Cerca dominio, cliente o server">
        <select name="status" aria-label="Filtra per stato">
            <option value="">Tutti gli stati</option>
            <option value="active" @selected($status === 'active')>Attivi</option>
            <option value="missing" @selected($status === 'missing')>Non più rilevati</option>
            <option value="conflict" @selected($status === 'conflict')>Da verificare</option>
        </select>
        <select name="server" aria-label="Filtra per server Plesk">
            <option value="">Tutti i server</option>
            @foreach ($servers as $server)
                <option value="{{ $server->id }}" @selected((int) $serverId === $server->id)>{{ $server->name }}</option>
            @endforeach
        </select>
        <button class="button">Filtra</button>
    </form>

    <section class="panel">
        <div class="panel-heading"><h2>Domini hosting</h2><span class="muted">{{ $accounts->total() }} risultati</span></div>
        <div class="table-wrap"><table class="hosting-table">
            <thead><tr><th>Dominio</th><th class="hosting-server-column">Server Plesk</th><th>Cliente</th><th>Tipo</th><th>Stato Hosting</th><th>Stato</th><th>Modifica associazione</th></tr></thead>
            <tbody>
                @forelse($accounts as $account)
                    <tr>
                        <td data-label="Dominio"><strong>{{ $account->domain }}</strong>@if($account->plesk_subscription_id)<small>ID {{ $account->plesk_subscription_id }}</small>@endif</td>
                        <td data-label="Server Plesk">
                            @if ($account->status === 'conflict')
                                <span>Più server</span>
                                <small class="hosting-server-names">{{ $servers->whereIn('id', $account->plesk_server_ids ?? [])->pluck('name')->join(' · ') ?: 'Sincronizza per vedere le istanze' }}</small>
                            @else
                                {{ $account->server?->name ?? '—' }}
                            @endif
                        </td>
                        <td data-label="Cliente">{{ $account->client?->name ?? 'Da associare' }}</td>
                        <td data-label="Tipo">{{ $account->hosting_type ?: '—' }}</td>
                        <td data-label="Stato Hosting"><span class="hosting-status hosting-status-{{ $account->status }}">{{ ['active' => 'Attivo', 'missing' => 'Non rilevato', 'conflict' => 'Da verificare'][$account->status] ?? $account->status }}</span></td>
                        <td data-label="Stato">
                            @if ($account->client_id)
                                <span class="association-status"><span class="association-status-dot is-associated" aria-hidden="true"></span>Associato</span>
                            @else
                                <span class="association-status"><span class="association-status-dot" aria-hidden="true"></span>Da associare</span>
                            @endif
                        </td>
                        <td data-label="Modifica associazione">
                            <form method="post" action="{{ route('hosting.client.update', $account) }}" class="hosting-client-form">
                                @csrf @method('PATCH')
                                <select name="client_id" aria-label="Associa {{ $account->domain }} a un cliente">
                                    <option value="">Seleziona cliente…</option>
                                    @foreach($clients as $client)<option value="{{ $client->id }}" @selected($account->client_id === $client->id)>{{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}</option>@endforeach
                                </select>
                                <button class="button button-secondary">Salva</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Aggiungi i server e avvia la sincronizzazione manuale per popolare l’inventario.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if ($accounts->hasPages())
            <nav class="association-pagination" aria-label="Paginazione domini hosting">
                <p class="association-pagination-summary">
                    Risultati <strong>{{ $accounts->firstItem() }}–{{ $accounts->lastItem() }}</strong> di <strong>{{ $accounts->total() }}</strong>
                </p>
                <div class="association-pagination-links">
                    @if ($accounts->onFirstPage())
                        <span class="is-disabled" aria-disabled="true">Precedente</span>
                    @else
                        <a href="{{ $accounts->previousPageUrl() }}" rel="prev">Precedente</a>
                    @endif

                    @foreach ($accounts->getUrlRange(max(1, $accounts->currentPage() - 2), min($accounts->lastPage(), $accounts->currentPage() + 2)) as $page => $url)
                        @if ($page === $accounts->currentPage())
                            <span class="is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($accounts->hasMorePages())
                        <a href="{{ $accounts->nextPageUrl() }}" rel="next">Successiva</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">Successiva</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endsection
