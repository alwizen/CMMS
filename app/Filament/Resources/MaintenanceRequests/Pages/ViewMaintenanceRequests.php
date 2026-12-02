<?php

namespace App\Filament\Resources\MaintenanceRequests\Pages;

use App\Filament\Resources\MaintenanceRequests\MaintenanceRequestResource;
use App\Filament\Resources\MaintenanceRequests\Schemas\MaintenanceRequestInfolist;
use App\Models\Activity;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderActivity;
use App\Notifications\MaintenanceRequestApprovedNotification;
use App\Notifications\MaintenanceRequestRejectedNotification;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class ViewMaintenanceRequests extends ViewRecord
{
    protected static string $resource = MaintenanceRequestResource::class;

    public function infolist(Schema $schema): Schema
    {
        return MaintenanceRequestInfolist::configure($schema);
    }

    /**
     * Fungsi default pada form approval: fungsi tipe equipment bila punya
     * petugas MOS, selain itu fungsi MOS pertama yang tersedia.
     */
    public function defaultFungsiForApproval(): ?string
    {
        $options = User::fungsiOptionsForRole('mos');

        if ($options === []) {
            return null;
        }

        $equipmentFungsi = $this->getRecord()?->equipment?->equipmentType?->fungsi;

        if (filled($equipmentFungsi) && array_key_exists($equipmentFungsi, $options)) {
            return $equipmentFungsi;
        }

        return array_key_first($options);
    }

    /**
     * Aktivitas aktif untuk tipe equipment dari request ini.
     *
     * @return array<int, string>
     */
    public function activityOptions(): array
    {
        $equipmentTypeId = $this->getRecord()?->equipment?->equipment_type_id;

        if (! $equipmentTypeId) {
            return [];
        }

        return Activity::query()
            ->where('equipment_type_id', $equipmentTypeId)
            ->where('status', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('approve')
                ->label('Approve')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->form([
                    DatePicker::make('start_date')
                        ->label('Start Date')
                        ->required()
                        ->default(now()),
                    Select::make('activity_ids')
                        ->label('Aktivitas dari Checklist')
                        ->options(fn ($livewire): array => $livewire->activityOptions())
                        ->default(fn ($livewire): array => array_keys($livewire->activityOptions()))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->hintAction(
                            Action::make('clearActivityChecklist')
                                ->label('Hapus semua')
                                ->icon('heroicon-o-x-mark')
                                ->color('danger')
                                ->link()
                                ->action(fn (Set $set) => $set('activity_ids', [])),
                        )
                        ->helperText('Pilih item dari master checklist. Bisa dikosongkan bila memakai aktivitas manual di bawah.')
                        ->columnSpanFull(),
                    TagsInput::make('manual_activities')
                        ->label('Aktivitas Manual (ketik sendiri)')
                        ->placeholder('Ketik nama aktivitas lalu tekan Enter')
                        ->helperText('Tambahkan item pekerjaan yang tidak ada di checklist. Bisa dipakai bersamaan dengan checklist di atas.')
                        ->columnSpanFull(),
                    Select::make('fungsi')
                        ->label('Performed By (Fungsi)')
                        ->options(fn (): array => User::fungsiOptionsForRole('mos'))
                        ->default(fn (): ?string => $this->defaultFungsiForApproval())
                        ->required()
                        ->searchable()
                        ->placeholder('Pilih fungsi penanggung jawab')
                        ->helperText('WO dibagikan ke semua petugas MOS pada fungsi ini. Petugas pertama yang mulai mengerjakan menjadi Performed By.'),
                    Select::make('classification')
                        ->label('Classification')
                        ->options([
                            'Preventive' => 'Preventive',
                            'Corrective' => 'Corrective',
                        ])
                        ->default('Corrective')
                        ->required(),
                    Toggle::make('downtime_allowed')
                        ->label('Izinkan Downtime')
                        ->helperText('Aktifkan bila equipment perlu dihentikan selama perbaikan, apa pun status operasinya. Semua user (kecuali patra-jasa) akan menerima notifikasi.')
                        ->live()
                        ->default(false)
                        ->columnSpanFull(),
                    TextInput::make('downtime_estimated_minutes')
                        ->label('Estimasi Downtime')
                        ->numeric()
                        ->minValue(1)
                        ->suffix('menit')
                        ->visible(fn (Get $get): bool => (bool) $get('downtime_allowed'))
                        ->helperText('Perkiraan durasi downtime, contoh 120 = 2 jam.')
                        ->columnSpanFull(),
                    Textarea::make('approval_notes')
                        ->label('Catatan Approval')
                        ->placeholder('Masukkan catatan approval...')
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    /** @var MaintenanceRequest $record */
                    $record = $this->getRecord();

                    $downtimeAllowed = (bool) ($data['downtime_allowed'] ?? false);

                    $record->update([
                        'status' => MaintenanceRequest::STATUSES['Approved'],
                        'approval_notes' => $data['approval_notes'],
                        'approved_by' => auth()->id(),
                        'approved_at' => now(),
                        'downtime_allowed' => $downtimeAllowed,
                        'downtime_estimated_minutes' => $downtimeAllowed
                            ? ($data['downtime_estimated_minutes'] ?? null)
                            : null,
                    ]);

                    $workOrder = WorkOrder::create([
                        'equipment_id' => $record->equipment_id,
                        'maintenance_request_id' => $record->id,
                        'issued_by' => auth()->id(),
                        'fungsi' => $data['fungsi'],
                        'technician_coordinator_id' => null,
                        'classification' => $data['classification'],
                        'start_at' => $data['start_date'],
                        'finish_at' => null,
                        'note' => $data['approval_notes'],
                        'status' => WorkOrder::STATUSES['Pending'],
                    ]);

                    $activityIds = array_filter($data['activity_ids'] ?? []);

                    if ($activityIds !== []) {
                        $activities = Activity::query()
                            ->whereIn('id', $activityIds)
                            ->get()
                            ->keyBy('id');

                        foreach ($activityIds as $activityId) {
                            $activity = $activities->get($activityId);

                            if (! $activity) {
                                continue;
                            }

                            WorkOrderActivity::create([
                                'work_order_id' => $workOrder->id,
                                'activity_id' => $activity->id,
                                'name' => $activity->name,
                                'reference' => $activity->reference,
                                'unit' => $activity->unit,
                                'executed' => false,
                            ]);
                        }
                    }

                    foreach ($this->normalizeManualActivities($data['manual_activities'] ?? []) as $manualName) {
                        WorkOrderActivity::create([
                            'work_order_id' => $workOrder->id,
                            'activity_id' => null,
                            'name' => $manualName,
                            'executed' => false,
                        ]);
                    }

                    $this->notifyApproval($record->fresh(['equipment', 'reportedBy']), $workOrder);

                    Notification::make()
                        ->title('Berhasil')
                        ->body('Maintenance request telah disetujui dan Work Order telah dibuat.')
                        ->success()
                        ->send();
                })
                ->after(function (): void {
                    $this->redirect(MaintenanceRequestResource::getUrl('view', ['record' => $this->getRecord()]));
                })
                ->requiresConfirmation()
                ->modalHeading('Approve Maintenance Request')
                ->modalSubmitActionLabel('Approve')
                ->visible(fn (): bool => $this->record->status === MaintenanceRequest::STATUSES['Open']),
            Action::make('reject')
                ->label('Reject')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Textarea::make('approval_notes')
                        ->label('Catatan Penolakan')
                        ->placeholder('Masukkan alasan penolakan...')
                        ->rows(3)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var MaintenanceRequest $record */
                    $record = $this->getRecord();
                    $record->update([
                        'status' => 'Rejected',
                        'approval_notes' => $data['approval_notes'],
                        'approved_by' => auth()->id(),
                        'approved_at' => now(),
                    ]);
                    $this->notifyRejection($record->fresh(['equipment', 'reportedBy']));

                    Notification::make()
                        ->title('Berhasil')
                        ->body('Maintenance request telah ditolak.')
                        ->success()
                        ->send();
                })
                ->after(function (): void {
                    $this->redirect(MaintenanceRequestResource::getUrl('view', ['record' => $this->getRecord()]));
                })
                ->requiresConfirmation()
                ->modalHeading('Reject Maintenance Request')
                ->modalSubmitActionLabel('Reject')
                ->visible(fn (): bool => $this->record->status === MaintenanceRequest::STATUSES['Open']),
        ];
    }

    /**
     * Bersihkan daftar aktivitas manual: trim, buang kosong, dan hilangkan duplikat.
     *
     * @param  array<int, mixed>|string|null  $values
     * @return array<int, string>
     */
    protected function normalizeManualActivities(array|string|null $values): array
    {
        $values = is_array($values) ? $values : [$values];

        return collect($values)
            ->map(fn ($value): string => trim((string) $value))
            ->filter(fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kirim notifikasi approve ke teknisi penanggung jawab dan pelapor.
     */
    protected function notifyApproval(MaintenanceRequest $request, WorkOrder $workOrder): void
    {
        $recipients = $this->approvalRecipients($request, $workOrder->technician_coordinator_id, $workOrder->fungsi);

        if ($recipients->isEmpty()) {
            return;
        }

        NotificationFacade::send($recipients, new MaintenanceRequestApprovedNotification($request, $workOrder));
    }

    /**
     * Kirim notifikasi reject ke pelapor dan teknisi terkait request sebelumnya.
     */
    protected function notifyRejection(MaintenanceRequest $request): void
    {
        $coordinatorId = $request->workOrders()->value('technician_coordinator_id');

        $recipients = $this->approvalRecipients($request, $coordinatorId);

        if ($recipients->isEmpty()) {
            return;
        }

        NotificationFacade::send($recipients, new MaintenanceRequestRejectedNotification($request));
    }

    /**
     * @return Collection<int, User>
     */
    protected function approvalRecipients(MaintenanceRequest $request, ?int $coordinatorId, ?string $fungsi = null): Collection
    {
        $userIds = array_filter([$request->reported_by, $coordinatorId]);

        return User::query()
            ->where('status', true)
            ->where(function ($query) use ($userIds, $fungsi): void {
                if ($userIds !== []) {
                    $query->whereIn('id', $userIds);
                }

                if (filled($fungsi)) {
                    $query->orWhere('fungsi', $fungsi);
                }
            })
            ->get();
    }
}
