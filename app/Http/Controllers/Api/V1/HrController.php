<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrController extends Controller
{
    public function attendances(Request $request): JsonResponse
    {
        $attendances = Attendance::with(['employee:id,code,name'])
            ->when($request->filled('employee_id'), function ($query) use ($request) {
                $query->where('employee_id', $request->integer('employee_id'));
            })
            ->when($request->filled('date'), function ($query) use ($request) {
                $query->whereDate('date', $request->date('date'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->orderByDesc('date')
            ->paginate($request->integer('per_page', 15));

        return response()->json($attendances);
    }

    public function leaveRequests(Request $request): JsonResponse
    {
        $leaveRequests = LeaveRequest::with(['employee:id,code,name', 'leaveType:id,name'])
            ->when($request->filled('employee_id'), function ($query) use ($request) {
                $query->where('employee_id', $request->integer('employee_id'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->orderByDesc('start_date')
            ->paginate($request->integer('per_page', 15));

        return response()->json($leaveRequests);
    }

    public function payrolls(Request $request): JsonResponse
    {
        $payrolls = Payroll::with(['employee:id,code,name'])
            ->when($request->filled('employee_id'), function ($query) use ($request) {
                $query->where('employee_id', $request->integer('employee_id'));
            })
            ->when($request->filled('period'), function ($query) use ($request) {
                $query->where('period', $request->string('period'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->orderByDesc('period')
            ->paginate($request->integer('per_page', 15));

        return response()->json($payrolls);
    }
}
