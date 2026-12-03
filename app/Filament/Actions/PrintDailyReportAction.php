<?php

namespace App\Filament\Actions;

use App\Support\HousekeepingReportGate;
use App\Support\Report\DailyReport;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class PrintDailyReportAction
{
    /**
     * Tombol Generate Laporan. Scope membatasi bagian yang dicetak:
     * "maintenance" atau "housekeeping".
     *
     * Untuk housekeeping, user memilih tanggal lalu memilih laporan (plan)
     * yang mau dicetak, atau mencentang "semua" untuk seluruh laporan miliknya.
     */
    public static function make(string $scope, string $routeName = 'daily-report.pdf'): Action
    {
        $fields = [
            DatePicker::make('date')
                ->label('Tanggal Laporan')
                ->required()
                ->default(now())
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('plan_ids', null)),
        ];

        if ($scope === 'housekeeping') {
            $fields[] = Select::make('work_status')
                ->label('Status Pekerjaan')
                ->options(DailyReport::WORK_STATUSES)
                ->default(DailyReport::WORK_STATUS_ALL)
                ->required();

            $fields[] = Toggle::make('all')
                ->label('Cetak semua laporan milik saya')
                ->default(true)
                ->live();

            $fields[] = Select::make('plan_ids')
                ->label('Pilih laporan yang dicetak')
                ->multiple()
                ->searchable()
                ->options(fn (Get $get): array => app(DailyReport::class)
                    ->plansForDate($get('date') ?: now(), auth()->user())
                    ->mapWithKeys(fn ($plan): array => [
                        $plan->id => trim(sprintf(
                            '%s · %s%s',
                            $plan->plan_number,
                            $plan->area?->name ?? '-',
                            $plan->area?->supervisor?->name ? ' · PJ '.$plan->area->supervisor->name : '',
                        )),
                    ])
                    ->all())
                ->visible(fn (Get $get): bool => ! $get('all'))
                ->required(fn (Get $get): bool => ! $get('all'))
                ->validationMessages([
                    'required' => 'Pilih minimal satu laporan atau aktifkan "Cetak semua".',
                ]);
        }

        return Action::make('printDailyReport_'.$scope)
            ->label('Generate Laporan')
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->color('gray')
            ->form($fields)
            ->action(function (array $data) use ($scope, $routeName) {
                $user = auth()->user();
                $planIds = null;

                if ($scope === 'housekeeping') {
                    $inspection = HousekeepingReportGate::inspect($data['date'], $user);

                    if (! $inspection['allowed']) {
                        Notification::make()
                            ->title('Laporan belum bisa digenerate')
                            ->body(HousekeepingReportGate::message($inspection))
                            ->danger()
                            ->persistent()
                            ->send();

                        return null;
                    }

                    if (empty($data['all'])) {
                        $planIds = array_map('intval', (array) ($data['plan_ids'] ?? []));
                    }
                }

                $params = [
                    'date' => $data['date'],
                    'scope' => $scope,
                ];

                $workStatus = DailyReport::normalizeWorkStatus($data['work_status'] ?? null);

                if ($scope === 'housekeeping' && $workStatus !== DailyReport::WORK_STATUS_ALL) {
                    $params['work_status'] = $workStatus;
                }

                if (! empty($planIds)) {
                    $params['plan_ids'] = $planIds;
                }

                return redirect()->to(route($routeName, $params));
            });
    }
}
