@extends('layouts.app')

@section('title', 'Importazioni')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">AGGIORNAMENTO DATI</p><h1>Importazioni</h1><p class="muted">Carica un export, controlla l’anteprima e conferma solo quando i conteggi ti tornano.</p></div>
    </div>

    @if (session('preview_run_id') && ($preview = \App\Models\ImportRun::find(session('preview_run_id'))))
        <section class="panel import-preview">
            <div class="panel-heading"><div><p class="eyebrow">ANTEPRIMA · {{ strtoupper($preview->source) }}</p><h2>{{ $preview->filename }}</h2></div><span class="status status-pending">Nessuna modifica ancora applicata</span></div>
            <div class="import-counts">
                <div><span>Nuovi</span><strong>{{ $preview->created_count }}</strong></div>
                <div><span>Da aggiornare</span><strong>{{ $preview->updated_count }}</strong></div>
                <div><span>Da associare a un cliente</span><strong>{{ $preview->unmatched_count }}</strong></div>
                <div><span>Esclusi dal file</span><strong>{{ $preview->ignored_count }}</strong></div>
            </div>
            @if (($preview->summary['deactivated'] ?? 0) > 0)
                <p class="import-explanation">Alla conferma verranno archiviati {{ $preview->summary['deactivated'] }} record assenti o disdetti. Restano nello storico e non saranno cancellati.</p>
            @endif
            @if ($preview->source === 'aruba')<p class="import-explanation">Saranno importate le caselle CERTIFICATO. Una casella già censita con stato DISDETTO verrà archiviata; gli altri stati restano esclusi. La certificazione del dominio non viene modificata.</p>@endif
            @if ($preview->source === 'register')<p class="import-explanation">L’ID Register viene conservato esattamente come nel CSV, incluso il carattere #. Il file è trattato come export completo: i servizi assenti verranno archiviati, senza cancellarli.</p>@endif
            @if ($preview->source === 'cookiescript')<p class="import-explanation">Il file è trattato come export completo: i siti assenti verranno archiviati, senza cancellarli.</p>@endif
            @if ($preview->unmatched_count && !empty($preview->summary['samples']))
                <div class="import-samples"><strong>Esempi non associati</strong><span>{{ implode(' · ', $preview->summary['samples']) }}</span><small>La corrispondenza automatica usa un dominio già associato a un cliente; i casi dubbi restano da associare manualmente.</small></div>
            @endif
            <form method="post" action="{{ route('imports.confirm', $preview) }}" class="import-confirm">@csrf<button class="button">Conferma importazione</button><a class="text-link" href="{{ route('imports.index') }}">Annulla anteprima</a></form>
        </section>
    @endif

    <div class="import-grid">
        @foreach ([
            ['clients', 'Anagrafica clienti', 'Excel .xlsx', 'Anagrafica master: aggiorna per codice cliente e partita IVA, senza toccare note o servizi.'],
            ['register', 'Register', 'CSV .csv', 'Servizi e domini: ID originale mantenuto. Le righe assenti dall’export completo vengono archiviate.'],
            ['cookiescript', 'CookieScript', 'CSV .csv', 'Siti e Script ID: le righe assenti dall’export completo vengono archiviate.'],
            ['aruba', 'Aruba PEC', 'Excel .xlsx', 'Importa le caselle certificate e archivia quelle già censite con stato DISDETTO.'],
        ] as [$source, $title, $format, $description])
            <section class="panel import-card">
                <div class="panel-heading"><div><p class="eyebrow">{{ $format }}</p><h2>{{ $title }}</h2></div></div>
                <p class="import-description">{{ $description }}</p>
                <form method="post" action="{{ route('imports.preview') }}" enctype="multipart/form-data" class="import-form">
                    @csrf<input type="hidden" name="source" value="{{ $source }}">
                    <label>File da controllare<input type="file" name="file" accept="{{ $format === 'CSV .csv' ? '.csv,text/csv' : '.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }}" required></label>
                    <button class="button button-secondary">Prepara anteprima</button>
                </form>
            </section>
        @endforeach
    </div>

    <section class="panel history-panel">
        <div class="panel-heading"><h2>Importazioni recenti</h2><span class="muted">Ultime 8</span></div>
        <div class="table-wrap"><table><thead><tr><th>Data</th><th>Fonte</th><th>File</th><th>Esito</th><th>Nuovi</th><th>Aggiornati</th></tr></thead><tbody>
            @forelse ($runs as $run)
                <tr><td>{{ $run->created_at->format('d/m/Y H:i') }}</td><td>{{ ucfirst($run->source) }}</td><td>{{ $run->filename }}</td><td>{{ $run->status === 'completed' ? 'Completato' : 'Anteprima non confermata' }}</td><td>{{ $run->created_count }}</td><td>{{ $run->updated_count }}</td></tr>
            @empty<tr><td colspan="6" class="empty">Non ci sono ancora importazioni.</td>@endforelse
        </tbody></table></div>
    </section>
    <p class="import-safety">Sicurezza: i record archiviati non vengono cancellati. Register e CookieScript sono trattati come export completi; Aruba archivia una casella solo quando il file la indica esplicitamente come DISDETTO. I domini PEC certificati, gestiti separatamente, non vengono modificati dallo stato della casella.</p>
@endsection
