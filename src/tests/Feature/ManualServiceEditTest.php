<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ServiceCatalog;
use App\Models\ServiceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualServiceEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_service_can_be_corrected_without_changing_client(): void
    {
        $client = Client::create(['name' => 'Cliente']);
        $catalog = ServiceCatalog::create(['name' => 'SMTP', 'is_active' => true]);
        $service = ServiceRecord::create([
            'client_id' => $client->id, 'source' => 'manual', 'service_catalog_id' => $catalog->id,
        ]);

        $this->get(route('services.edit', $service))->assertOk();
        $this->patch(route('services.update', $service), [
            'service_catalog_id' => $catalog->id, 'provider' => 'Fornitore', 'domain' => 'example.test',
        ])->assertRedirect(route('clients.show', $client));
        $this->assertDatabaseHas('service_records', ['id' => $service->id, 'client_id' => $client->id, 'domain' => 'example.test']);
    }

    public function test_imported_service_cannot_be_edited(): void
    {
        $service = ServiceRecord::create(['source' => 'register', 'source_description' => 'Dominio']);
        $this->get(route('services.edit', $service))->assertForbidden();
        $this->patch(route('services.update', $service), [])->assertForbidden();
    }
}
