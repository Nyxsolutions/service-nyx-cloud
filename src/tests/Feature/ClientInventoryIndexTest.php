<?php

namespace Tests\Feature;

use App\Models\BillingCycle;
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

    public function test_clients_can_be_searched_by_active_hosting_domain_or_service_email(): void
    {
        $hostingClient = Client::create(['name' => 'Cliente Hosting']);
        $mailClient = Client::create(['name' => 'Cliente Mail']);
        HostingAccount::create(['client_id' => $hostingClient->id, 'domain' => 'example.test', 'status' => 'active']);
        ServiceRecord::create([
            'client_id' => $mailClient->id, 'source' => 'manual', 'service_name' => 'PEC',
            'account_email' => 'info@another.test', 'is_active' => true,
        ]);

        $this->get(route('clients.index', ['q' => 'example.test']))
            ->assertOk()->assertSee('Cliente Hosting')->assertDontSee('Cliente Mail');
        $this->get(route('clients.index', ['q' => 'another.test']))
            ->assertOk()->assertSee('Cliente Mail')->assertDontSee('Cliente Hosting');
    }

    public function test_note_icon_is_shown_only_for_clients_with_internal_notes(): void
    {
        $clientWithNote = Client::create(['name' => 'Cliente con nota', 'notes' => 'Promemoria riservato']);
        $clientWithoutNote = Client::create(['name' => 'Cliente senza nota']);
        ServiceRecord::create([
            'client_id' => $clientWithNote->id, 'source' => 'manual', 'service_name' => 'Hosting',
            'source_external_id' => 'manual-note-test', 'is_active' => true,
        ]);
        ServiceRecord::create([
            'client_id' => $clientWithoutNote->id, 'source' => 'manual', 'service_name' => 'Hosting',
            'source_external_id' => 'manual-no-note-test', 'is_active' => true,
        ]);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Apri la scheda di Cliente con nota: presente una nota interna')
            ->assertDontSee('Apri la scheda di Cliente senza nota: presente una nota interna')
            ->assertSee('data-note="Promemoria riservato"', false)
            ->assertDontSee('data-note=""', false)
            ->assertSee('id="client-note-tooltip"', false);
    }

    public function test_invoice_date_does_not_change_the_billing_period_dates(): void
    {
        $client = Client::create(['name' => 'Cliente fatturazione']);

        $this->post(route('clients.billing-cycles.store', $client), [
            'period_starts_at' => '2026-03-31',
            'period_ends_at' => '2027-03-31',
            'invoiced_at' => '2026-08-06',
        ])->assertRedirect();

        $cycle = BillingCycle::query()->where('client_id', $client->id)->firstOrFail();
        $this->assertSame('31/03/2026', $cycle->period_starts_at->format('d/m/Y'));
        $this->assertSame('31/03/2027', $cycle->period_ends_at->format('d/m/Y'));
        $this->assertSame('06/08/2026', $cycle->invoiced_at->format('d/m/Y'));
    }

    public function test_a_billing_cycle_can_be_removed_without_removing_other_cycles(): void
    {
        $client = Client::create(['name' => 'Cliente fatturazione']);
        $wrongCycle = BillingCycle::create([
            'client_id' => $client->id,
            'period_starts_at' => '2026-03-31',
            'period_ends_at' => '2027-03-01',
            'invoiced_at' => '2026-08-06',
        ]);
        $correctCycle = BillingCycle::create([
            'client_id' => $client->id,
            'period_starts_at' => '2026-03-31',
            'period_ends_at' => '2027-03-31',
            'invoiced_at' => '2026-08-06',
        ]);

        $this->from(route('clients.show', $client))
            ->delete(route('clients.billing-cycles.destroy', [$client, $wrongCycle]))
            ->assertRedirect(route('clients.show', $client));

        $this->assertDatabaseMissing('billing_cycles', ['id' => $wrongCycle->id]);
        $this->assertDatabaseHas('billing_cycles', ['id' => $correctCycle->id]);
    }

    public function test_a_client_cannot_remove_another_clients_billing_cycle(): void
    {
        $client = Client::create(['name' => 'Cliente uno']);
        $otherClient = Client::create(['name' => 'Cliente due']);
        $cycle = BillingCycle::create([
            'client_id' => $otherClient->id,
            'period_starts_at' => '2026-03-31',
            'period_ends_at' => '2027-03-31',
            'invoiced_at' => '2026-08-06',
        ]);

        $this->delete(route('clients.billing-cycles.destroy', [$client, $cycle]))
            ->assertNotFound();

        $this->assertDatabaseHas('billing_cycles', ['id' => $cycle->id]);
    }
}
