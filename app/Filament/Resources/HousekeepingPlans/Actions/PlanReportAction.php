<?php

namespace App\Filament\Resources\HousekeepingPlans\Actions;

use App\Models\HousekeepingPlan;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Tombol Preview dan Download laporan PDF untuk satu Plan Harian.
 *
 * - Preview selalu tersedia (diberi tanda belum direview bila belum approve).
 * - Download hanya aktif setelah plan disetujui SPV GOS.
 */
class PlanReportAction
{
    public static function preview(): Action
    {
        return Action::make('previewReport')
            ->label('Preview Laporan')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (HousekeepingPlan $record): bool => $record->tasks()->exists())
            ->url(fn (HousekeepingPlan $record): string => route('housekeeping-plans.report.pdf', [
                'plan' => $record,
                'preview' => 1,
            ]))
            ->openUrlInNewTab();
    }

    public static function download(): Action
    {
        return Action::make('downloadReport')
            ->label('Download Laporan')
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->color('success')
            ->visible(fn (HousekeepingPlan $record): bool => $record->tasks()->exists())
            ->url(fn (HousekeepingPlan $record): string => route('housekeeping-plans.report.pdf', [
                'plan' => $record,
            ]))
            ->openUrlInNewTab()
            ->disabled(fn (HousekeepingPlan $record): bool => ! $record->isApproved())
            ->tooltip(fn (HousekeepingPlan $record): ?string => $record->isApproved()
                ? null
                : 'Laporan belum bisa diunduh: belum direview oleh SPV GOS.');
    }
}
