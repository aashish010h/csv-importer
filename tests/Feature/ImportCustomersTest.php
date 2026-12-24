<?php

namespace Tests\Feature;

use App\Jobs\ImportCustomers;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportCustomersTest extends TestCase
{
    use RefreshDatabase;

    private function runImport(string $csv): Import
    {
        Storage::fake('local');
        Storage::put('imports/test.csv', $csv);

        $import = Import::create([
            'user_id' => User::factory()->create()->id,
            'original_name' => 'test.csv',
            'path' => 'imports/test.csv',
            'status' => 'pending',
        ]);

        (new ImportCustomers($import))->handle();

        return $import->refresh();
    }

    public function test_it_imports_good_rows_and_counts_bad_ones(): void
    {
        $import = $this->runImport(
            "name,email,city\nAda,ada@example.com,London\nBad,nope,Leeds\nAda L,ADA@example.com,\n",
        );

        $this->assertSame('completed', $import->status);
        $this->assertEquals(3, $import->processed_rows);
        $this->assertEquals(1, $import->failed_rows);
        $this->assertDatabaseCount('customers', 1);
        $this->assertSame(
            [['row' => 3, 'message' => 'Email address is not valid.']],
            $import->row_errors,
        );
    }

    public function test_it_fails_when_a_required_column_is_missing(): void
    {
        $import = $this->runImport("name,city\nAda,London\n");

        $this->assertSame('failed', $import->status);
        $this->assertDatabaseCount('customers', 0);
    }
}
