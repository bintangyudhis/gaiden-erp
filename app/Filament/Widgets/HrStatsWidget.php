<?php

namespace App\Filament\Widgets;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HrStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $period = now()->format('Y-m');

        return [
            Stat::make('Karyawan', Employee::where('is_active', true)->count())
                ->description('Total karyawan aktif')
                ->color('primary'),
            Stat::make('Absensi Hari Ini', Attendance::whereDate('date', today())->count())
                ->description('Terlambat: '.Attendance::whereDate('date', today())->where('status', Attendance::STATUS_LATE)->count())
                ->color('success'),
            Stat::make('Cuti Menunggu', LeaveRequest::where('status', LeaveRequest::STATUS_PENDING)->count())
                ->description('Pengajuan cuti belum diputuskan')
                ->color('warning'),
            Stat::make('Gaji '.$period, 'Rp '.number_format((float) Payroll::where('period', $period)->sum('total_salary'), 0, ',', '.'))
                ->description('Total gaji bersih periode berjalan')
                ->color('info'),
        ];
    }
}
