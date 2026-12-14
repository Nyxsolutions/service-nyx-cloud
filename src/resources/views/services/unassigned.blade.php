@extends('layouts.app')

@section('title', 'Servizi da associare')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">COLLEGAMENTI MANUALI</p><h1>Servizi da associare</h1><p class="muted">Scegli il cliente per i servizi importati o gli hosting Plesk. I collegamenti sono salvati uno alla volta.</p></div>
        <div class="unassigned-total"><strong>{{ $unassignedCount }}</strong><span>ancora da associare</span></div>
    </div>

    <form class="searchbar association-filters" method="get">
        <input name="q" value="{{ $search }}" placeholder="Cerca dominio, casella o ID origine">
        <select name="source" aria-label="Filtra per origine"><option value="">Tutte le origini</option><option value="register" @selected($source === 'register')>Register</option><option value="cookiescript" @selected($source === 'cookiescript')>CookieScript</option><option value="aruba" @selected($source === 'aruba')>Aruba PEC</option><option value="plesk" @selected($source === 'plesk')>Hosting Plesk</option></select>
        <button class="button">Filtra</button>
    </form>

    <section class="panel">
        <div class="panel-heading"><h2>Da associare</h2><span class="muted">{{ $items->total() }} risultati</span></div>
        <div class="table-wrap"><table class="association-table"><thead><tr><th>Origine</th><th>Servizio</th><th>Dominio / casella</th>@if($source === 'aruba')<th>Taglio casella</th>@endif<th>Riferimento</th><th>Associazione</th><th>Cliente da associare</th></tr></thead><tbody>
            @forelse ($items as $item)
                @if ($source === 'plesk')
                    <tr>
                        <td data-label="Origine"><span class="source-pill source-plesk">Plesk</span></td>
                        <td data-label="Servizio"><strong>Hosting Plesk</strong><small>{{ $item->status === 'conflict' ? 'Da verificare' : 'Attivo' }}</small>@if($item->status === 'conflict')<small class="association-server-names">{{ $servers->whereIn('id', $item->plesk_server_ids ?? [])->pluck('name')->join(' · ') ?: 'Sincronizza per vedere le istanze' }}</small>@elseif($item->server)<small>{{ $item->server->name }}</small>@endif</td>
                        <td data-label="Dominio / casella">{{ $item->domain }}</td>
                        <td data-label="Riferimento" class="external-id">{{ $item->plesk_subscription_id ?: '—' }}</td>
                        <td data-label="Associazione"><span class="association-status"><span class="association-status-dot" aria-hidden="true"></span>Da associare</span></td>
                        <td data-label="Cliente da associare">
                            <form class="association-form" method="post" action="{{ route('hosting.client.update', $item) }}">
                                @csrf @method('PATCH')
                                <select name="client_id" required aria-label="Seleziona cliente per {{ $item->domain }}">
                                    <option value="">Seleziona cliente…</option>
                                    @foreach($clients as $client)<option value="{{ $client->id }}">{{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}{{ $client->accounting_code ? ' · '.$client->accounting_code : '' }}</option>@endforeach
                                </select>
                                <button class="button button-accent">Associa</button>
                            </form>
                        </td>
                    </tr>
                @else
                <tr>
                    <td data-label="Origine"><span class="source-pill source-{{ $item->source }}">{{ $item->provider ?: ucfirst($item->source) }}</span></td>
                    <td data-label="Servizio"><strong>{{ $item->serviceCatalog?->name ?: $item->source_description ?: 'Servizio da classificare' }}</strong>@if($item->source_status)<small>{{ $item->source_status }}</small>@endif</td>
                    <td data-label="Dominio / casella">{{ $item->account_email ?: $item->domain ?: '—' }}</td>
                    @if($source === 'aruba')
                        @php
                            $mailboxData = $item->source_data ?? [];
                            $inboxTotal = trim((string) data_get($mailboxData, 'Inbox Tot (GB)', ''));
                            $inboxExtra = trim((string) data_get($mailboxData, 'Extra Inbox (Gb)', ''));
                            $archiveTotal = trim((string) data_get($mailboxData, 'Archivio tot (Gb)', ''));
                            $archiveExtra = trim((string) data_get($mailboxData, 'Extra Archivio (Gb)', ''));
                            $archiveLabel = $archiveTotal !== ''
                                ? 'Archivio: '.$archiveTotal.' GB'.($archiveExtra !== '' ? ' ('.$archiveExtra.' GB extra)' : '')
                                : null;
                        @endphp
                        <td data-label="Taglio casella">
                            @if($inboxTotal !== '')
                                <strong>{{ $inboxTotal }} GB</strong>
                                @if($inboxExtra !== '')<small>{{ $inboxExtra }} GB extra inbox</small>@endif
                                @if($archiveLabel)
                                    <small>{{ $archiveLabel }}</small>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                    @endif
                    <td data-label="Riferimento" class="external-id">{{ $item->product_code ?: $item->source_external_id ?: '—' }}</td>
                    <td data-label="Associazione"><span class="association-status"><span class="association-status-dot" aria-hidden="true"></span>Da associare</span></td>
                    <td data-label="Cliente da associare">
                        <form class="association-form" method="post" action="{{ route('services.association.update', $item) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="q" value="{{ $search }}"><input type="hidden" name="source" value="{{ $source }}">
                            <select name="client_id" required aria-label="Seleziona cliente per {{ $item->account_email ?: $item->domain ?: $item->source_external_id }}">
                                <option value="">Seleziona cliente…</option>
                                @foreach($clients as $client)<option value="{{ $client->id }}">{{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}{{ $client->accounting_code ? ' · '.$client->accounting_code : '' }}</option>@endforeach
                            </select>
                            <button class="button button-accent">Associa</button>
                        </form>
                    </td>
                </tr>
                @endif
            @empty
                <tr><td colspan="{{ $source === 'aruba' ? 7 : 6 }}" class="empty">Non ci sono servizi da associare con questi filtri.</td></tr>
            @endforelse
        </tbody></table></div>
        @if ($items->hasPages())
            <nav class="association-pagination" aria-label="Paginazione servizi da associare">
                <p class="association-pagination-summary">
                    Risultati <strong>{{ $items->firstItem() }}–{{ $items->lastItem() }}</strong> di <strong>{{ $items->total() }}</strong>
                </p>
                <div class="association-pagination-links">
                    @if ($items->onFirstPage())
                        <span class="is-disabled" aria-disabled="true">Precedente</span>
                    @else
                        <a href="{{ $items->previousPageUrl() }}" rel="prev">Precedente</a>
                    @endif

                    @foreach ($items->getUrlRange(max(1, $items->currentPage() - 2), min($items->lastPage(), $items->currentPage() + 2)) as $page => $url)
                        @if ($page === $items->currentPage())
                            <span class="is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($items->hasMorePages())
                        <a href="{{ $items->nextPageUrl() }}" rel="next">Successiva</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">Successiva</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endsection
