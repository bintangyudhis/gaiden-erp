<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;

class CompanySettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'nama_perusahaan', 'value' => 'Gaiden', 'group' => 'perusahaan'],
            ['key' => 'alamat', 'value' => '', 'group' => 'perusahaan'],
            ['key' => 'telepon', 'value' => '', 'group' => 'perusahaan'],
            ['key' => 'email', 'value' => '', 'group' => 'perusahaan'],
            ['key' => 'npwp', 'value' => '', 'group' => 'perusahaan'],
            ['key' => 'mata_uang', 'value' => 'IDR', 'group' => 'perusahaan'],
            ['key' => 'tarif_ppn', 'value' => 11, 'group' => 'pajak'],
        ];

        foreach ($defaults as $setting) {
            CompanySetting::set($setting['key'], $setting['value'], $setting['group']);
        }
    }
}
