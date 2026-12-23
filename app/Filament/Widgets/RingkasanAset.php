<?php

namespace App\Filament\Widgets;

use App\Models\{Asset, User};
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class RingkasanAset extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isStaff();
    }

    protected function getStats(): array
    {
        $stats = [];
        foreach (['tersedia', 'dipakai', 'diservis', 'rusak'] as $status) {
            $stats[] = Stat::make(Asset::STATUSES[$status], Asset::where('status', $status)->count());
        }
        $stats[] = Stat::make('Dihapuskan', Asset::onlyTrashed()->count());
        $stats[] = Stat::make(
            'Perawatan jatuh tempo',
            Asset::whereDate('next_maintenance_at', '<=', today())->count()
        );
        $stats[] = Stat::make(
            'Garansi habis 30 hari lagi',
            Asset::whereDate('warranty_until', '>=', today())
                ->whereDate('warranty_until', '<=', today()->addDays(30))->count()
        );

        return $stats;
    }
}
