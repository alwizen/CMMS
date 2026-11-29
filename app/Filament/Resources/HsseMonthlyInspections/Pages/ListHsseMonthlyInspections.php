<?php

namespace App\Filament\Resources\HsseMonthlyInspections\Pages;

use App\Filament\Resources\HsseMonthlyInspections\HsseMonthlyInspectionResource;
use App\Support\HsseMonthlyInspectionGenerator;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListHsseMonthlyInspections extends ListRecords
{
    protected static string $resource = HsseMonthlyInspectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label('Generate Inspection')
                ->icon(Heroicon::OutlinedBolt)
                ->color('primary')
                ->modalHeading('Generate Inspection Bulanan HSSE')
                ->modalDescription('Membuat inspection untuk periode terpilih berisi seluruh checklist equipment HSSE aktif. Inspection yang sudah ada tidak diduplikasi.')
                ->form([
                    Select::make('period')
                        ->label('Periode')
                        ->options(fn (): array => HsseMonthlyInspectionGenerator::periodOptions())
                        ->default(fn (): string => now()->format('Y-m'))
                        ->required()
                        ->searchable(),
                ])
                ->action(function (array $data): void {
                    $result = app(HsseMonthlyInspectionGenerator::class)->generate(
                        period: $data['period'],
                        generatedBy: auth()->id(),
                    );

                    if (! $result['created']) {
                        Notification::make()
                            ->title('Inspection tidak dibuat')
                            ->body($result['skipped'] ?? 'Tidak ada yang dibuat.')
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Inspection berhasil dibuat')
                        ->body($result['items'].' item checklist untuk periode '.$result['inspection']->period.'.')
                        ->success()
                        ->send();

                    $this->redirect(HsseMonthlyInspectionResource::getUrl('view', [
                        'record' => $result['inspection']->getKey(),
                    ]));
                }),
        ];
    }
}
