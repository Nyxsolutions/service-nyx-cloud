@extends('layouts.app')

@section('title', mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8'))

@section('content')
    <a class="back-link" href="{{ route('clients.index') }}">← Tutti i clienti</a>
    <div class="page-heading client-heading">
        <div><p class="eyebrow">SCHEDA CLIENTE</p><h1>{{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}</h1><p class="muted">Codice {{ $client->accounting_code ?: '—' }} · P. IVA {{ $client->vat_number ?: '—' }}</p></div>
        <div class="client-contact">{{ $client->email ?: '' }}<br>{{ $client->phone ?: '' }}</div>
    </div>

    <div class="summary-action"><a class="button" href="{{ route('clients.summary', $client) }}" target="_blank" rel="noopener">Prepara riepilogo per il cliente</a></div>

    @php
        $inventoryCount = $client->services->count() + $client->hostingAccounts->count();
    @endphp
    <section class="panel">
        <div class="panel-heading"><div><p class="eyebrow">INVENTARIO COMPLETO</p><h2>Servizi e hosting attivi <span class="count-pill">{{ $inventoryCount }}</span></h2></div></div>
        <div class="table-wrap"><table><thead><tr><th>Servizio</th><th>Dominio / casella</th><th>Fornitore</th><th>Riferimento fonte</th><th>Scadenza</th><th>Sposta a</th><th>Azioni</th></tr></thead><tbody>
            @if ($inventoryCount === 0)
                <tr><td colspan="7" class="empty">Non ci sono ancora servizi o hosting attivi associati.</td></tr>
            @endif
            @foreach ($client->services as $service)
                @php
                    $displayServiceName = match ($service->source) {
                        'cookiescript' => 'GDPR Compliance',
                        'aruba' => 'Mailbox PEC',
                        default => $service->serviceCatalog?->name ?: $service->source_description ?: 'Da classificare',
                    };
                    $sourceData = $service->source_data ?? [];
                    $inboxTotal = trim((string) data_get($sourceData, 'Inbox Tot (GB)', ''));
                    $inboxExtra = trim((string) data_get($sourceData, 'Extra Inbox (Gb)', ''));
                    $archiveTotal = trim((string) data_get($sourceData, 'Archivio tot (Gb)', ''));
                    $archiveExtra = trim((string) data_get($sourceData, 'Extra Archivio (Gb)', ''));
                    $storageDetails = [];
                    if ($inboxTotal !== '') $storageDetails[] = 'Inbox '.$inboxTotal.' GB'.($inboxExtra !== '' ? ' ('.$inboxExtra.' GB extra)' : '');
                    if ($archiveTotal !== '') $storageDetails[] = 'Archivio '.$archiveTotal.' GB'.($archiveExtra !== '' ? ' ('.$archiveExtra.' GB extra)' : '');
                @endphp
                <tr>
                    <td class="service-name">{{ $displayServiceName }}@if($storageDetails)<small>{{ implode(' · ', $storageDetails) }}</small>@endif @if($service->needs_review)<small>Da verificare</small>@endif</td>
                    <td>{{ $service->account_email ?: $service->domain ?: '—' }}</td>
                    <td>{{ $service->provider ?: '—' }}</td>
                    <td class="external-id">{{ $service->product_code ?: $service->source_external_id ?: '—' }}</td>
                    <td>{{ $service->expires_at?->format('d/m/Y') ?: '—' }}</td>
                    <td>
                        <form class="service-move-form" method="post" action="{{ route('services.client.reassign', $service) }}" onsubmit="return confirm('Confermi lo spostamento di questo servizio?')">
                            @csrf @method('PATCH')
                            <select name="client_id" aria-label="Sposta {{ $displayServiceName }} a un altro cliente" required>
                                @foreach($clients as $targetClient)
                                    <option value="{{ $targetClient->id }}" @selected($targetClient->id === $client->id)>{{ mb_convert_case($targetClient->name, MB_CASE_TITLE, 'UTF-8') }}{{ $targetClient->accounting_code ? ' · '.$targetClient->accounting_code : '' }}</option>
                                @endforeach
                            </select>
                            <button class="button button-secondary">Sposta</button>
                        </form>
                    </td>
                    <td>@if($service->source === 'manual')<div class="manual-service-actions"><a class="button button-secondary service-action-icon" href="{{ route('services.edit', $service) }}" aria-label="Modifica {{ $displayServiceName }}" title="Modifica"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg></a><form method="post" action="{{ route('services.archive', $service) }}" onsubmit="return confirm('Vuoi archiviare questo servizio? Non comparirà più tra quelli attivi, ma resterà conservato nello storico.')">@csrf @method('PATCH')<button class="button button-archive service-action-icon" type="submit" aria-label="Archivia {{ $displayServiceName }}" title="Archivia"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 4h18v4H3z"/><path d="M5 8v12h14V8M9 12h6"/></svg></button></form></div>@else<span class="muted">Importato</span>@endif</td>
                </tr>
            @endforeach
            @foreach ($client->hostingAccounts as $hosting)
                <tr>
                    <td class="service-name">Hosting web<small>{{ $hosting->hosting_type ?: 'Hosting Plesk' }}</small></td>
                    <td>{{ $hosting->domain }}</td>
                    <td>{{ $hosting->server?->name ?: 'Plesk' }}</td>
                    <td class="external-id">{{ $hosting->plesk_subscription_id ?: 'Plesk #'.$hosting->id }}</td>
                    <td>—</td>
                    <td>
                        <form class="service-move-form" method="post" action="{{ route('hosting.client.update', $hosting) }}" onsubmit="return confirm('Confermi lo spostamento di questo hosting?')">
                            @csrf @method('PATCH')
                            <select name="client_id" aria-label="Sposta hosting {{ $hosting->domain }} a un altro cliente" required>
                                @foreach($clients as $targetClient)
                                    <option value="{{ $targetClient->id }}" @selected($targetClient->id === $client->id)>{{ mb_convert_case($targetClient->name, MB_CASE_TITLE, 'UTF-8') }}{{ $targetClient->accounting_code ? ' · '.$targetClient->accounting_code : '' }}</option>
                                @endforeach
                            </select>
                            <button class="button button-secondary">Sposta</button>
                        </form>
                    </td>
                    <td><span class="muted">Plesk</span></td>
                </tr>
            @endforeach
        </tbody></table></div>
    </section>

    <section class="panel internal-notes">
        <div class="panel-heading"><div><p class="eyebrow">PRIVATO</p><h2>Note interne · solo per te</h2></div></div>
        <form class="notes-form" method="post" action="{{ route('clients.notes.update', $client) }}">
            @csrf @method('PATCH')
            <textarea name="notes" rows="4" maxlength="5000" placeholder="Promemoria e informazioni riservate sul cliente">{{ old('notes', $client->notes) }}</textarea>
            <button class="button button-secondary">Salva nota interna</button>
        </form>
    </section>

    <div class="detail-grid">
        <section class="panel">
            <div class="panel-heading"><div><p class="eyebrow">FATTURAZIONE</p><h2>Registra fattura emessa</h2></div></div>
            <form class="form-grid" method="post" action="{{ route('clients.billing-cycles.store', $client) }}">
                @csrf
                <label>Inizio periodo<input required type="date" name="period_starts_at" value="{{ old('period_starts_at') }}"></label>
                <label>Fine periodo<input required type="date" name="period_ends_at" value="{{ old('period_ends_at') }}"></label>
                <label>Data emissione<input required type="date" name="invoiced_at" value="{{ old('invoiced_at', now()->toDateString()) }}"></label>
                <button class="button form-submit">Segna fattura emessa</button>
            </form>
        </section>
        <section class="panel">
            <div class="panel-heading"><div><p class="eyebrow">INSERIMENTO LIBERO</p><h2>Aggiungi servizio</h2></div></div>
            <form class="form-grid" method="post" action="{{ route('clients.services.store', $client) }}">
                @csrf
                <label class="full-width">Servizio da catalogo
                    <select name="service_catalog_id" required>
                        <option value="">Seleziona un servizio</option>
                        @foreach($catalogServices as $catalogService)<option value="{{ $catalogService->id }}" @selected(old('service_catalog_id') == $catalogService->id)>{{ $catalogService->name }}</option>@endforeach
                    </select>
                    @if($catalogServices->isEmpty())<small>Prima crea le voci in <a class="text-link" href="{{ route('service-catalog.index') }}">Catalogo servizi</a>.</small>@endif
                </label>
                <label>Fornitore<input name="provider" list="provider-suggestions" value="{{ old('provider') }}" placeholder="Seleziona o digita un fornitore"><small>Scegli un valore esistente o inseriscine uno nuovo: sarà proposto nei prossimi inserimenti.</small></label>
                <label>Dominio<input name="domain" value="{{ old('domain') }}" placeholder="esempio.it"></label>
                <label>Casella email<input type="email" name="account_email" value="{{ old('account_email') }}"></label>
                <label>Scadenza<input type="date" name="expires_at" value="{{ old('expires_at') }}"></label>
                <label class="full-width">Note<textarea name="notes" rows="2">{{ old('notes') }}</textarea></label>
                <button class="button form-submit">Aggiungi alla scheda</button>
            </form>
        </section>
    </div>

    <datalist id="provider-suggestions">
        @foreach($providers as $provider)<option value="{{ $provider }}">@endforeach
    </datalist>

    <section class="panel history-panel"><div class="panel-heading"><div><p class="eyebrow">STORICO</p><h2>Periodi fatturati</h2></div></div>
        @forelse ($client->billingCycles as $cycle)
            <div class="history-row"><span class="status status-done">Fattura emessa {{ $cycle->invoiced_at->format('d/m/Y') }}</span><span>{{ $cycle->period_starts_at->format('d/m/Y') }} – {{ $cycle->period_ends_at->format('d/m/Y') }}</span><form method="post" action="{{ route('clients.billing-cycles.destroy', [$client, $cycle]) }}" onsubmit="return confirm('Vuoi rimuovere questa fatturazione dallo storico?')">@csrf @method('DELETE')<button class="history-delete" type="submit">Rimuovi</button></form></div>
        @empty <p class="empty">Nessun periodo fatturato registrato.</p> @endforelse
    </section>
@endsection
