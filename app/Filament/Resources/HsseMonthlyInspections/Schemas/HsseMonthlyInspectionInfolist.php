<?php

namespace App\Filament\Resources\HsseMonthlyInspections\Schemas;

use App\Models\HsseMonthlyInspection;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class HsseMonthlyInspectionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Inspection')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('inspection_number')
                            ->label('No. Inspection')
                            ->copyable(),
                        TextEntry::make('period')
                            ->label('Periode')
                            ->formatStateUsing(fn (string $state): string => Carbon::createFromFormat('Y-m', $state)->translatedFormat('F Y')),
                        TextEntry::make('progress')
                            ->label('Progres Pengisian')
                            ->state(fn (HsseMonthlyInspection $record): string => $record->filledItemsCount().' / '.$record->totalItemsCount().' item')
                            ->badge()
                            ->color(fn (HsseMonthlyInspection $record): string => $record->isFullyFilled() ? 'success' : 'warning'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('generatedBy.name')
                            ->label('Dibuat Oleh')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Dibuat')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ])
                    ->columns(3),

                Section::make('Review SPV HSSE')
                    ->icon('heroicon-o-shield-check')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('approval_status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => HsseMonthlyInspection::APPROVAL_STATUSES[$state] ?? $state)
                            ->color(fn (string $state): string => match ($state) {
                                HsseMonthlyInspection::APPROVAL_APPROVED => 'success',
                                HsseMonthlyInspection::APPROVAL_REJECTED => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('approvedBy.name')
                            ->label('Direview Oleh')
                            ->placeholder('-'),
                        TextEntry::make('approved_at')
                            ->label('Waktu Review')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('approval_notes')
                            ->label('Catatan Review')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ])
                    ->columns(3),

                Section::make('Approval FTM')
                    ->icon('heroicon-o-check-badge')
                    ->columnSpanFull()
                    ->description('Persetujuan final oleh FTM setelah review SPV HSSE. Laporan final dapat dicetak setelah disetujui FTM.')
                    ->schema([
                        TextEntry::make('final_approval_status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => HsseMonthlyInspection::FINAL_APPROVAL_STATUSES[$state] ?? $state)
                            ->color(fn (string $state): string => match ($state) {
                                HsseMonthlyInspection::APPROVAL_APPROVED => 'success',
                                HsseMonthlyInspection::APPROVAL_REJECTED => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('finalApprovedBy.name')
                            ->label('Disetujui Oleh')
                            ->placeholder('-'),
                        TextEntry::make('final_approved_at')
                            ->label('Waktu Approval')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('final_approval_notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ])
                    ->columns(3),
            ]);
    }
}
