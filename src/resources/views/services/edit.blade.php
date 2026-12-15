@extends('layouts.app')

@section('title', 'Modifica servizio')

@section('content')
    <a class="back-link" href="{{ route('clients.show', $serviceRecord->client_id) }}">← Torna alla scheda cliente</a>
    <div class="page-heading"><div><p class="eyebrow">SERVIZIO MANUALE</p><h1>Modifica servizio</h1><p class="muted">{{ $serviceRecord->client->name }}</p></div></div>
    <section class="panel">
        <form class="form-grid" method="post" action="{{ route('services.update', $serviceRecord) }}">
            @csrf @method('PATCH')
            <label class="full-width">Servizio da catalogo
                <select name="service_catalog_id" required>
                    @foreach($catalog as $item)<option value="{{ $item->id }}" @selected(old('service_catalog_id', $serviceRecord->service_catalog_id) == $item->id)>{{ $item->name }}</option>@endforeach
                </select>
            </label>
            <label>Fornitore<input name="provider" list="edit-providers" value="{{ old('provider', $serviceRecord->provider) }}"></label>
            <label>Dominio<input name="domain" value="{{ old('domain', $serviceRecord->domain) }}"></label>
            <label>Casella email<input type="email" name="account_email" value="{{ old('account_email', $serviceRecord->account_email) }}"></label>
            <label>Scadenza<input type="date" name="expires_at" value="{{ old('expires_at', $serviceRecord->expires_at?->format('Y-m-d')) }}"></label>
            <label class="full-width">Note<textarea name="notes" rows="3">{{ old('notes', $serviceRecord->notes) }}</textarea></label>
            <button class="button form-submit">Salva modifiche</button>
        </form>
    </section>
    <datalist id="edit-providers">@foreach($providers as $provider)<option value="{{ $provider }}">@endforeach</datalist>
@endsection
