<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_mengembalikan_nilai_bawaan_bila_kunci_belum_ada(): void
    {
        $this->assertSame('Gaiden', CompanySetting::get('nama_perusahaan', 'Gaiden'));
        $this->assertNull(CompanySetting::get('kunci_tidak_ada'));
    }

    public function test_set_dan_get_teks(): void
    {
        CompanySetting::set('nama_perusahaan', 'PT Maju Bersama');

        $this->assertSame('PT Maju Bersama', CompanySetting::get('nama_perusahaan'));
    }

    public function test_set_dan_get_angka_dan_boolean(): void
    {
        CompanySetting::set('tarif_ppn', 11, 'pajak');
        CompanySetting::set('mode_gelap', true);

        $this->assertSame(11, CompanySetting::get('tarif_ppn'));
        $this->assertTrue(CompanySetting::get('mode_gelap'));
    }

    public function test_seeder_mengisi_pengaturan_bawaan(): void
    {
        $this->seed();

        $this->assertSame('Gaiden', CompanySetting::get('nama_perusahaan'));
        $this->assertSame('IDR', CompanySetting::get('mata_uang'));
        $this->assertSame(11, CompanySetting::get('tarif_ppn'));
    }
}
