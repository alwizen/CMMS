<?php

namespace App\Filament\Resources\HsseMonthlyInspections\Pages;

use App\Filament\Resources\HsseMonthlyInspections\HsseMonthlyInspectionResource;
use App\Filament\Resources\HsseMonthlyInspections\Schemas\HsseMonthlyInspectionInfolist;
use App\Models\HsseMonthlyInspection;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ViewHsseMonthlyInspection extends ViewRecord
{
    protected static string $resource = HsseMonthlyInspectionResource::class;

    public function resolveRecord(int|string $key): HsseMonthlyInspection
    {
        return HsseMonthlyInspection::query()
            ->withProgressCounts()
            ->with(['approvedBy', 'finalApprovedBy', 'generatedBy'])
            ->findOrFail($key);
    }

    public function infolist(Schema $schema): Schema
    {
        return HsseMonthlyInspectionInfolist::configure($schema);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewPdf')
                ->label('Preview Laporan')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (): string => route('hsse-inspections.report.pdf', [
                    'inspection' => $this->record->getKey(),
                    'preview' => 1,
                ]))
                ->openUrlInNewTab(),
            Action::make('downloadPdf')
                ->label('Cetak Laporan')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->visible(fn (): bool => $this->record->isFinalApproved())
                ->url(fn (): string => route('hsse-inspections.report.pdf', [
                    'inspection' => $this->record->getKey(),
                ]))
                ->openUrlInNewTab(),
            Action::make('approveSpv')
                ->label('Setujui (SPV HSSE)')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (): bool => $this->canReviewSpv())
                ->modalHeading('Setujui Inspection (SPV HSSE)')
                ->modalDescription('Setelah disetujui, inspection diteruskan ke FTM untuk approval final.')
                ->form([
                    Textarea::make('approval_notes')
                        ->label('Catatan')
                        ->rows(3)
                        ->nullable()
                        ->default(fn (): ?string => $this->record->approval_notes),
                ])
                ->action(function (array $data): void {
                    $this->record->update([
                        'approval_status' => HsseMonthlyInspection::APPROVAL_APPROVED,
                        'approval_notes' => $data['approval_notes'] ?? null,
                        'approved_by' => auth()->id(),
                        'approved_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Inspection disetujui SPV HSSE')
                        ->body('Menunggu approval final FTM.')
                        ->success()
                        ->send();
                }),
            Action::make('rejectSpv')
                ->label('Tolak (SPV HSSE)')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (): bool => $this->canReviewSpv())
                ->modalHeading('Tolak Inspection (SPV HSSE)')
                ->form([
                    Textarea::make('approval_notes')
                        ->label('Alasan Penolakan')
                        ->rows(3)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->record->update([
                        'approval_status' => HsseMonthlyInspection::APPROVAL_REJECTED,
                        'approval_notes' => $data['approval_notes'],
                        'approved_by' => auth()->id(),
                        'approved_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Inspection ditolak SPV HSSE')
                        ->body('Petugas perlu memperbaiki pengisian checklist.')
                        ->warning()
                        ->send();
                }),
            Action::make('approveFinal')
                ->label('Approval Final (FTM)')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->visible(fn (): bool => $this->canReviewFtm())
                ->modalHeading('Approval Final Inspection (FTM)')
                ->modalDescription('Setelah disetujui FTM, laporan final dapat dicetak.')
                ->form([
                    Textarea::make('final_approval_notes')
                        ->label('Catatan')
                        ->rows(3)
                        ->nullable()
                        ->default(fn (): ?string => $this->record->final_approval_notes),
                ])
                ->action(function (array $data): void {
                    $this->record->update([
                        'final_approval_status' => HsseMonthlyInspection::APPROVAL_APPROVED,
                        'final_approval_notes' => $data['final_approval_notes'] ?? null,
                        'final_approved_by' => auth()->id(),
                        'final_approved_at' => now(),
                        'status' => HsseMonthlyInspection::STATUSES['Completed'],
                    ]);

                    Notification::make()
                        ->title('Inspection disetujui final')
                        ->body('Laporan final siap dicetak.')
                        ->success()
                        ->send();
                }),
            Action::make('rejectFinal')
                ->label('Tolak Final (FTM)')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (): bool => $this->canReviewFtm())
                ->modalHeading('Tolak Final Inspection (FTM)')
                ->form([
                    Textarea::make('final_approval_notes')
                        ->label('Alasan Penolakan')
                        ->rows(3)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->record->update([
                        'final_approval_status' => HsseMonthlyInspection::APPROVAL_REJECTED,
                        'final_approval_notes' => $data['final_approval_notes'],
                        'final_approved_by' => auth()->id(),
                        'final_approved_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Inspection ditolak FTM')
                        ->body('Inspection dikembalikan untuk diperbaiki.')
                        ->warning()
                        ->send();
                }),
        ];
    }

    protected function canReviewSpv(): bool
    {
        $user = auth()->user();

        if (! $user?->hasAnyRole(['spv_hsse', 'super_admin'])) {
            return false;
        }

        return $this->record->approval_status !== HsseMonthlyInspection::APPROVAL_APPROVED
            || $this->record->approval_status === HsseMonthlyInspection::APPROVAL_REJECTED;
    }

    protected function canReviewFtm(): bool
    {
        $user = auth()->user();

        if (! $user?->hasAnyRole(['ftm', 'super_admin'])) {
            return false;
        }

        return $this->record->approval_status === HsseMonthlyInspection::APPROVAL_APPROVED
            && ! $this->record->isFinalApproved();
    }
}
