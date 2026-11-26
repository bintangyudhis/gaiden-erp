<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadStage;
use App\Models\LostReason;
use App\Models\User;
use App\Services\LeadService;
use Illuminate\Database\Seeder;

class CrmSeeder extends Seeder
{
    public function run(): void
    {
        foreach (LeadStage::defaultStages() as $stage) {
            LeadStage::firstOrCreate(['name' => $stage['name']], $stage);
        }

        foreach (LostReason::defaultReasons() as $reason) {
            LostReason::firstOrCreate(['name' => $reason['name']], $reason);
        }

        $stages = LeadStage::orderBy('sort_order')->get()->keyBy('name');
        $admin = User::where('email', 'admin@gaiden.local')->first();

        $leads = [
            [
                'name' => 'Budi Santoso',
                'company' => 'CV Maju Bersama',
                'email' => 'budi@majubersama.example.com',
                'phone' => '0813-1111-2222',
                'source' => Lead::SOURCE_WEBSITE,
                'estimated_value' => 15000000,
                'probability' => 20,
                'expected_close_date' => today()->addDays(30),
                'stage' => 'Baru',
                'notes' => 'Bertanya harga grosir kabel lewat formulir website.',
            ],
            [
                'name' => 'Siti Rahma',
                'company' => 'Toko Berkah Jaya',
                'email' => 'siti@berkahjaya.example.com',
                'phone' => '0813-3333-4444',
                'source' => Lead::SOURCE_REFERRAL,
                'estimated_value' => 25000000,
                'probability' => 50,
                'expected_close_date' => today()->addDays(21),
                'stage' => 'Kualifikasi',
                'notes' => 'Direferensikan Toko Sinar Jaya, butuh pasokan bulanan.',
            ],
            [
                'name' => 'Agus Wijaya',
                'company' => 'PT Cahaya Timur',
                'email' => 'agus@cahayatimur.example.com',
                'phone' => '0813-5555-6666',
                'source' => Lead::SOURCE_EXHIBITION,
                'estimated_value' => 75000000,
                'probability' => 70,
                'expected_close_date' => today()->addDays(14),
                'stage' => 'Penawaran',
                'notes' => 'Bertemu di pameran, penawaran sudah dikirim dan menunggu keputusan.',
            ],
        ];

        foreach ($leads as $data) {
            $stageName = $data['stage'];
            unset($data['stage']);

            $lead = Lead::firstOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'lead_stage_id' => $stages[$stageName]->id,
                    'assigned_to_id' => $admin?->id,
                ])
            );

            LeadActivity::firstOrCreate(
                ['lead_id' => $lead->id, 'subject' => 'Telepon perkenalan'],
                [
                    'type' => LeadActivity::TYPE_CALL,
                    'description' => 'Perkenalan awal dan tanya kebutuhan pelanggan.',
                    'due_date' => today()->subDay(),
                    'completed_at' => now()->subDay(),
                    'created_by_id' => $admin?->id,
                ]
            );

            LeadActivity::firstOrCreate(
                ['lead_id' => $lead->id, 'subject' => 'Kirim katalog produk'],
                [
                    'type' => LeadActivity::TYPE_EMAIL,
                    'description' => 'Kirim katalog dan daftar harga terbaru.',
                    'due_date' => today()->addDays(2),
                    'created_by_id' => $admin?->id,
                ]
            );
        }

        // Lead yang kalah karena harga, lengkap dengan alasannya.
        $kalah = Lead::firstOrCreate(
            ['email' => 'rudi@murahmeriah.example.com'],
            [
                'name' => 'Rudi Hartono',
                'company' => 'Toko Murah Meriah',
                'phone' => '0813-7777-8888',
                'source' => Lead::SOURCE_PHONE,
                'estimated_value' => 5000000,
                'probability' => 0,
                'expected_close_date' => today()->subDays(5),
                'lead_stage_id' => $stages['Kalah']->id,
                'lost_reason_id' => LostReason::where('name', 'Harga terlalu tinggi')->first()?->id,
                'assigned_to_id' => $admin?->id,
                'notes' => 'Memilih pemasok lain yang lebih murah.',
            ]
        );

        LeadActivity::firstOrCreate(
            ['lead_id' => $kalah->id, 'subject' => 'Telepon penawaran akhir'],
            [
                'type' => LeadActivity::TYPE_CALL,
                'description' => 'Penawaran akhir ditolak karena harga.',
                'due_date' => today()->subDays(5),
                'completed_at' => now()->subDays(5),
                'created_by_id' => $admin?->id,
            ]
        );

        // Lead yang sudah dikonversi menjadi pelanggan lewat service.
        $menang = Lead::firstOrCreate(
            ['email' => 'dewi@segarjayamart.example.com'],
            [
                'name' => 'Dewi Lestari',
                'company' => 'Segar Jaya Mart',
                'phone' => '0813-9999-0000',
                'source' => Lead::SOURCE_SOCIAL_MEDIA,
                'estimated_value' => 40000000,
                'probability' => 100,
                'expected_close_date' => today(),
                'lead_stage_id' => $stages['Penawaran']->id,
                'assigned_to_id' => $admin?->id,
                'notes' => 'Setuju dengan penawaran, siap jadi pelanggan tetap.',
            ]
        );

        if (! $menang->isConverted()) {
            app(LeadService::class)->convert($menang, $admin?->id);
        }
    }
}
