<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadStage;
use Illuminate\Support\Facades\DB;
use LogicException;

class LeadService
{
    /**
     * Konversi lead menjadi pelanggan: buat kontak pelanggan dari data
     * lead, hubungkan lead ke kontak itu, lalu pindahkan lead ke tahap
     * menang. Satu lead hanya bisa dikonversi sekali.
     */
    public function convert(Lead $lead, ?int $userId = null): Contact
    {
        if ($lead->isConverted()) {
            throw new LogicException('Lead ini sudah dikonversi menjadi pelanggan.');
        }

        if ($lead->isLost()) {
            throw new LogicException('Lead yang kalah tidak bisa dikonversi menjadi pelanggan.');
        }

        return DB::transaction(function () use ($lead, $userId): Contact {
            $contact = Contact::create([
                'type' => Contact::TYPE_CUSTOMER,
                'code' => $this->nextCustomerCode(),
                'name' => $lead->name,
                'company' => $lead->company,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'is_active' => true,
            ]);

            $wonStage = LeadStage::where('is_won', true)->orderBy('sort_order')->first();

            $lead->update([
                'contact_id' => $contact->id,
                'lead_stage_id' => $wonStage?->id ?? $lead->lead_stage_id,
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'type' => LeadActivity::TYPE_NOTE,
                'subject' => 'Lead dikonversi menjadi pelanggan '.$contact->code,
                'description' => 'Kontak pelanggan dibuat dari data lead ini.',
                'due_date' => today(),
                'completed_at' => now(),
                'created_by_id' => $userId,
            ]);

            return $contact;
        });
    }

    /** Pindah tahap lead; pindah ke tahap kalah wajib menyertakan alasan kalah. */
    public function moveToStage(Lead $lead, LeadStage $stage, ?int $lostReasonId = null, ?int $userId = null): Lead
    {
        if ($stage->is_lost && $lostReasonId === null) {
            throw new LogicException('Pindah ke tahap kalah wajib menyertakan alasan kalah.');
        }

        if ($lead->isConverted() && ! $stage->is_won) {
            throw new LogicException('Lead yang sudah dikonversi tidak bisa dipindah dari tahap menang.');
        }

        return DB::transaction(function () use ($lead, $stage, $lostReasonId, $userId): Lead {
            $lead->update([
                'lead_stage_id' => $stage->id,
                'lost_reason_id' => $stage->is_lost ? $lostReasonId : null,
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'type' => LeadActivity::TYPE_NOTE,
                'subject' => 'Tahap lead berubah menjadi '.$stage->name,
                'description' => $stage->is_lost ? 'Lead ditandai kalah.' : null,
                'due_date' => today(),
                'completed_at' => now(),
                'created_by_id' => $userId,
            ]);

            return $lead->fresh();
        });
    }

    /** Catat tindak lanjut baru untuk sebuah lead. */
    public function recordActivity(Lead $lead, array $data, ?int $userId = null): LeadActivity
    {
        return LeadActivity::create(array_merge($data, [
            'lead_id' => $lead->id,
            'created_by_id' => $userId,
        ]));
    }

    /** Kode pelanggan berikutnya, mengikuti pola PLG-0001 di data master. */
    protected function nextCustomerCode(): string
    {
        $count = Contact::where('type', Contact::TYPE_CUSTOMER)->count();

        return sprintf('PLG-%04d', $count + 1);
    }
}
