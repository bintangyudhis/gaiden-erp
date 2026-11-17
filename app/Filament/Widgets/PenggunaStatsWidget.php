<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLog;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Spatie\Permission\Models\Role;

class PenggunaStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Pengguna', User::count())
                ->description('Pengguna terdaftar')
                ->color('primary'),
            Stat::make('Peran', Role::count())
                ->description('Peran: '.Role::pluck('name')->join(', '))
                ->color('success'),
            Stat::make('Aktivitas Hari Ini', ActivityLog::whereDate('created_at', today())->count())
                ->description('Total log aktivitas: '.ActivityLog::count())
                ->color('info'),
        ];
    }
}
