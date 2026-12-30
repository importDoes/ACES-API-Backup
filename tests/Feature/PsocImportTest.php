<?php

namespace Tests\Feature;

use App\Models\PsocOccupation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PsocImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_466_psoc_2022_records_idempotently_with_trimmed_whitespace(): void
    {
        $this->artisan('psoc:import')
            ->assertExitCode(0);

        $this->assertEquals(466, PsocOccupation::count());
        $this->assertEquals(466, PsocOccupation::distinct('unit_code')->count('unit_code'));

        $first = PsocOccupation::where('unit_code', '1111')->first();
        $this->assertNotNull($first);
        $this->assertEquals('LEGISLATORS', $first->unit_title);
        $this->assertEquals('MANAGERS', $first->major_title);
        $this->assertEquals('1', $first->major_code);
        $this->assertEquals('11', $first->submajor_code);
        $this->assertEquals('111', $first->minor_code);
        $this->assertEquals('2022', $first->version);

        // Idempotent re-import
        $this->artisan('psoc:import')
            ->assertExitCode(0);

        $this->assertEquals(466, PsocOccupation::count());
        $this->assertEquals(466, PsocOccupation::distinct('unit_code')->count('unit_code'));
    }

    public function test_malformed_json_fails_safely_without_partial_imports(): void
    {
        $badPath = storage_path('app/psoc/test_bad_psoc.json');
        file_put_contents($badPath, '{invalid json');

        try {
            $this->artisan('psoc:import', ['--path' => $badPath])
                ->assertExitCode(1);

            $this->assertEquals(0, PsocOccupation::count());
        } finally {
            @unlink($badPath);
        }
    }
}
