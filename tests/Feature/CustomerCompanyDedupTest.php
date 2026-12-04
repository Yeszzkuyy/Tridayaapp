<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCompanyDedupTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_clears_company_values_that_match_name(): void
    {
        $same = Customer::create(['name' => 'PT Sama', 'company' => 'PT Sama']);
        $differentCase = Customer::create(['name' => 'PT Beda Huruf', 'company' => 'pt beda huruf']);
        $distinct = Customer::create(['name' => 'PT Beda', 'company' => 'PT Grup Beda']);

        $path = collect(glob(database_path('migrations/*_deduplicate_customer_company_values.php')))->last();

        $this->assertNotNull($path, 'Migration deduplicate_customer_company_values tidak ditemukan.');

        (require $path)->up();

        $this->assertNull($same->fresh()->company);
        $this->assertNull($differentCase->fresh()->company);
        $this->assertSame('PT Grup Beda', $distinct->fresh()->company);
    }
}
