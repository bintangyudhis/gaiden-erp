<?php

namespace Tests\Feature;

use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Models\Account;
use App\Models\FixedAsset;
use App\Models\JournalEntry;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class FixedAssetTest extends TestCase
{
    use RefreshDatabase;

    protected Account $akunAset;

    protected Account $akunAkumulasi;

    protected Account $akunBeban;

    protected function setUp(): void
    {
        parent::setUp();

        $this->akunAset = Account::create(['code' => '1501', 'name' => 'Peralatan Kantor', 'type' => Account::TYPE_ASSET]);
        $this->akunAkumulasi = Account::create(['code' => '1510', 'name' => 'Akumulasi Penyusutan Peralatan', 'type' => Account::TYPE_ASSET]);
        $this->akunBeban = Account::create(['code' => '5700', 'name' => 'Beban Penyusutan', 'type' => Account::TYPE_EXPENSE]);
    }

    protected function buatAset(array $override = []): FixedAsset
    {
        return FixedAsset::create(array_merge([
            'code' => 'AST-0001',
            'name' => 'Laptop Kantor',
            'category' => FixedAsset::CATEGORY_PERALATAN,
            'account_id' => $this->akunAset->id,
            'accumulated_account_id' => $this->akunAkumulasi->id,
            'expense_account_id' => $this->akunBeban->id,
            'acquisition_date' => '2026-01-15',
            'acquisition_cost' => 12000000,
            'salvage_value' => 0,
            'useful_life_months' => 48,
            'status' => FixedAsset::STATUS_ACTIVE,
        ], $override));
    }

    public function test_penyusutan_bulanan_garis_lurus(): void
    {
        $aset = $this->buatAset();

        $this->assertSame(12000000.0, $aset->depreciableAmount());
        $this->assertSame(250000.0, $aset->monthlyDepreciation());
        $this->assertSame(12000000.0, $aset->bookValue());
    }

    public function test_nilai_sisa_mengurangi_yang_disusutkan(): void
    {
        $aset = $this->buatAset(['salvage_value' => 2000000]);

        $this->assertSame(10000000.0, $aset->depreciableAmount());
    }

    public function test_bulan_tertunda_dihitung_dari_bulan_perolehan(): void
    {
        $aset = $this->buatAset();

        // Perolehan Januari 2026, sampai akhir Maret 2026 ada 2 bulan penuh.
        $this->assertSame(2, $aset->pendingDepreciationMonths(Carbon::parse('2026-03-20')));
        // Sampai akhir Januari 2026 belum ada bulan penuh.
        $this->assertSame(0, $aset->pendingDepreciationMonths(Carbon::parse('2026-01-31')));
    }

    public function test_bukukan_penyusutan_membuat_jurnal_terposting_dan_menurunkan_nilai_buku(): void
    {
        $aset = $this->buatAset();

        $catatan = $aset->depreciate(null, Carbon::parse('2026-03-20'));

        $this->assertNotNull($catatan);
        $this->assertSame(2, $catatan->months);
        $this->assertSame(500000.0, (float) $catatan->amount);
        $this->assertSame('2026-03-31', $catatan->period_date->toDateString());

        $jurnal = $catatan->journalEntry;
        $this->assertSame(JournalEntry::STATUS_POSTED, $jurnal->status);
        $this->assertTrue($jurnal->isBalanced());

        $aset->refresh();
        $this->assertSame(500000.0, $aset->accumulatedDepreciation());
        $this->assertSame(11500000.0, $aset->bookValue());
        $this->assertSame(500000.0, $this->akunBeban->balance());
        $this->assertSame(-500000.0, $this->akunAkumulasi->balance());
        $this->assertSame('2026-03-31', $aset->last_depreciation_date->toDateString());
    }

    public function test_penyusutan_kedua_hanya_membukukan_bulan_baru(): void
    {
        $aset = $this->buatAset();

        $aset->depreciate(null, Carbon::parse('2026-03-20'));
        $kedua = $aset->depreciate(null, Carbon::parse('2026-04-10'));

        $this->assertNotNull($kedua);
        $this->assertSame(1, $kedua->months);
        $this->assertSame(250000.0, (float) $kedua->amount);

        // Tidak ada bulan baru, tidak ada pembukuan baru.
        $this->assertNull($aset->depreciate(null, Carbon::parse('2026-04-28')));
    }

    public function test_penyusutan_berhenti_tepat_di_nilai_yang_disusutkan(): void
    {
        // Harga 100, umur 3 bulan: 33.33 + 33.33 + sisa 33.34.
        $aset = $this->buatAset([
            'acquisition_cost' => 100,
            'useful_life_months' => 3,
            'acquisition_date' => '2026-01-10',
        ]);

        $aset->depreciate(null, Carbon::parse('2026-02-15'));
        $aset->depreciate(null, Carbon::parse('2026-03-15'));
        $terakhir = $aset->depreciate(null, Carbon::parse('2026-04-15'));

        $this->assertNotNull($terakhir);
        $aset->refresh();
        $this->assertSame(100.0, $aset->accumulatedDepreciation());
        $this->assertSame(0.0, $aset->bookValue());
        $this->assertTrue($aset->isFullyDepreciated());
        $this->assertSame(0, $aset->pendingDepreciationMonths(Carbon::parse('2026-05-15')));
        $this->assertNull($aset->depreciate(null, Carbon::parse('2026-05-15')));
    }

    public function test_aset_nonaktif_tidak_disusutkan(): void
    {
        $aset = $this->buatAset(['status' => FixedAsset::STATUS_INACTIVE]);

        $this->assertSame(0, $aset->pendingDepreciationMonths(Carbon::parse('2026-03-20')));
        $this->assertNull($aset->depreciate(null, Carbon::parse('2026-03-20')));
    }

    public function test_penyusutan_tanpa_akun_lengkap_ditolak(): void
    {
        $aset = $this->buatAset(['accumulated_account_id' => null]);

        $this->expectException(LogicException::class);

        $aset->depreciate(null, Carbon::parse('2026-03-20'));
    }

    public function test_izin_aset_tetap_mengikuti_peran(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $manajer = User::factory()->create();
        $manajer->assignRole('Manajer');
        $this->assertTrue($manajer->can('lihat aset tetap'));
        $this->assertTrue($manajer->can('buat aset tetap'));
        $this->assertFalse($manajer->can('hapus aset tetap'));

        $staf = User::factory()->create();
        $staf->assignRole('Staf');
        $this->actingAs($staf);
        $this->assertTrue(FixedAssetResource::canViewAny());
        $this->assertFalse(FixedAssetResource::canCreate());
    }
}
