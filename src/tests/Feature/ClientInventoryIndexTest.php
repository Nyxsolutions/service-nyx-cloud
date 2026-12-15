<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\HostingAccount;
use App\Models\ServiceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientInventoryIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_includes_hosting_only_and_manual_service_clients(): void
    {
        $hostingClient = Client::create(['name' => 'Solo hosting']);
        $manualClient = Client::create(['name' => 'Solo manuale']);
        $inactiveClient = Client::create(['name' => 'Solo archivio']);

        HostingAccount::create(['client_id' => $hostingClient->id, 'domain' => 'hosting.example', 'status' => 'active']);
        ServiceRecord::create([
            'client_id' => $manualClient->id, 'source' => 'manual', 'service_name' => 'Servizio custom',
            'source_external_id' => 'manual-test', 'is_active' => true,
        ]);
        HostingAccount::create(['client_id' => $inactiveClient->id, 'domain' => 'old.example', 'status' => 'missing']);

        $this->get(route('clients.index'))
            ->assertOk()->assertSee('Solo Hosting')->assertSee('Solo Manuale')->assertDontSee('Solo Archivio');
    }
}
