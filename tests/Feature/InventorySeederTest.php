<?php

namespace Tests\Feature;

use App\Models\StockOpname;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_contoh_opname_draft(): void
    {
        $this->seed(DatabaseSeeder::class);

        $opname = StockOpname::first();

        $this->assertNotNull($opname);
        $this->assertSame(StockOpname::STATUS_DRAFT, $opname->status);
        $this->assertMatchesRegularExpression('/^OPN-\d{6}-0001$/', $opname->number);
        $this->assertCount(1, $opname->items);
        $this->assertSame(-2.0, $opname->items->first()->difference());
        $this->assertSame(
            (float) $opname->items->first()->system_qty - 2,
            (float) $opname->items->first()->counted_qty,
        );
    }
}
