@extends('layouts.app')

@section('title', 'Nuovo servizio')

@section('content')
    <a class="back-link" href="{{ route('clients.index') }}">← Elenco clienti con servizi</a>
    <div class="page-heading"><div><p class="eyebrow">INSERIMENTO MANUALE</p><h1>Nuovo servizio</h1><p class="muted">Seleziona un cliente dall’anagrafica completa e una voce standard dal catalogo.</p></div><a class="button button-secondary" href="{{ route('service-catalog.index') }}">Gestisci catalogo</a></div>
    <section class="panel form-panel">
        <form class="form-grid" method="post" action="{{ route('services.store') }}">
            @csrf
            <label class="full-width">Cerca cliente
                <input id="client-filter" type="search" placeholder="Digita nome, codice o partita IVA per filtrare">
            </label>
            <label class="full-width">Cliente
                <select id="client-select" name="client_id" size="7" required>
                    @foreach($clients as $client)
                        <option value="{{ $client->id }}" data-search="{{ mb_strtolower($client->name.' '.$client->accounting_code.' '.$client->vat_number) }}">{{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}{{ $client->accounting_code ? ' · '.$client->accounting_code : '' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="full-width">Servizio da catalogo
                <select name="service_catalog_id" required>
                    <option value="">Seleziona un servizio</option>
                    @foreach($catalogServices as $catalogService)<option value="{{ $catalogService->id }}" @selected(old('service_catalog_id') == $catalogService->id)>{{ $catalogService->name }}</option>@endforeach
                </select>
                @if($catalogServices->isEmpty())<small>Il catalogo è vuoto. <a class="text-link" href="{{ route('service-catalog.index') }}">Crea la prima voce</a>.</small>@endif
            </label>
            <label>Fornitore<input name="provider" list="provider-suggestions" value="{{ old('provider') }}" placeholder="Seleziona o digita un fornitore"><small>Scegli un valore esistente o inseriscine uno nuovo: sarà proposto nei prossimi inserimenti.</small></label>
            <label>Dominio<input name="domain" value="{{ old('domain') }}" placeholder="esempio.it"></label>
            <label>Casella email<input type="email" name="account_email" value="{{ old('account_email') }}"></label>
            <label>Scadenza<input type="date" name="expires_at" value="{{ old('expires_at') }}"></label>
            <label class="full-width">Note<textarea name="notes" rows="3">{{ old('notes') }}</textarea></label>
            <button class="button form-submit">Crea e assegna servizio</button>
        </form>
    </section>
    <datalist id="provider-suggestions">
        @foreach($providers as $provider)<option value="{{ $provider }}">@endforeach
    </datalist>
    <script>
        const filter = document.getElementById('client-filter');
        const select = document.getElementById('client-select');
        filter.addEventListener('input', () => {
            const query = filter.value.trim().toLocaleLowerCase('it');
            for (const option of select.options) option.hidden = query !== '' && !option.dataset.search.includes(query);
        });
    </script>
@endsection
