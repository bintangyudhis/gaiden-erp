<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\FinancialReportService;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountingController extends Controller
{
    public function accounts(Request $request): JsonResponse
    {
        $accounts = Account::query()
            ->with(['parent:id,code,name'])
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->string('type'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($q) => $q->where('code', 'like', $search)->orWhere('name', 'like', $search));
            })
            ->orderBy('code')
            ->paginate($request->integer('per_page', 15));

        return response()->json($accounts);
    }

    public function account(Account $account): JsonResponse
    {
        $account->load(['parent:id,code,name', 'children:id,code,name,parent_id']);

        return response()->json(array_merge($account->toArray(), [
            'balance' => $account->balance(),
        ]));
    }

    public function journalEntries(Request $request): JsonResponse
    {
        $entries = JournalEntry::with(['createdBy:id,name', 'postedBy:id,name'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($q) => $q->where('number', 'like', $search)->orWhere('description', 'like', $search));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json($entries);
    }

    public function journalEntry(JournalEntry $journalEntry): JsonResponse
    {
        $journalEntry->load(['lines.account:id,code,name', 'createdBy:id,name', 'postedBy:id,name']);

        return response()->json($journalEntry);
    }

    public function ledger(Request $request, Account $account): JsonResponse
    {
        $from = $request->date('from');
        $to = $request->date('to');

        $ledger = LedgerService::ledger($account, $from, $to);

        return response()->json([
            'account' => [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'normal_balance' => $account->normal_balance,
            ],
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'opening_balance' => $ledger['opening_balance'],
            'entries' => $ledger['entries'],
            'closing_balance' => $ledger['closing_balance'],
        ]);
    }

    public function trialBalance(): JsonResponse
    {
        return response()->json([
            'rows' => LedgerService::trialBalance()->values(),
            'totals' => LedgerService::trialBalanceTotals(),
        ]);
    }

    public function neraca(Request $request): JsonResponse
    {
        return response()->json(FinancialReportService::neraca($request->date('date')));
    }

    public function labaRugi(Request $request): JsonResponse
    {
        return response()->json(FinancialReportService::labaRugi($request->date('from'), $request->date('to')));
    }

    public function arusKas(Request $request): JsonResponse
    {
        return response()->json(FinancialReportService::arusKas($request->date('from'), $request->date('to')));
    }
}
