<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\HostingAccount;
use App\Models\Server;
use App\Services\PleskInventorySync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PleskInventorySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_domains_missing_from_successful_sync_are_archived_even_if_they_were_conflicts(): void
    {
        $client = Client::create([
            'accounting_code' => 'TEST-1',
            'source_key' => 'cod:TEST-1',
            'name' => 'Cliente di prova',
        ]);
        $server = Server::create([
            'name' => 'UX-test',
            'plesk_url' => 'https://plesk.example.test',
            'plesk_username' => 'api-user',
            'plesk_password' => 'api-secret',
            'verify_ssl' => true,
        ]);
        $conflict = HostingAccount::create([
            'domain' => 'removed.example.test',
            'client_id' => $client->id,
            'plesk_server_ids' => [$server->id],
            'status' => 'conflict',
            'needs_review' => true,
        ]);
        HostingAccount::create([
            'domain' => 'active.example.test',
            'server_id' => $server->id,
            'client_id' => $client->id,
            'plesk_server_ids' => [$server->id],
            'status' => 'active',
            'needs_review' => false,
        ]);

        Http::fake([
            'https://plesk.example.test/api/v2/domains' => Http::response([
                ['id' => 42, 'name' => 'active.example.test', 'hosting_type' => 'virtual'],
            ], 200),
        ]);

        app(PleskInventorySync::class)->syncAll();

        $this->assertDatabaseHas('hosting_accounts', [
            'id' => $conflict->id,
            'client_id' => $client->id,
            'status' => 'missing',
        ]);
        $this->assertNotNull($conflict->fresh()->missing_since);
        $this->assertDatabaseHas('hosting_accounts', [
            'domain' => 'active.example.test',
            'status' => 'active',
        ]);
    }
}
