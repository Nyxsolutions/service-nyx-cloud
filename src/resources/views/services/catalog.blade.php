@extends('layouts.app')

@section('title', 'Catalogo servizi')

@section('content')
    <a class="back-link" href="{{ route('clients.index') }}">← Clienti</a>
    <div class="page-heading"><div><p class="eyebrow">ELENCO STANDARD</p><h1>Catalogo servizi</h1><p class="muted">Rinomina una voce una volta: tutte le schede collegate si aggiornano.</p></div></div>

    <section class="panel catalog-create">
        <div class="panel-heading"><div><p class="eyebrow">NUOVA VOCE</p><h2>Aggiungi al catalogo</h2></div></div>
        <form class="form-grid" method="post" action="{{ route('service-catalog.store') }}">
            @csrf
            <label>Nome standard<input name="name" required maxlength="255" placeholder="Es. SMTP AUTH - Turbo SMTP"></label>
            <label>Categoria facoltativa<input name="category" maxlength="100" placeholder="Es. Email, Hosting, PEC"></label>
            <button class="button form-submit">Aggiungi voce</button>
        </form>
    </section>

    <section class="panel catalog-list">
        <div class="panel-heading"><h2>Voci disponibili</h2><span class="muted">{{ $catalog->where('is_active', true)->count() }} attive</span></div>
        @forelse($catalog as $item)
            <div class="catalog-row {{ $item->is_active ? '' : 'catalog-row-archived' }}">
                <form class="catalog-edit" method="post" action="{{ route('service-catalog.update', $item) }}">
                    @csrf @method('PATCH')
                    <label>Nome<input name="name" value="{{ $item->name }}" required></label>
                    <label>Categoria<input name="category" value="{{ $item->category }}"></label>
                    <span class="catalog-usage">{{ $item->service_records_count }} schede</span>
                    <button class="button button-secondary">Salva</button>
                </form>
                <form method="post" action="{{ route('service-catalog.toggle', $item) }}">
                    @csrf @method('PATCH')
                    <button class="text-button" type="submit">{{ $item->is_active ? 'Archivia' : 'Riattiva' }}</button>
                </form>
            </div>
        @empty
            <p class="empty">Il catalogo è vuoto. Aggiungi le voci standard che usi più spesso.</p>
        @endforelse
    </section>
@endsection
