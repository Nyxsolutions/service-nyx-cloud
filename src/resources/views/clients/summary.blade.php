<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riepilogo servizi · {{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}</title>
    <style>
        :root{font-family:Arial,sans-serif;color:#20312d}*{box-sizing:border-box}body{margin:0;background:#f1f3ed}.actions{max-width:900px;margin:22px auto 14px;display:flex;justify-content:flex-end;gap:10px}.actions button{border:0;border-radius:8px;padding:11px 16px;background:#174b3e;color:white;font-weight:700;cursor:pointer}.sheet{max-width:900px;margin:0 auto 36px;background:white;padding:48px 56px;box-shadow:0 10px 40px #18382c12}.masthead{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:24px;border-bottom:2px solid #d8f278}.brand{font-weight:800;letter-spacing:.02em;color:#174b3e}.date{text-align:right;color:#71807b;font-size:12px}.eyebrow{margin:30px 0 8px;color:#668078;font-size:10px;letter-spacing:.14em;font-weight:700;text-transform:uppercase}h1{font-size:30px;letter-spacing:-.04em;margin:0 0 8px}.client-meta{color:#71807b;font-size:13px;line-height:1.6}.intro{margin:30px 0 22px;line-height:1.55;font-size:14px}.service-table{width:100%;border-collapse:collapse;font-size:13px}.service-table th{text-align:left;color:#71807b;text-transform:uppercase;font-size:10px;letter-spacing:.08em;padding:12px 10px;border-bottom:1px solid #dce4dc}.service-table td{padding:14px 10px;border-bottom:1px solid #e8ebe4;vertical-align:top}.service-table td:first-child{font-weight:700}.service-table small{display:block;color:#71807b;margin-top:4px;font-weight:400}.footnote{margin-top:22px;color:#71807b;font-size:11px;line-height:1.5}.footnote p{margin:0}.footnote p+p{margin-top:8px}.signatures{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:55px}.signature{border-top:1px solid #9aa8a0;padding-top:8px;color:#71807b;font-size:11px}.empty{padding:28px 10px;text-align:center;color:#71807b}.footer{margin-top:48px;padding-top:14px;border-top:1px solid #dce4dc;color:#71807b;font-size:10px;display:flex;justify-content:space-between}@media(max-width:700px){.sheet{margin:0;padding:30px 20px;box-shadow:none}.actions{padding:0 18px}.masthead{gap:20px}.signatures{gap:20px}}@media print{body{background:white}.actions{display:none}.sheet{max-width:none;margin:0;padding:0;box-shadow:none}.service-table{break-inside:auto}.service-table tr{break-inside:avoid}.signatures{break-inside:avoid}}
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Stampa / Salva PDF</button></div>
    <main class="sheet">
        <header class="masthead"><div class="brand">{{ config('app.name', 'Registro servizi') }}</div><div class="date">Riepilogo aggiornato al {{ now()->format('d/m/Y') }}</div></header>
        <p class="eyebrow">Servizi del cliente</p>
        <h1>{{ mb_convert_case($client->name, MB_CASE_TITLE, 'UTF-8') }}</h1>
        <div class="client-meta">@if($client->vat_number)Partita IVA {{ $client->vat_number }}@endif @if($client->email) · {{ $client->email }}@endif</div>
        <p class="intro">Di seguito trovi il riepilogo dei servizi attualmente associati alla tua anagrafica, per verifica e conferma.</p>
        <table class="service-table">
            <thead><tr><th>Servizio</th><th>Dominio / Servizio / Mailbox</th></tr></thead>
            <tbody>
                @if($client->services->isEmpty() && $client->hostingAccounts->isEmpty())
                    <tr><td colspan="2" class="empty">Nessun servizio attivo registrato.</td></tr>
                @endif
                @foreach($client->services as $service)
                    @php
                        $reportServiceName = match ($service->source) {
                            'cookiescript' => 'GDPR Compliance',
                            'aruba' => 'PEC',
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
                    <tr><td>{{ $reportServiceName }}<small>{{ $service->provider ?: ucfirst($service->source) }}</small>@if($storageDetails)<small>{{ implode(' · ', $storageDetails) }}</small>@endif</td><td>{{ $service->account_email ?: $service->domain ?: '—' }}</td></tr>
                @endforeach
                @foreach($client->hostingAccounts as $hosting)
                    <tr><td>Hosting web<small>{{ $hosting->server?->name ?: 'Plesk' }}</small></td><td>{{ $hosting->domain }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="footnote">
            <p><strong>Rinnovo e disdetta.</strong> I servizi si rinnovano automaticamente, salvo disdetta comunicata con almeno 30 giorni di anticipo rispetto alla data di rinnovo.</p>
            <p><strong>Condizioni economiche.</strong> Gli importi concordati in occasione della prima fatturazione possono variare in seguito ad adeguamenti stabiliti dai rispettivi fornitori, secondo tempi e modalità da questi definiti. Tali variazioni potrebbero non essere precedute da una comunicazione individuale da parte nostra.</p>
            <p>Il presente riepilogo riporta i servizi associati alla tua anagrafica alla data indicata. Per richieste di modifica o cessazione, contattaci rispondendo alla comunicazione di accompagnamento.</p>
        </div>
        <div class="signatures"><div class="signature">Per {{ config('app.name', 'Registro servizi') }}</div><div class="signature">Per presa visione del cliente</div></div>
        <footer class="footer"><span>{{ config('app.name', 'Registro servizi') }}</span><span>{{ $client->accounting_code ? 'Rif. cliente '.$client->accounting_code : '' }}</span></footer>
    </main>
</body>
</html>
