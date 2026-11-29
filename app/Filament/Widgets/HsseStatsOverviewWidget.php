<?php

namespace App\Filament\Widgets;

use App\Models\HsseMonthlyInspection;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HsseStatsOverviewWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $period = now()->format('Y-m');
        $current = HsseMonthlyInspection::query()->where('period', $period)->first();

        $itemTotal = $current?->totalItemsCount() ?? 0;
        $itemFilled = $current?->filledItemsCount() ?? 0;
        $progress = $current?->progressPercent() ?? 0;

        $waitingSpv = HsseMonthlyInspection::query()
            ->where('approval_status', HsseMonthlyInspection::APPROVAL_PENDING)
            ->count();
        $waitingFtm = HsseMonthlyInspection::query()
            ->where('approval_status', HsseMonthlyInspection::APPROVAL_APPROVED)
            ->where('final_approval_status', HsseMonthlyInspection::APPROVAL_PENDING)
            ->count();
        $finalized = HsseMonthlyInspection::query()
            ->where('final_approval_status', HsseMonthlyInspection::APPROVAL_APPROVED)
            ->count();

        return [
            Stat::make('Progres Bulan Ini', $progress.'%')
                ->description($itemFilled.'/'.$itemTotal.' item terisi')
                ->descriptionIcon('heroicon-o-clipboard-document-check')
                ->color($progress >= 100 ? 'success' : 'warning'),
            Stat::make('Menunggu Review SPV HSSE', $waitingSpv)
                ->description('Inspection belum direview')
                ->descriptionIcon('heroicon-o-shield-check')
                ->color($waitingSpv > 0 ? 'warning' : 'success'),
            Stat::make('Menunggu Approval FTM', $waitingFtm)
                ->description('Sudah disetujui SPV HSSE')
                ->descriptionIcon('heroicon-o-clock')
                ->color($waitingFtm > 0 ? 'info' : 'success'),
            Stat::make('Selesai (Final)', $finalized)
                ->description('Laporan siap dicetak')
                ->descriptionIcon('heroicon-o-check-badge')
                ->color('success'),
        ];
    }
}
