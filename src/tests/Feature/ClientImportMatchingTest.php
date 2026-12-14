<?php

namespace Tests\Feature;

use App\Http\Controllers\ImportController;
use App\Models\Client;
use App\Models\ImportRun;
use App\Models\ServiceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class ClientImportMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_clients_with_distinct_accounting_codes_are_not_merged_by_shared_vat(): void
    {
        Client::create([
            'accounting_code' => '0194',
            'source_key' => 'cod:0194',
            'name' => 'Studio Dentistico Minetti',
            'vat_number' => '11298320158',
        ]);

        $apply = new ReflectionMethod(ImportController::class, 'apply');
        $counts = $apply->invoke(app(ImportController::class), 'clients', [[
            'accounting_code' => '0552',
            'source_key' => 'cod:0552',
            'name' => 'Centro Medico Minetti Srl',
            'vat_number' => '11298320158',
        ]], 1);

        $this->assertSame(1, $counts['created']);
        $this->assertDatabaseCount('clients', 2);
        $this->assertDatabaseHas('clients', [
            'accounting_code' => '0194',
            'name' => 'Studio Dentistico Minetti',
        ]);
        $this->assertDatabaseHas('clients', [
            'accounting_code' => '0552',
            'name' => 'Centro Medico Minetti Srl',
            'vat_number' => '11298320158',
        ]);
    }

    public function test_imported_service_with_a_client_does_not_need_a_catalog_entry(): void
    {
        $client = Client::create([
            'accounting_code' => '0363',
            'source_key' => 'cod:0363',
            'name' => 'Cliente di prova',
        ]);
        $run = ImportRun::create([
            'source' => 'cookiescript',
            'filename' => 'CookieScript.csv',
            'file_hash' => str_repeat('a', 64),
            'status' => 'completed',
        ]);
        ServiceRecord::create([
            'source' => 'register',
            'source_external_id' => '#domain-test',
            'client_id' => $client->id,
            'domain' => 'cliente-test.it',
            'source_description' => 'Dominio',
            'provider' => 'Register',
            'is_active' => true,
            'needs_review' => false,
        ]);

        $apply = new ReflectionMethod(ImportController::class, 'apply');
        $apply->invoke(app(ImportController::class), 'cookiescript', [[
            'source_external_id' => 'cookie-test',
            'source_description' => 'CookieScript',
            'provider' => 'CookieScript',
            'domain' => 'cliente-test.it',
            'source_status' => 'Yes',
            'source_data' => [],
        ]], $run->id);

        $this->assertDatabaseHas('service_records', [
            'source' => 'cookiescript',
            'source_external_id' => 'cookie-test',
            'client_id' => $client->id,
            'service_catalog_id' => null,
            'needs_review' => false,
        ]);
    }

    public function test_aruba_generic_mailbox_hosts_are_not_saved_as_customer_domains(): void
    {
        $domain = new ReflectionMethod(ImportController::class, 'arubaCustomerDomain');
        $controller = app(ImportController::class);

        $this->assertNull($domain->invoke($controller, 'utente@pec.it'));
        $this->assertNull($domain->invoke($controller, 'utente@pec.aruba.it'));
        $this->assertSame('azienda.it', $domain->invoke($controller, 'utente@pec.azienda.it'));
    }

    public function test_cookie_script_records_missing_from_latest_export_are_archived_not_deleted(): void
    {
        $previousRun = ImportRun::create([
            'source' => 'cookiescript',
            'filename' => 'CookieScript-old.csv',
            'file_hash' => str_repeat('b', 64),
            'status' => 'completed',
        ]);
        $currentRun = ImportRun::create([
            'source' => 'cookiescript',
            'filename' => 'CookieScript-new.csv',
            'file_hash' => str_repeat('c', 64),
            'status' => 'completed',
        ]);

        ServiceRecord::create([
            'source' => 'cookiescript',
            'source_external_id' => 'removed-cookie',
            'import_run_id' => $previousRun->id,
            'domain' => 'removed.example',
            'is_active' => true,
            'needs_review' => true,
        ]);
        ServiceRecord::create([
            'source' => 'cookiescript',
            'source_external_id' => 'present-cookie',
            'import_run_id' => $previousRun->id,
            'domain' => 'present.example',
            'is_active' => true,
            'needs_review' => true,
        ]);

        $apply = new ReflectionMethod(ImportController::class, 'apply');
        $counts = $apply->invoke(app(ImportController::class), 'cookiescript', [[
            'source_external_id' => 'present-cookie',
            'source_description' => 'CookieScript',
            'provider' => 'CookieScript',
            'domain' => 'present.example',
            'source_status' => 'Yes',
            'source_data' => [],
        ]], $currentRun->id);

        $this->assertSame(1, $counts['deactivated']);
        $this->assertDatabaseHas('service_records', [
            'source_external_id' => 'removed-cookie',
            'is_active' => false,
            'source_status' => 'Non presente nell’ultimo export',
        ]);
        $this->assertDatabaseHas('service_records', [
            'source_external_id' => 'present-cookie',
            'is_active' => true,
            'import_run_id' => $currentRun->id,
        ]);
    }

    public function test_register_records_missing_from_full_export_are_archived(): void
    {
        $previousRun = ImportRun::create([
            'source' => 'register',
            'filename' => 'Register-old.csv',
            'file_hash' => str_repeat('d', 64),
            'status' => 'completed',
        ]);
        $currentRun = ImportRun::create([
            'source' => 'register',
            'filename' => 'Register-new.csv',
            'file_hash' => str_repeat('e', 64),
            'status' => 'completed',
        ]);
        ServiceRecord::create([
            'source' => 'register',
            'source_external_id' => '#cancelled-domain',
            'import_run_id' => $previousRun->id,
            'domain' => 'cancelled.example',
            'is_active' => true,
        ]);

        $apply = new ReflectionMethod(ImportController::class, 'apply');
        $counts = $apply->invoke(app(ImportController::class), 'register', [[
            'source_external_id' => '#current-domain',
            'source_description' => 'Dominio',
            'provider' => 'Register',
            'domain' => 'current.example',
            'source_status' => 'Presente nell’ultimo export',
            'source_data' => [],
        ]], $currentRun->id);

        $this->assertSame(1, $counts['deactivated']);
        $this->assertDatabaseHas('service_records', [
            'source_external_id' => '#cancelled-domain',
            'is_active' => false,
            'source_status' => 'Non presente nell’ultimo export',
        ]);
        $this->assertDatabaseHas('service_records', [
            'source_external_id' => '#current-domain',
            'is_active' => true,
            'import_run_id' => $currentRun->id,
        ]);
    }

    public function test_aruba_disdetto_archives_only_the_known_mailbox(): void
    {
        $previousRun = ImportRun::create([
            'source' => 'aruba',
            'filename' => 'Aruba-old.xlsx',
            'file_hash' => str_repeat('f', 64),
            'status' => 'completed',
        ]);
        $currentRun = ImportRun::create([
            'source' => 'aruba',
            'filename' => 'Aruba-new.xlsx',
            'file_hash' => str_repeat('1', 64),
            'status' => 'completed',
        ]);
        ServiceRecord::create([
            'source' => 'aruba',
            'source_external_id' => 'pec-mailbox-1',
            'import_run_id' => $previousRun->id,
            'domain' => 'azienda.it',
            'account_email' => 'utente@pec.azienda.it',
            'is_active' => true,
        ]);
        ServiceRecord::create([
            'source' => 'manual',
            'source_external_id' => 'manual-domain-cert',
            'domain' => 'azienda.it',
            'provider' => 'Aruba PEC',
            'is_active' => true,
        ]);

        $apply = new ReflectionMethod(ImportController::class, 'apply');
        $counts = $apply->invoke(app(ImportController::class), 'aruba', [[
            '_archive' => true,
            'source_external_id' => 'pec-mailbox-1',
            'source_status' => 'DISDETTO',
            'source_data' => ['Stato' => 'DISDETTO'],
        ]], $currentRun->id);

        $this->assertSame(1, $counts['deactivated']);
        $this->assertDatabaseHas('service_records', [
            'source_external_id' => 'pec-mailbox-1',
            'is_active' => false,
            'source_status' => 'DISDETTO',
        ]);
        $this->assertDatabaseHas('service_records', [
            'source_external_id' => 'manual-domain-cert',
            'is_active' => true,
        ]);
    }
}
