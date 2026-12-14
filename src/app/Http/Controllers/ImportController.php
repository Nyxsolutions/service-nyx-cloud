<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ImportRun;
use App\Models\ServiceCatalog;
use App\Models\ServiceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use ZipArchive;

class ImportController extends Controller
{
    private const SOURCES = ['clients', 'register', 'cookiescript', 'aruba'];

    public function index(): View
    {
        $runs = ImportRun::latest()->limit(8)->get();
        return view('imports.index', compact('runs'));
    }

    public function preview(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', 'in:clients,register,cookiescript,aruba'],
            'file' => ['required', 'file', 'max:20480'],
        ]);
        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        $expected = in_array($data['source'], ['clients', 'aruba'], true) ? 'xlsx' : 'csv';
        if ($extension !== $expected) return back()->withErrors(['file' => "Per questa importazione seleziona un file .{$expected}."]);

        try {
            $rows = $this->parse($data['source'], $request->file('file')->getRealPath());
            $summary = $this->analyze($data['source'], $rows);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        $hash = hash_file('sha256', $request->file('file')->getRealPath());
        $run = ImportRun::create([
            'source' => $data['source'], 'filename' => $request->file('file')->getClientOriginalName(),
            'file_hash' => $hash, 'status' => 'preview', 'rows_seen' => count($rows),
            'created_count' => $summary['created'], 'updated_count' => $summary['updated'],
            'unmatched_count' => $summary['unmatched'], 'ignored_count' => $summary['ignored'],
            'summary' => $summary,
        ]);
        $path = "import-previews/{$run->id}-".Str::random(24).'.json';
        Storage::disk('local')->put($path, json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $run->update(['summary' => [...$summary, 'preview_path' => $path]]);

        return redirect()->route('imports.index')->with('preview_run_id', $run->id);
    }

    public function confirm(ImportRun $importRun): RedirectResponse
    {
        abort_unless($importRun->status === 'preview', 404);
        $path = $importRun->summary['preview_path'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 410, 'Anteprima scaduta: carica nuovamente il file.');
        $rows = json_decode(Storage::disk('local')->get($path), true, flags: JSON_THROW_ON_ERROR);

        $counts = DB::transaction(fn () => $this->apply($importRun->source, $rows, $importRun->id));
        $importRun->update([
            'status' => 'completed', 'created_count' => $counts['created'], 'updated_count' => $counts['updated'],
            'unmatched_count' => $counts['unmatched'], 'ignored_count' => $counts['ignored'],
            'summary' => $counts, 'completed_at' => now(),
        ]);
        Storage::disk('local')->delete($path);

        $archivedMessage = $counts['deactivated'] > 0
            ? ' '.$counts['deactivated'].' record archiviati, conservati nello storico.'
            : '';

        return redirect()->route('imports.index')->with('success', 'Import completato: '.$counts['created'].' creati, '.$counts['updated'].' aggiornati, '.$counts['unmatched'].' da associare.'.$archivedMessage.' Nessuna riga è stata cancellata.');
    }

    private function parse(string $source, string $path): array
    {
        $rows = in_array($source, ['clients', 'aruba'], true) ? $this->xlsx($path) : $this->csv($path);
        $normalized = match ($source) {
            'clients' => $this->clientRows($rows),
            'register' => $this->registerRows($rows),
            'cookiescript' => $this->cookieRows($rows),
            'aruba' => $this->arubaRows($rows),
        };
        return $source === 'clients' ? $normalized : $this->deduplicate($normalized);
    }

    private function analyze(string $source, array $rows): array
    {
        $created = $updated = $unmatched = $ignored = $deactivated = 0;
        $samples = [];
        foreach ($rows as $row) {
            if ($row['_ignore'] ?? false) { $ignored++; continue; }
            if ($row['_archive'] ?? false) {
                $existing = ServiceRecord::where('source', $source)->where('source_external_id', $row['source_external_id'])->first();
                $existing?->is_active ? $deactivated++ : $ignored++;
                continue;
            }
            if ($source === 'clients') {
                $client = $this->findClient($row);
                $client ? $updated++ : $created++;
                continue;
            }
            $existing = ServiceRecord::where('source', $source)->where('source_external_id', $row['source_external_id'])->first();
            $existing ? $updated++ : $created++;
            $clientId = $existing?->client_id ?? $this->clientForDomain($row['domain'] ?? null);
            if (! $clientId) {
                $unmatched++;
                if (count($samples) < 8) $samples[] = $row['account_email'] ?? $row['domain'] ?? $row['source_external_id'];
            }
        }

        if (in_array($source, ['register', 'cookiescript'], true)) {
            $presentIds = array_column(array_filter($rows, fn ($row) => ! ($row['_ignore'] ?? false)), 'source_external_id');
            $deactivated = ServiceRecord::query()
                ->where('source', $source)
                ->where('is_active', true)
                ->whereNotIn('source_external_id', $presentIds)
                ->count();
        }

        return compact('created', 'updated', 'unmatched', 'ignored', 'deactivated', 'samples');
    }

    private function apply(string $source, array $rows, int $runId): array
    {
        $created = $updated = $unmatched = $ignored = $deactivated = 0;
        foreach ($rows as $row) {
            if ($row['_archive'] ?? false) {
                $record = ServiceRecord::where('source', $source)->where('source_external_id', $row['source_external_id'])->first();
                if ($record?->is_active) {
                    $record->update([
                        'import_run_id' => $runId,
                        'is_active' => false,
                        'needs_review' => false,
                        'source_status' => $row['source_status'],
                        'last_seen_at' => now(),
                        'source_data' => $row['source_data'] ?? null,
                    ]);
                    $deactivated++;
                } else {
                    $ignored++;
                }
                continue;
            }
            if ($row['_ignore'] ?? false) { $ignored++; continue; }
            if ($source === 'clients') {
                $client = $this->findClient($row);
                if ($client) {
                    $client->update(array_filter($row, fn ($value) => $value !== null && $value !== ''));
                    $updated++;
                } else { Client::create($row); $created++; }
                continue;
            }

            $record = ServiceRecord::where('source', $source)->where('source_external_id', $row['source_external_id'])->first();
            $clientId = $record?->client_id ?? $this->clientForDomain($row['domain'] ?? null);
            $catalogId = $record?->service_catalog_id;
            if (! $catalogId && ! empty($row['source_description'])) {
                $catalogId = ServiceCatalog::whereRaw('LOWER(name) = ?', [mb_strtolower($row['source_description'])])->value('id');
            }
            $fields = [
                'client_id' => $clientId, 'import_run_id' => $runId, 'product_code' => $row['product_code'] ?? null,
                'service_catalog_id' => $catalogId, 'source_description' => $row['source_description'] ?? null,
                'provider' => $row['provider'] ?? null, 'domain' => $row['domain'] ?? null,
                'account_email' => $row['account_email'] ?? null, 'source_status' => $row['source_status'] ?? null,
                'renewal_mode' => $row['renewal_mode'] ?? null, 'expires_at' => $row['expires_at'] ?? null,
                'is_active' => true, 'needs_review' => ! $clientId,
                'last_seen_at' => now(), 'source_data' => $row['source_data'] ?? null,
            ];
            if ($record) { $record->update($fields); $updated++; }
            else { ServiceRecord::create(['source' => $source, 'source_external_id' => $row['source_external_id'], ...$fields]); $created++; }
            if (! $clientId) $unmatched++;
        }

        if (in_array($source, ['register', 'cookiescript'], true)) {
            $deactivated = ServiceRecord::query()
                ->where('source', $source)
                ->where('is_active', true)
                ->where(function ($query) use ($runId) {
                    $query->whereNull('import_run_id')->orWhere('import_run_id', '<>', $runId);
                })
                ->update([
                    'is_active' => false,
                    'needs_review' => false,
                    'source_status' => 'Non presente nell’ultimo export',
                ]);
        }

        return compact('created', 'updated', 'unmatched', 'ignored', 'deactivated');
    }

    private function clientRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['Denominazione'] ?? ''));
            if ($name === '') continue;
            $code = trim((string) ($row['Cod.'] ?? '')) ?: null;
            $vat = trim((string) ($row['Partita Iva'] ?? '')) ?: null;
            $normalizedName = mb_strtolower(preg_replace('/\s+/', ' ', $name));
            $stable = $code ? 'cod:'.$code : 'anon:'.hash('sha256', ($vat ?? '').'|'.$normalizedName);
            $out[] = ['accounting_code' => $code, 'source_key' => $stable, 'name' => $name, 'vat_number' => $vat];
        }
        if (! $out) throw new RuntimeException('Non trovo righe cliente con colonne Cod., Denominazione e Partita Iva.');
        return $out;
    }

    private function registerRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $id = trim((string) ($row['ID'] ?? ''));
            if (! str_starts_with($id, '#')) continue;
            $domain = $this->domain((string) ($row['Dominio'] ?? ''));
            if (! $domain) continue;
            $out[] = ['source_external_id' => $id, 'product_code' => null, 'source_description' => trim((string) ($row['Descrizione'] ?? '')) ?: 'Servizio Register', 'provider' => 'Register', 'domain' => $domain, 'source_status' => 'Presente nell’ultimo export', 'expires_at' => $this->date($row['Data di Scadenza'] ?? null), 'source_data' => $row];
        }
        if (! $out) throw new RuntimeException('Nessuna riga Register valida. Verifica che il CSV abbia la colonna ID e gli identificativi con #.');
        return $out;
    }

    private function cookieRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $id = trim((string) ($row['Script id'] ?? '')) ?: trim((string) ($row['Id'] ?? ''));
            $url = trim((string) ($row['Your website URL'] ?? ''));
            $domain = $this->domain($url);
            if (! $id || ! $domain) continue;
            $out[] = ['source_external_id' => $id, 'product_code' => null, 'source_description' => 'CookieScript', 'provider' => 'CookieScript', 'domain' => $domain, 'source_status' => trim((string) ($row['Is published'] ?? '')) ?: null, 'source_data' => array_intersect_key($row, array_flip(['Title', 'Id', 'Script id', 'Your website URL', 'Is published']))];
        }
        if (! $out) throw new RuntimeException('Nessuna riga CookieScript valida.');
        return $out;
    }

    private function arubaRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $status = mb_strtoupper(trim((string) ($row['Stato'] ?? '')));
            $id = trim((string) ($row['Id Email'] ?? ''));
            $email = mb_strtolower(trim((string) ($row['Indirizzo'] ?? '')));
            if ($status === 'DISDETTO' && $id !== '') {
                $out[] = ['_archive' => true, 'source_external_id' => $id, 'source_status' => $status, 'source_data' => $row];
                continue;
            }
            if ($status !== 'CERTIFICATO' || ! $id || ! filter_var($email, FILTER_VALIDATE_EMAIL)) { $out[] = ['_ignore' => true]; continue; }
            $domain = $this->arubaCustomerDomain($email);
            $out[] = ['source_external_id' => $id, 'product_code' => null, 'source_description' => 'PEC Aruba', 'provider' => 'Aruba PEC', 'domain' => $domain, 'account_email' => $email, 'source_status' => $status, 'renewal_mode' => trim((string) ($row['Tipo Rinnovo'] ?? '')) ?: null, 'expires_at' => $this->date($row['Fine competenze'] ?? null), 'source_data' => $row];
        }
        if (! $out) throw new RuntimeException('Il foglio non contiene caselle PEC Aruba certificate.');
        return $out;
    }

    private function csv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (! $handle) throw new RuntimeException('Impossibile leggere il CSV.');
        $first = fgets($handle);
        if ($first === false) { fclose($handle); throw new RuntimeException('Il CSV è vuoto.'); }
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);
        $headers = fgetcsv($handle, 0, $delimiter, '"', '\\');
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($headers[0] ?? ''));
        $out = [];
        while (($values = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            if (count($values) < count($headers)) continue;
            $out[] = array_combine($headers, array_slice($values, 0, count($headers)));
        }
        fclose($handle);
        return $out;
    }

    private function xlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('Il file Excel non è valido o non è leggibile.');
        try {
            $shared = [];
            if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
                $strings = simplexml_load_string($xml, options: LIBXML_NONET);
                $strings->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($strings->xpath('//x:si') as $item) {
                    $item->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                    $text = ''; foreach ($item->xpath('.//x:t') as $part) $text .= (string) $part;
                    $shared[] = $text;
                }
            }
            $sheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'), options: LIBXML_NONET);
            if (! $sheet) throw new RuntimeException('Il file Excel non contiene un primo foglio leggibile.');
            $sheet->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $matrix = [];
            foreach ($sheet->xpath('//x:sheetData/x:row') as $row) {
                $row->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $values = [];
                foreach ($row->xpath('x:c') as $cell) {
                    $cell->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                    preg_match('/^[A-Z]+/', (string) $cell['r'], $match);
                    $column = 0; foreach (str_split($match[0] ?? 'A') as $letter) $column = $column * 26 + ord($letter) - 64;
                    $value = (string) ($cell->xpath('x:v')[0] ?? '');
                    if ((string) $cell['t'] === 's') $value = $shared[(int) $value] ?? '';
                    if ((string) $cell['t'] === 'inlineStr') $value = implode('', array_map('strval', $cell->xpath('.//x:is/x:t')));
                    $values[$column - 1] = $value;
                }
                if ($values) {
                    ksort($values);
                    $values = array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values);
                    $matrix[] = array_values($values);
                }
            }
            if (! $matrix) throw new RuntimeException('Il foglio Excel è vuoto.');
            $headers = array_map(fn ($value) => trim((string) $value), array_shift($matrix));
            return array_values(array_filter(array_map(function ($row) use ($headers) {
                return array_combine($headers, array_pad(array_slice($row, 0, count($headers)), count($headers), ''));
            }, $matrix), fn ($row) => count(array_filter($row, fn ($value) => trim((string) $value) !== '')) > 0));
        } finally { $zip->close(); }
    }

    private function date(mixed $value): ?string
    {
        $value = trim((string) $value);
        if (! $value) return null;
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && $date->format($format) === $value) return $date->format('Y-m-d');
        }
        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) return (new \DateTimeImmutable('1899-12-30'))->modify('+'.(int) $value.' days')->format('Y-m-d');
        return null;
    }

    private function domain(?string $value): ?string
    {
        $value = trim((string) $value);
        if (! $value) return null;
        $host = parse_url(str_contains($value, '://') ? $value : 'https://'.$value, PHP_URL_HOST) ?: $value;
        return mb_strtolower(rtrim(trim($host), '.')) ?: null;
    }

    private function arubaCustomerDomain(string $email): ?string
    {
        $host = mb_strtolower(substr(strrchr($email, '@') ?: '', 1));
        if (in_array($host, ['pec.it', 'pec.aruba.it'], true)) return null;
        if (str_starts_with($host, 'pec.')) return substr($host, 4) ?: null;

        return $this->domain($host);
    }

    private function clientForDomain(?string $domain): ?int
    {
        if (! $domain) return null;
        $domain = str_starts_with($domain, 'pec.') ? substr($domain, 4) : $domain;
        $clientIds = ServiceRecord::whereNotNull('client_id')->where('domain', $domain)->distinct()->pluck('client_id')->all();
        return count($clientIds) === 1 ? (int) $clientIds[0] : null;
    }

    private function findClient(array $row): ?Client
    {
        $bySourceKey = Client::where('source_key', $row['source_key'])->first();
        if ($bySourceKey) return $bySourceKey;

        $accountingCode = trim((string) ($row['accounting_code'] ?? ''));
        if ($accountingCode !== '') {
            // A known accounting code is authoritative; shared VAT numbers must not merge clients.
            return Client::where('accounting_code', $accountingCode)->first();
        }

        $name = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) ($row['name'] ?? ''))));
        $candidates = Client::query()
            ->whereNull('accounting_code')
            ->when(! empty($row['vat_number']), fn ($query) => $query->where('vat_number', $row['vat_number']))
            ->when(empty($row['vat_number']), fn ($query) => $query->whereNull('vat_number'))
            ->get();
        $matches = $candidates->filter(fn (Client $client) =>
            mb_strtolower(preg_replace('/\s+/', ' ', trim($client->name))) === $name
        );

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function deduplicate(array $rows): array
    {
        $seen = [];
        $out = [];
        foreach ($rows as $row) {
            if ($row['_ignore'] ?? false) { $out[] = $row; continue; }
            $id = (string) $row['source_external_id'];
            if (! array_key_exists($id, $seen)) { $seen[$id] = $row; $out[] = $row; continue; }
            if (json_encode($seen[$id], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !== json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) {
                throw new RuntimeException("Il file contiene l’identificativo ripetuto {$id} con dati diversi: importazione fermata per evitare sovrascritture ambigue.");
            }
        }
        return $out;
    }
}
