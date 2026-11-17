<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_data_mencatat_log_dibuat(): void
    {
        $branch = Branch::create([
            'code' => 'CBG-001',
            'name' => 'Kantor Pusat',
            'is_active' => true,
        ]);

        $log = ActivityLog::where('subject_type', Branch::class)
            ->where('subject_id', $branch->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame(ActivityLog::ACTION_CREATED, $log->action);
        $this->assertSame('Kantor Pusat', $log->subject_label);
    }

    public function test_mengubah_data_mencatat_perubahan_lama_dan_baru(): void
    {
        $unit = Unit::create([
            'code' => 'PCS',
            'name' => 'Buah',
            'symbol' => 'pcs',
            'is_active' => true,
        ]);

        $unit->update(['name' => 'Pcs']);

        $log = ActivityLog::where('subject_type', Unit::class)
            ->where('action', ActivityLog::ACTION_UPDATED)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('Buah', $log->changes['name']['lama']);
        $this->assertSame('Pcs', $log->changes['name']['baru']);
    }

    public function test_menghapus_data_mencatat_log_dihapus(): void
    {
        $unit = Unit::create([
            'code' => 'KG',
            'name' => 'Kilogram',
            'symbol' => 'kg',
            'is_active' => true,
        ]);

        $unit->delete();

        $this->assertSame(1, ActivityLog::where('subject_type', Unit::class)
            ->where('action', ActivityLog::ACTION_DELETED)
            ->count());
    }
}
