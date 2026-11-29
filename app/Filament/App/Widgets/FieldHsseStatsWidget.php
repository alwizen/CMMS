<?php

namespace App\Filament\App\Widgets;

use App\Models\HsseInspectionItem;
use App\Models\HsseMonthlyInspection;
use App\Support\HsseVisibility;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FieldHsseStatsWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('ViewAny:HsseMonthlyInspection');
    }

    protected static ?int $sort = 3;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $period = now()->format('Y-m');

        $current = HsseVisibility::scopeInspections(
            HsseMonthlyInspection::query()->where('period', $period),
            $user,
        )->first();

        $items = HsseVisibility::scopeItems(HsseInspectionItem::query(), $user)
            ->when($current, fn ($q) => $q->where('hsse_monthly_inspection_id', $current->id));

        $total = (clone $items)->count();
        $filled = (clone $items)->whereNotNull('as_found')->whereNotNull('as_left')->count();
        $progress = $total > 0 ? (int) round($filled / $total * 100) : 0;

        return [
            Stat::make('Progres Bulan Ini', $progress.'%')
                ->description($filled.'/'.$total.' item terisi')
                ->descriptionIcon('heroicon-o-clipboard-document-check')
                ->color($progress >= 100 ? 'success' : 'warning'),
            Stat::make('Periode', now()->translatedFormat('F Y'))
                ->description('Inspection bulanan HSSE')
                ->descriptionIcon('heroicon-o-calendar-days')
                ->color('primary'),
            Stat::make('Status', $current?->overallStatus() ?? 'Belum ada inspection')
                ->description('Regu: '.($user?->regu?->name ?? '-'))
                ->descriptionIcon('heroicon-o-user-group')
                ->color('info'),
        ];
    }
}
