@extends('layouts.app')

@section('title', 'Clienti')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">CONTROLLO ANNUALE</p><h1>Clienti con servizi</h1><p class="muted">Qui compaiono solo clienti con almeno un servizio attivo.</p></div>
        <div class="heading-actions">
            <form class="year-select" method="get">
                <input type="hidden" name="billing" value="{{ $status }}">
                <label for="year">Anno fattura</label>
                <div class="year-control"><input id="year" name="year" type="number" value="{{ $year }}"><button class="button button-secondary">Vai</button></div>
            </form>
        </div>
    </div>

    <section class="summary-grid">
        <div class="summary-card"><span>Tutti i clienti</span><strong>{{ $counts['total'] }}</strong></div>
        <div class="summary-card"><span>Da fatturare nel {{ $year }}</span><strong>{{ $counts['pending'] }}</strong></div>
        <div class="summary-card"><span>Fatturati nel {{ $year }}</span><strong>{{ $counts['invoiced'] }}</strong></div>
    </section>

    <form class="searchbar" method="get">
        <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="billing" value="{{ $status }}">
        <input name="q" value="{{ $search }}" placeholder="Cerca cliente, codice, partita IVA, dominio o casella">
        <div class="search-actions">
            <button class="button">Cerca cliente</button>
            <a class="button button-accent" href="{{ route('services.create') }}">＋ Nuovo servizio</a>
            <nav class="billing-filters" aria-label="Filtra clienti per fatturazione {{ $year }}">
                <a class="billing-filter {{ $status === '' ? 'is-active' : '' }}" href="{{ route('clients.index', ['year' => $year, 'q' => $search]) }}" @if($status === '') aria-current="page" @endif>Tutti</a>
                <a class="billing-filter {{ $status === 'pending' ? 'is-active' : '' }}" href="{{ route('clients.index', ['year' => $year, 'billing' => 'pending', 'q' => $search]) }}" @if($status === 'pending') aria-current="page" @endif>Da fatturare</a>
                <a class="billing-filter {{ $status === 'invoiced' ? 'is-active' : '' }}" href="{{ route('clients.index', ['year' => $year, 'billing' => 'invoiced', 'q' => $search]) }}" @if($status === 'invoiced') aria-current="page" @endif>Fatturati</a>
            </nav>
        </div>
    </form>

    <section class="panel">
        <div class="panel-heading"><h2>Elenco clienti</h2><span class="muted">{{ $clients->total() }} risultati</span></div>
        <div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Codice</th><th>Servizi attivi</th><th>Fatturazione {{ $year }}</th><th></th><th class="note-column">Nota</th></tr></thead><tbody>
            @forelse ($clients as $client)
                @php($cycle = $client->billingCycles->first())
                <tr>
                    <td><a class="client-link" href="{{ route('clients.show', $client) }}">{{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}</a><small>{{ $client->vat_number ?: 'P. IVA non indicata' }}</small></td>
                    <td>{{ $client->accounting_code ?: '—' }}</td>
                    <td><span class="count-pill">{{ $client->active_services_count + $client->active_hosting_count }}</span></td>
                    <td>@if ($cycle)<span class="status status-done">Fattura emessa{{ $cycle->invoiced_at ? ' '.$cycle->invoiced_at->format('d/m/Y') : '' }}</span><small @if($cycle->period_starts_at->format('d/m') !== '31/03' || $cycle->period_ends_at->format('d/m') !== '31/03') style="color:#a64238;font-weight:700" @endif>{{ $cycle->period_starts_at->format('d/m/Y') }} – {{ $cycle->period_ends_at->format('d/m/Y') }}</small>@else<span class="status status-pending">Da fatturare</span>@endif</td>
                    <td><a class="text-link" href="{{ route('clients.show', $client) }}">Apri →</a></td>
                    <td class="note-column">@if (filled($client->notes))<a class="client-note-indicator" href="{{ route('clients.show', $client) }}" aria-label="Apri la scheda di {{ $client->name }}: presente una nota interna" aria-describedby="client-note-tooltip" data-note="{{ $client->notes }}"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h6"/></svg></a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Nessun cliente con servizi associati. <a class="text-link" href="{{ route('services.unassigned') }}">Associa i servizi importati</a></td></tr>
            @endforelse
        </tbody></table></div>
        @if ($clients->hasPages())
            <nav class="association-pagination" aria-label="Paginazione clienti">
                <p class="association-pagination-summary">
                    Risultati <strong>{{ $clients->firstItem() }}–{{ $clients->lastItem() }}</strong> di <strong>{{ $clients->total() }}</strong>
                </p>
                <div class="association-pagination-links">
                    @if ($clients->onFirstPage())
                        <span class="is-disabled" aria-disabled="true">Precedente</span>
                    @else
                        <a href="{{ $clients->previousPageUrl() }}" rel="prev">Precedente</a>
                    @endif

                    @foreach ($clients->getUrlRange(max(1, $clients->currentPage() - 2), min($clients->lastPage(), $clients->currentPage() + 2)) as $page => $url)
                        @if ($page === $clients->currentPage())
                            <span class="is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($clients->hasMorePages())
                        <a href="{{ $clients->nextPageUrl() }}" rel="next">Successiva</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">Successiva</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>
    <div id="client-note-tooltip" class="client-note-tooltip" role="tooltip" hidden></div>
@endsection
