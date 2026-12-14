<?php

namespace App\Services;

use App\Models\Client;
use App\Models\HostingAccount;
use App\Models\Server;
use App\Models\ServiceRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PleskInventorySync
{
    public function syncAll(): array
    {
        $servers = Server::query()->orderBy('id')->get();
        if ($servers->isEmpty()) {
            throw new RuntimeException('Aggiungi prima almeno un server Plesk.');
        }

        // Fetch every server before writing: a temporary outage must not mark domains missing.
        $snapshots = [];
        foreach ($servers as $server) {
            $snapshots[$server->id] = $this->fetchDomains($server);
        }

        $occurrences = collect($snapshots)->flatMap(function (array $domains, int|string $serverId) {
            return collect($domains)->map(fn (array $domain) => $domain + ['server_id' => (int) $serverId]);
        })->groupBy('domain');

        $created = 0;
        $updated = 0;
        $conflicts = 0;
        DB::transaction(function () use ($occurrences, $servers, &$created, &$updated, &$conflicts) {
            $seen = [];
            foreach ($occurrences as $domainName => $matches) {
                $seen[] = $domainName;
                $account = HostingAccount::firstOrNew(['domain' => $domainName]);
                $wasNew = ! $account->exists;

                if ($matches->count() > 1) {
                    $account->fill([
                        'server_id' => null,
                        'plesk_server_ids' => $matches->pluck('server_id')->map(fn ($id) => (int) $id)->all(),
                        'status' => 'conflict',
                        'needs_review' => true,
                        'last_seen_at' => now(),
                        'missing_since' => null,
                    ]);
                    $conflicts++;
                } else {
                    $source = $matches->first();
                    $account->fill([
                        'server_id' => $source['server_id'],
                        'plesk_server_ids' => [(int) $source['server_id']],
                        'plesk_subscription_id' => $source['id'],
                        'hosting_type' => $source['hosting_type'],
                        'status' => 'active',
                        'needs_review' => false,
                        'last_seen_at' => now(),
                        'missing_since' => null,
                    ]);

                    if (! $account->client_id) {
                        $matchingClientIds = ServiceRecord::query()
                            ->whereNotNull('client_id')
                            ->whereRaw('LOWER(domain) = ?', [$domainName])
                            ->distinct()->pluck('client_id');
                        if ($matchingClientIds->count() === 1) {
                            $account->client_id = $matchingClientIds->first();
                        } elseif ($matchingClientIds->count() > 1) {
                            $account->needs_review = true;
                        }
                    }
                }

                $account->save();
                $wasNew ? $created++ : $updated++;
            }

            HostingAccount::query()->whereNotIn('domain', $seen)->update([
                'status' => 'missing',
                'missing_since' => DB::raw('COALESCE(missing_since, CURRENT_TIMESTAMP)'),
                'updated_at' => now(),
            ]);

            foreach ($servers as $server) {
                $server->update(['last_synced_at' => now(), 'last_sync_error' => null]);
            }
        });

        return ['domains' => count($occurrences), 'created' => $created, 'updated' => $updated, 'conflicts' => $conflicts];
    }

    private function fetchDomains(Server $server): array
    {
        if (! $server->plesk_url || ! $server->plesk_username || ! $server->plesk_password) {
            throw new RuntimeException("Configura l'accesso Plesk del server {$server->name}.");
        }

        $request = Http::acceptJson()
            ->withBasicAuth($server->plesk_username, $server->plesk_password)
            ->timeout(25);
        if (! $server->verify_ssl) {
            $request = $request->withoutVerifying();
        }

        $response = $request->get(rtrim($server->plesk_url, '/').'/api/v2/domains');
        if ($response->failed()) {
            throw new RuntimeException("Il server {$server->name} ha risposto con HTTP {$response->status()}; nessun dato è stato aggiornato.");
        }

        $payload = $response->json();
        if (! is_array($payload) || ! array_is_list($payload)) {
            throw new RuntimeException("Risposta Plesk non valida dal server {$server->name}; nessun dato è stato aggiornato.");
        }

        return collect($payload)->map(function ($item) {
            if (! is_array($item) || ! filled($item['name'] ?? null)) {
                return null;
            }

            $domain = mb_strtolower(trim((string) $item['name']));
            $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;
            $domain = preg_replace('#/.*$#', '', $domain) ?? $domain;
            $domain = rtrim($domain, '.');

            return [
                'domain' => $domain,
                'id' => isset($item['id']) ? (string) $item['id'] : null,
                'hosting_type' => isset($item['hosting_type']) ? (string) $item['hosting_type'] : null,
            ];
        })->filter()->unique('domain')->values()->all();
    }
}
