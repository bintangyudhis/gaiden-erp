<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadStage;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use LogicException;

class CrmController extends Controller
{
    public function stages(): JsonResponse
    {
        $stages = LeadStage::withCount('leads')->orderBy('sort_order')->get();

        return response()->json($stages);
    }

    public function leads(Request $request): JsonResponse
    {
        $leads = Lead::with(['stage:id,name,color,is_won,is_lost', 'assignedTo:id,name', 'contact:id,code,name'])
            ->when($request->filled('lead_stage_id'), function ($query) use ($request) {
                $query->where('lead_stage_id', $request->integer('lead_stage_id'));
            })
            ->when($request->filled('source'), function ($query) use ($request) {
                $query->where('source', $request->string('source'));
            })
            ->when($request->filled('assigned_to_id'), function ($query) use ($request) {
                $query->where('assigned_to_id', $request->integer('assigned_to_id'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('company', 'like', $search)->orWhere('email', 'like', $search));
            })
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json($leads);
    }

    public function lead(Lead $lead): JsonResponse
    {
        $lead->load(['stage:id,name,color,is_won,is_lost', 'assignedTo:id,name', 'contact:id,code,name', 'lostReason:id,name', 'activities.createdBy:id,name']);

        return response()->json($lead);
    }

    public function storeLead(Request $request, LeadService $service): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'company' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:30',
            'source' => ['nullable', Rule::in(Lead::SOURCES)],
            'estimated_value' => 'nullable|numeric|min:0',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'lead_stage_id' => 'nullable|exists:lead_stages,id',
            'assigned_to_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        $data['lead_stage_id'] ??= LeadStage::where('is_default', true)->first()?->id
            ?? LeadStage::orderBy('sort_order')->first()?->id;

        $lead = Lead::create($data);

        return response()->json($lead->fresh(), 201);
    }

    public function updateLead(Request $request, Lead $lead): JsonResponse
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:120',
            'company' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:30',
            'source' => ['nullable', Rule::in(Lead::SOURCES)],
            'estimated_value' => 'nullable|numeric|min:0',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'lead_stage_id' => 'nullable|exists:lead_stages,id',
            'assigned_to_id' => 'nullable|exists:users,id',
            'lost_reason_id' => 'nullable|exists:lost_reasons,id',
            'notes' => 'nullable|string',
        ]);

        if (isset($data['lead_stage_id'])) {
            $stage = LeadStage::findOrFail($data['lead_stage_id']);

            if ($stage->is_lost && empty($data['lost_reason_id']) && empty($lead->lost_reason_id)) {
                return response()->json(['message' => 'Pindah ke tahap kalah wajib menyertakan alasan kalah.'], 422);
            }
        }

        $lead->update($data);

        return response()->json($lead->fresh());
    }

    public function activities(Request $request, Lead $lead): JsonResponse
    {
        $activities = $lead->activities()
            ->with('createdBy:id,name')
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->string('type'));
            })
            ->when($request->boolean('belum_selesai'), function ($query) {
                $query->whereNull('completed_at');
            })
            ->paginate($request->integer('per_page', 15));

        return response()->json($activities);
    }

    public function storeActivity(Request $request, Lead $lead): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(LeadActivity::TYPES)],
            'subject' => 'required|string|max:150',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
        ]);

        $activity = LeadActivity::create(array_merge($data, [
            'lead_id' => $lead->id,
            'created_by_id' => $request->user()->id,
        ]));

        return response()->json($activity->fresh(), 201);
    }

    public function completeActivity(LeadActivity $activity): JsonResponse
    {
        $activity->complete();

        return response()->json($activity->fresh());
    }

    public function convert(Request $request, Lead $lead, LeadService $service): JsonResponse
    {
        try {
            $contact = $service->convert($lead, $request->user()->id);
        } catch (LogicException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'lead' => $lead->fresh(['stage:id,name', 'contact:id,code,name']),
            'contact' => $contact,
        ]);
    }
}
